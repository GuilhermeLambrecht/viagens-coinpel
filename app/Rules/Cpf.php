<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Confere os dois dígitos verificadores de um CPF já sem pontuação.
 */
class Cpf implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! $this->isValid($value)) {
            $fail('Informe um CPF válido.');
        }
    }

    private function isValid(string $cpf): bool
    {
        // Onze números iguais passam na conta, mas não são um CPF.
        if (! preg_match('/^\d{11}$/D', $cpf) || preg_match('/^(\d)\1{10}$/D', $cpf)) {
            return false;
        }

        $digits = substr($cpf, 0, 9);
        $digits .= $this->checkDigit($digits);
        $digits .= $this->checkDigit($digits);

        return $cpf === $digits;
    }

    private function checkDigit(string $digits): int
    {
        $weight = strlen($digits) + 1;
        $sum = 0;

        foreach (str_split($digits) as $digit) {
            $sum += (int) $digit * $weight--;
        }

        return $sum * 10 % 11 % 10;
    }
}
