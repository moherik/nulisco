<?php

namespace App\Rules;

use App\Support\Username as UsernameSupport;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Username implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! UsernameSupport::isValidFormat($value)) {
            $fail('Username hanya boleh berisi huruf kecil, angka, dan garis bawah (3-20 karakter).');

            return;
        }

        if (UsernameSupport::isReserved($value)) {
            $fail('Username ini tidak tersedia.');
        }
    }
}
