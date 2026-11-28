<?php

namespace App\Http\Controllers;

use App\Models\Contract;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ContractController extends DocumentController
{
    protected function modelClass(): string { return Contract::class; }
    protected function type(): string { return 'contract'; }
    protected function dateField(): string { return 'contract_date'; }
    protected function statuses(): array { return Contract::STATUSES; }
    protected function initialStatus(): string { return 'Sent'; }

    protected function headerRules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'contract_date' => ['required', 'date'],
            'begin_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:begin_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }

    protected function beforeCreate(Request $request): array
    {
        return array_merge(['sent_at' => now()->toDateString()], $this->storeFile($request));
    }

    protected function beforeUpdate(Request $request, Model $doc): array
    {
        if (! $request->hasFile('file')) {
            return [];
        }
        if ($doc->file_path) {
            Storage::delete($doc->file_path);
        }

        return $this->storeFile($request);
    }

    private function storeFile(Request $request): array
    {
        if (! $request->hasFile('file')) {
            return [];
        }
        $file = $request->file('file');

        return ['file_path' => $file->store('contracts'), 'file_name' => $file->getClientOriginalName()];
    }

    protected function statusDates(Model $doc, string $status): array
    {
        $today = now()->toDateString();

        return match ($status) {
            'Signed' => ['signed_at' => $doc->signed_at ?? $today],
            'Done' => ['done_at' => $doc->done_at ?? $today],
            'Cancelled' => ['cancelled_at' => $doc->cancelled_at ?? $today],
            default => [],
        };
    }

    protected function extraList(Model $d): array
    {
        return ['end_date' => $d->end_date->format('Y-m-d')];
    }

    protected function extraDetail(Model $d): array
    {
        $fmt = fn ($v) => $v?->format('Y-m-d');

        return [
            'begin_date' => $fmt($d->begin_date),
            'end_date' => $fmt($d->end_date),
            'sent_at' => $fmt($d->sent_at),
            'signed_at' => $fmt($d->signed_at),
            'done_at' => $fmt($d->done_at),
            'cancelled_at' => $fmt($d->cancelled_at),
            'file_name' => $d->file_name,
            'has_file' => (bool) $d->file_path,
        ];
    }

    protected function extraForm(?Model $d): array
    {
        return [
            'begin_date' => $d?->begin_date->format('Y-m-d'),
            'end_date' => $d?->end_date->format('Y-m-d'),
            'file_name' => $d?->file_name,
        ];
    }

    public function file(int|string $id)
    {
        $doc = Contract::findOrFail($id);
        abort_unless($doc->file_path && Storage::exists($doc->file_path), 404);

        return Storage::response($doc->file_path, $doc->file_name ?: 'contract.pdf');
    }

    public function pdf(Request $request, int|string $id)
    {
        return redirect()->route('contracts.file', $id);
    }

    public function email(Request $request, int|string $id)
    {
        abort(404);
    }
}
