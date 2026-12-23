<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Confere um telefone já sem pontuação: DDD e número, celular com nove dígitos ou fixo com oito.
 */
class Phone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^[1-9]{2}(9\d{8}|[2-5]\d{7})$/D', $value)) {
            $fail('Informe um telefone com DDD, como (53) 984492078.');
        }
    }
}
