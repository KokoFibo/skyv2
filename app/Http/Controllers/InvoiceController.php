<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Model;

class InvoiceController extends DocumentController
{
    protected function modelClass(): string { return Invoice::class; }
    protected function type(): string { return 'invoice'; }
    protected function dateField(): string { return 'invoice_date'; }
    protected function statuses(): array { return Invoice::STATUSES; }
    protected function initialStatus(): string { return 'Draft'; }

    protected function headerRules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'contract_id' => ['nullable', 'exists:contracts,id'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:invoice_date'],
            'tax' => ['required', 'numeric', 'min:0', 'max:50'],
            'discount' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function extraList(Model $d): array
    {
        return ['due_date' => $d->due_date->format('Y-m-d')];
    }

    protected function extraDetail(Model $d): array
    {
        return [
            'due_date' => $d->due_date->format('Y-m-d'),
            'contract' => $d->contract ? ['id' => $d->contract->id, 'number' => $d->contract->display_number] : null,
        ];
    }

    protected function extraForm(?Model $d): array
    {
        return ['contract_id' => $d?->contract_id, 'due_date' => $d?->due_date->format('Y-m-d')];
    }

    protected function formProps(?Model $d): array
    {
        $contracts = Contract::with(['items'])
            ->where(fn ($q) => $q->where('status', '!=', 'Cancelled')->when($d?->contract_id, fn ($q2) => $q2->orWhere('id', $d->contract_id)))
            ->orderByDesc('contract_date')->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'number' => $c->display_number,
                'customer_id' => $c->customer_id,
                'items' => $c->items->map(fn ($i) => ['package' => $i->package, 'description' => null, 'price' => (int) $i->price, 'qty' => (int) $i->qty])->values(),
            ]);

        return ['contracts' => $contracts];
    }
}
