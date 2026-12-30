<?php

namespace App\Support;

use App\Models\Counter;

class CounterCodeGenerator
{
    public function next(): string
    {
        $max = 0;

        foreach (Counter::query()->pluck('code') as $code) {
            if (preg_match('/^CAISSE\s+(\d+)$/i', (string) $code, $matches) === 1) {
                $max = max($max, (int) $matches[1]);
            }
        }

        $next = $max + 1;

        do {
            $code = 'CAISSE '.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
            $next++;
        } while (Counter::query()->where('code', $code)->exists());

        return $code;
    }
}
