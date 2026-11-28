<?php

namespace App\Services\Import;

use App\Models\Contract;
use App\Models\ContractItem;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Package;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\Sequence;
use App\Models\User;
use App\Support\HtmlSanitizer;
use Illuminate\Support\Facades\DB;

/**
 * Converts a database dump of the legacy "sky" application (one row per line item,
 * grouped by `number`) into the normalized header + items structure of skyv2.
 */
class LegacyImporter
{
    private const TABLES = ['customers', 'packages', 'contracts', 'invoices', 'quotations', 'users'];

    /** @var string[] */
    private array $warnings = [];

    public function preview(array $tables): array
    {
        $plan = $this->plan($tables);

        return [
            'counts' => [
                'customers' => count($plan['customers']),
                'packages' => count($plan['packages']),
                'contracts' => count($plan['contracts']),
                'invoices' => count($plan['invoices']),
                'quotations' => count($plan['quotations']),
                'users' => count($plan['users']),
            ],
            'found' => collect(self::TABLES)->mapWithKeys(fn ($t) => [$t => isset($tables[$t])])->all(),
            'warnings' => array_slice($this->warnings, 0, 30),
            'warning_total' => count($this->warnings),
        ];
    }

    /** Wipes customers, packages and all documents, then imports the dump in one transaction. */
    public function import(array $tables, bool $withUsers): array
    {
        $plan = $this->plan($tables);
        $now = now();

        DB::transaction(function () use ($plan, $withUsers, $now) {
            foreach ([InvoiceItem::class, QuotationItem::class, ContractItem::class] as $m) {
                $m::query()->delete();
            }
            foreach ([Invoice::class, Quotation::class, Contract::class, Customer::class, Package::class] as $m) {
                $m::withTrashed()->forceDelete();
            }

            foreach (array_chunk($plan['customers'], 200) as $chunk) {
                DB::table('customers')->insert($chunk);
            }
            foreach (array_chunk($plan['packages'], 200) as $chunk) {
                DB::table('packages')->insert($chunk);
            }

            $this->insertDocuments('contracts', 'contract_items', 'contract_id', $plan['contracts']);
            $this->insertDocuments('invoices', 'invoice_items', 'invoice_id', $plan['invoices']);
            $this->insertDocuments('quotations', 'quotation_items', 'quotation_id', $plan['quotations']);

            if ($withUsers) {
                foreach ($plan['users'] as $u) {
                    if (! User::withTrashed()->where('email', $u['email'])->exists()) {
                        DB::table('users')->insert($u + ['created_at' => $now, 'updated_at' => $now]);
                    }
                }
            }

            foreach (['invoice' => Invoice::class, 'quotation' => Quotation::class, 'contract' => Contract::class] as $name => $model) {
                Sequence::bump($name, (int) ($model::withTrashed()->max('number') ?? 0));
            }
        });

        return $this->preview(array_intersect_key($tables, array_flip(self::TABLES))) + ['imported' => true];
    }

    // ------------------------------------------------------------------ planning

    private function plan(array $tables): array
    {
        $this->warnings = [];

        $customers = $this->customers($tables['customers'] ?? []);
        $customerIds = array_column($customers, 'id');

        $contracts = $this->contracts($tables['contracts'] ?? [], $customerIds);
        $contractIdByNumber = [];
        foreach ($contracts as $c) {
            $contractIdByNumber[$c['header']['number']] = $c['header']['id'];
        }

        return [
            'customers' => $customers,
            'packages' => $this->packages($tables['packages'] ?? []),
            'contracts' => $contracts,
            'invoices' => $this->invoices($tables['invoices'] ?? [], $customerIds, $contractIdByNumber),
            'quotations' => $this->quotations($tables['quotations'] ?? [], $customerIds),
            'users' => $this->users($tables['users'] ?? []),
        ];
    }

    private function customers(array $rows): array
    {
        $now = now();

        return array_values(array_filter(array_map(function ($r) use ($now) {
            if (! isset($r['id'], $r['name'])) {
                return null;
            }

            return [
                'id' => (int) $r['id'],
                'salutation' => $r['salutation'] ?? null,
                'name' => $r['name'],
                'job_title' => $r['title'] ?? ($r['job_title'] ?? null),
                'company' => $r['company'] ?? null,
                'address' => $r['address'] ?? null,
                'mobile' => $r['mobile'] ?? null,
                'email' => $r['email'] ?? '',
                'notes' => $r['notes'] ?? null,
                'is_active' => (int) ($r['is_active'] ?? 1) ? 1 : 0,
                'created_at' => $this->ts($r['created_at'] ?? null) ?? $now,
                'updated_at' => $this->ts($r['updated_at'] ?? null) ?? $now,
                'deleted_at' => $this->ts($r['deleted_at'] ?? null),
            ];
        }, $rows)));
    }

    private function packages(array $rows): array
    {
        $now = now();

        return array_values(array_filter(array_map(function ($r) use ($now) {
            $name = $r['package'] ?? ($r['name'] ?? null);
            if (! isset($r['id']) || ! $name) {
                return null;
            }

            return [
                'id' => (int) $r['id'],
                'name' => $name,
                'price' => (int) ($r['price'] ?? 0),
                'description' => HtmlSanitizer::clean($r['description'] ?? null),
                'created_at' => $this->ts($r['created_at'] ?? null) ?? $now,
                'updated_at' => $this->ts($r['updated_at'] ?? null) ?? $now,
                'deleted_at' => $this->ts($r['deleted_at'] ?? null),
            ];
        }, $rows)));
    }

    private function users(array $rows): array
    {
        return array_values(array_filter(array_map(function ($r) {
            if (empty($r['email']) || empty($r['password'])) {
                return null;
            }
            $role = strtolower(str_replace(' ', '_', (string) ($r['role'] ?? 'admin')));

            return [
                'name' => $r['name'] ?? $r['email'],
                'email' => $r['email'],
                'password' => $r['password'],
                'role' => in_array($role, ['super_admin', 'superadmin'], true) ? 'super_admin' : 'admin',
                'is_active' => 1,
                'email_verified_at' => now(),
                'deleted_at' => $this->ts($r['deleted_at'] ?? null),
            ];
        }, $rows)));
    }

    /** Groups legacy rows (one per line item) by document number. */
    private function group(array $rows, string $numberKey): array
    {
        $groups = [];
        foreach ($rows as $r) {
            if (! isset($r[$numberKey])) {
                continue;
            }
            $groups[(int) $r[$numberKey]][] = $r;
        }
        ksort($groups);

        return $groups;
    }

    /** Active rows win; a document whose rows were all deleted stays deleted. */
    private function split(array $rows): array
    {
        $active = array_values(array_filter($rows, fn ($r) => empty($r['deleted_at'])));

        return $active ? [$active, null] : [$rows, $this->ts($rows[0]['deleted_at'] ?? null) ?? now()];
    }

    private function items(array $rows): array
    {
        return array_map(fn ($r, $i) => [
            'position' => $i,
            'package' => $r['package'] ?? 'Item',
            'description' => HtmlSanitizer::clean($r['description'] ?? null),
            'price' => (int) ($r['price'] ?? 0),
            'qty' => max(1, (int) ($r['qty'] ?? 1)),
        ], $rows, array_keys($rows));
    }

    private function contracts(array $rows, array $customerIds): array
    {
        $out = [];
        $id = 0;

        foreach ($this->group($rows, 'contract_number') as $number => $group) {
            [$list, $deletedAt] = $this->split($group);
            $h = $list[0];

            if (! in_array((int) ($h['customer_id'] ?? 0), $customerIds, true)) {
                $this->warnings[] = "Contract #$number skipped: customer {$h['customer_id']} was not found.";
                continue;
            }

            $status = match (strtolower((string) ($h['status'] ?? 'sent'))) {
                'signed' => 'Signed', 'done' => 'Done', 'cancel', 'cancelled', 'canceled' => 'Cancelled', default => 'Sent',
            };
            $date = $this->date($h['contract_date'] ?? null) ?? $this->date($h['created_at'] ?? null) ?? now()->toDateString();

            $out[] = [
                'header' => [
                    'id' => ++$id,
                    'number' => $number,
                    'customer_id' => (int) $h['customer_id'],
                    'contract_date' => $date,
                    'begin_date' => $this->date($h['contract_begin'] ?? ($h['begin_date'] ?? null)) ?? $date,
                    'end_date' => $this->date($h['contract_end'] ?? ($h['end_date'] ?? null)) ?? $date,
                    'status' => $status,
                    'sent_at' => $this->date($h['sent'] ?? ($h['sent_at'] ?? null)),
                    'signed_at' => $this->date($h['signed'] ?? ($h['signed_at'] ?? null)),
                    'done_at' => $this->date($h['done'] ?? ($h['done_at'] ?? null)),
                    'cancelled_at' => $this->date($h['cancel'] ?? ($h['cancelled_at'] ?? null)),
                    'file_path' => ! empty($h['pdf']) ? $h['pdf'] : null,
                    'file_name' => ! empty($h['pdf']) ? basename($h['pdf']) : null,
                    'created_at' => $this->ts($h['created_at'] ?? null) ?? now(),
                    'updated_at' => $this->ts($h['updated_at'] ?? null) ?? now(),
                    'deleted_at' => $deletedAt,
                ],
                'items' => $this->items($list),
            ];
        }

        return $out;
    }

    private function invoices(array $rows, array $customerIds, array $contractIdByNumber): array
    {
        $out = [];
        $id = 0;

        foreach ($this->group($rows, 'number') as $number => $group) {
            [$list, $deletedAt] = $this->split($group);
            $h = $list[0];

            if (! in_array((int) ($h['customer_id'] ?? 0), $customerIds, true)) {
                $this->warnings[] = "Invoice #$number skipped: customer {$h['customer_id']} was not found.";
                continue;
            }

            $date = $this->date($h['invoice_date'] ?? null) ?? $this->date($h['created_at'] ?? null) ?? now()->toDateString();
            $contractNumber = isset($h['contract']) ? (int) $h['contract'] : null;

            if ($contractNumber && ! isset($contractIdByNumber[$contractNumber])) {
                $this->warnings[] = "Invoice #$number references contract #$contractNumber, which is not in the dump; the link was dropped.";
            }

            $out[] = [
                'header' => [
                    'id' => ++$id,
                    'number' => $number,
                    'customer_id' => (int) $h['customer_id'],
                    'contract_id' => $contractIdByNumber[$contractNumber] ?? null,
                    'invoice_date' => $date,
                    'due_date' => $this->date($h['due_date'] ?? null) ?? $date,
                    'tax' => (float) ($h['tax'] ?? 0),
                    'discount' => (int) ($h['discount'] ?? 0),
                    'status' => $this->docStatus($h['status'] ?? null, ['Draft', 'Emailed', 'Paid', 'Uncollectible']),
                    'emailed_at' => $this->ts($h['emailed_at'] ?? null),
                    'created_at' => $this->ts($h['created_at'] ?? null) ?? now(),
                    'updated_at' => $this->ts($h['updated_at'] ?? null) ?? now(),
                    'deleted_at' => $deletedAt,
                ],
                'items' => $this->items($list),
            ];
        }

        return $out;
    }

    private function quotations(array $rows, array $customerIds): array
    {
        $out = [];
        $id = 0;

        foreach ($this->group($rows, 'number') as $number => $group) {
            [$list, $deletedAt] = $this->split($group);
            $h = $list[0];

            if (! in_array((int) ($h['customer_id'] ?? 0), $customerIds, true)) {
                $this->warnings[] = "Quotation #$number skipped: customer {$h['customer_id']} was not found.";
                continue;
            }

            $date = $this->date($h['quotation_date'] ?? ($h['date'] ?? null)) ?? $this->date($h['created_at'] ?? null) ?? now()->toDateString();

            $out[] = [
                'header' => [
                    'id' => ++$id,
                    'number' => $number,
                    'customer_id' => (int) $h['customer_id'],
                    'quotation_date' => $date,
                    'tax' => (float) ($h['tax'] ?? 0),
                    'discount' => (int) ($h['discount'] ?? 0),
                    'status' => $this->docStatus($h['status'] ?? null, ['Draft', 'Emailed', 'Accepted', 'Rejected']),
                    'emailed_at' => $this->ts($h['emailed_at'] ?? null),
                    'created_at' => $this->ts($h['created_at'] ?? null) ?? now(),
                    'updated_at' => $this->ts($h['updated_at'] ?? null) ?? now(),
                    'deleted_at' => $deletedAt,
                ],
                'items' => $this->items($list),
            ];
        }

        return $out;
    }

    // ------------------------------------------------------------------ writing

    private function insertDocuments(string $headerTable, string $itemTable, string $fk, array $docs): void
    {
        foreach (array_chunk($docs, 100) as $chunk) {
            DB::table($headerTable)->insert(array_column($chunk, 'header'));

            $items = [];
            foreach ($chunk as $doc) {
                foreach ($doc['items'] as $item) {
                    $items[] = $item + [$fk => $doc['header']['id']];
                }
            }
            foreach (array_chunk($items, 300) as $itemChunk) {
                DB::table($itemTable)->insert($itemChunk);
            }
        }
    }

    // ------------------------------------------------------------------ helpers

    private function docStatus(?string $value, array $allowed): string
    {
        foreach ($allowed as $s) {
            if (strcasecmp((string) $value, $s) === 0) {
                return $s;
            }
        }

        return $allowed[0];
    }

    private function date(?string $value): ?string
    {
        if (! $value || str_starts_with($value, '0000')) {
            return null;
        }

        return substr($value, 0, 10);
    }

    private function ts(?string $value): ?string
    {
        if (! $value || str_starts_with($value, '0000')) {
            return null;
        }

        return strlen($value) === 10 ? $value.' 00:00:00' : $value;
    }
}
