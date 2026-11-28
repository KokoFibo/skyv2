<?php

namespace App\Models\Concerns;

trait HasLineItems
{
    public function getSubtotalAttribute(): int
    {
        return (int) $this->items->sum(fn ($i) => $i->price * $i->qty);
    }

    /**
     * Same rule as the legacy application: tax is a withholding percentage that is
     * grossed-up, and the result is rounded to the nearest 1,000.
     * total = round(((subtotal - discount) / (100 - tax)) * 100 / 1000) * 1000
     */
    public function getTotalAttribute(): int
    {
        $base = max(0, $this->subtotal - (int) $this->discount);
        $tax = (float) ($this->tax ?? 0);

        return (int) (round(($base / (100 - $tax)) * 100 / 1000) * 1000);
    }
}
