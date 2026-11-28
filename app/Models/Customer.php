<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function getFullNameAttribute(): string
    {
        return trim(($this->salutation ? $this->salutation.' ' : '').$this->name);
    }
}
