<?php

namespace App\Http\Controllers;

use App\Models\Quotation;

class QuotationController extends DocumentController
{
    protected function modelClass(): string { return Quotation::class; }
    protected function type(): string { return 'quotation'; }
    protected function dateField(): string { return 'quotation_date'; }
    protected function statuses(): array { return Quotation::STATUSES; }
    protected function initialStatus(): string { return 'Draft'; }

    protected function headerRules(): array
    {
        return [
            'customer_id' => ['required', 'exists:customers,id'],
            'quotation_date' => ['required', 'date'],
            'tax' => ['required', 'numeric', 'min:0', 'max:50'],
            'discount' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
