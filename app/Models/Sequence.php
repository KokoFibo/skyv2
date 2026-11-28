<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Sequence extends Model
{
    public $timestamps = false;
    public $incrementing = false;
    protected $primaryKey = 'name';
    protected $keyType = 'string';
    protected $guarded = [];

    /** Atomically hands out the next document number (never reuses numbers of deleted documents). */
    public static function next(string $name, int $floor = 0): int
    {
        return DB::transaction(function () use ($name, $floor) {
            $row = static::query()->where('name', $name)->lockForUpdate()->first()
                ?? static::create(['name' => $name, 'value' => 0]);

            $row->value = max((int) $row->value, $floor) + 1;
            $row->save();

            return (int) $row->value;
        });
    }

    public static function bump(string $name, int $value): void
    {
        static::query()->updateOrCreate(['name' => $name], ['value' => $value]);
    }
}
