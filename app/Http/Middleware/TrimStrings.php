<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TrimStrings as Middleware;

class TrimStrings extends Middleware
{
    /**
     * The names of the attributes that should not be trimmed.
     *
     * @var array<int, string>
     */
    protected $except = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Pertahankan indentasi Tab (\t) awal baris pada uraian & sub-poin Bab II laporan.
     */
    protected function transform($key, $value)
    {
        if (is_string($key) && str_starts_with($key, 'gambaran_umum_items.') && (str_ends_with($key, '.isi') || str_contains($key, '.sub_poin.'))) {
            return $value;
        }

        return parent::transform($key, $value);
    }
}
