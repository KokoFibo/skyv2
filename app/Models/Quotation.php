<?php

namespace App\Models;

use App\Models\Concerns\HasLineItems;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quotation extends Model
{
    use HasLineItems, SoftDeletes;

    public const STATUSES = ['Draft', 'Emailed', 'Accepted', 'Rejected'];

    protected $guarded = [];

    protected $casts = [
        'quotation_date' => 'date',
        'emailed_at' => 'datetime',
        'tax' => 'float',
    ];

    public function items() { return $this->hasMany(QuotationItem::class)->orderBy('position'); }
    public function customer() { return $this->belongsTo(Customer::class)->withTrashed(); }

    public function getDisplayNumberAttribute(): string
    {
        return 'QUO'.$this->quotation_date->format('ym').str_pad($this->number, 2, '0', STR_PAD_LEFT);
    }
}
