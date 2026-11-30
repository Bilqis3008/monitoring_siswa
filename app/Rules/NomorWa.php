<?php

namespace App\Rules;

use App\Support\NomorHp;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Nomor WhatsApp Indonesia yang valid (08xx, 628xx, atau +628xx).
 * Simpan hasil NomorHp::normalisasi() setelah validasi supaya format di database seragam.
 */
class NomorWa implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || NomorHp::normalisasi($value) === null) {
            $fail('Nomor :attribute tidak valid. Gunakan nomor seluler, mis. 0812xxxxxxxx.');
        }
    }
}
