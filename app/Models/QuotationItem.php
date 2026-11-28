<?php

namespace App\Models;

use App\Support\HtmlSanitizer;
use Illuminate\Database\Eloquent\Model;

class QuotationItem extends Model
{
    public $timestamps = false;

    protected $table = 'quotation_items';

    protected $guarded = [];

    public function setDescriptionAttribute(?string $value): void
    {
        $this->attributes['description'] = HtmlSanitizer::clean($value);
    }

    public function quotation()
    {
        return $this->belongsTo(Quotation::class);
    }
}
