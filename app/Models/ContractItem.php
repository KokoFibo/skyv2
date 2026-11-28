<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Model;

class ContractItem extends Model
{
    public $timestamps = false;

    protected $table = 'contract_items';

    protected $guarded = [];

    public function setDescriptionAttribute(?string $value): void
    {
        $this->attributes['description'] = HtmlSanitizer::clean($value);
    }

    public function contract()
    {
        return $this->belongsTo(Contract::class);
    }
}
