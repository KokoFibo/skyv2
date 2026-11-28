<?php

namespace App\Models;

use App\Models\Concerns\HasLineItems;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contract extends Model
{
    use HasLineItems, SoftDeletes;

    public const STATUSES = ['Sent', 'Signed', 'Done', 'Cancelled'];

    protected $guarded = [];

    protected $casts = [
        'contract_date' => 'date',
        'begin_date' => 'date',
        'end_date' => 'date',
        'sent_at' => 'date',
        'signed_at' => 'date',
        'done_at' => 'date',
        'cancelled_at' => 'date',
    ];

    public function items() { return $this->hasMany(ContractItem::class)->orderBy('position'); }
    public function customer() { return $this->belongsTo(Customer::class)->withTrashed(); }
    public function invoices() { return $this->hasMany(Invoice::class); }

    public function getDisplayNumberAttribute(): string
    {
        return 'C/'.$this->contract_date->format('ym').'/'.str_pad($this->number, 2, '0', STR_PAD_LEFT);
    }
}
