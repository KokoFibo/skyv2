<?php

namespace App\Models;

use App\Models\Concerns\HasLineItems;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasLineItems, SoftDeletes;

    public const STATUSES = ['Draft', 'Emailed', 'Paid', 'Uncollectible'];

    protected $guarded = [];

    protected $casts = [
        'invoice_date' => 'date',
        'due_date' => 'date',
        'emailed_at' => 'datetime',
        'tax' => 'float',
    ];

    public function items() { return $this->hasMany(InvoiceItem::class)->orderBy('position'); }
    public function customer() { return $this->belongsTo(Customer::class)->withTrashed(); }
    public function contract() { return $this->belongsTo(Contract::class)->withTrashed(); }

    public function getDisplayNumberAttribute(): string
    {
        return 'INV'.$this->invoice_date->format('ym').str_pad($this->number, 2, '0', STR_PAD_LEFT);
    }
}
