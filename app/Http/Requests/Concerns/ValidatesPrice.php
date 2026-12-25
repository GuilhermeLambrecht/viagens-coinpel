<?php

namespace App\Http\Requests\Concerns;

trait ValidatesPrice
{
    /**
     * Valor no formato brasileiro: "R$ 1.250,00" vira "1250.00".
     */
    private function readPrice(string $field): void
    {
        $price = $this->input($field);

        if (is_string($price) && preg_match('/^(?:R\$)?\s*(\d{1,3}(?:\.\d{3})+|\d+)(,\d{1,2})?$/D', trim($price), $parts)) {
            $this->merge([$field => str_replace('.', '', $parts[1]).str_replace(',', '.', $parts[2] ?? '')]);
        }
    }

    /**
     * @return list<string>
     */
    private function priceRules(string $presence = 'required'): array
    {
        return ['bail', $presence, 'decimal:0,2', 'between:0,99999.99'];
    }

    /**
     * @return array<string, string>
     */
    private function priceMessages(string $field): array
    {
        return [
            "{$field}.decimal" => 'Informe um valor como R$ 40,00.',
            "{$field}.between" => 'O valor deve ficar entre R$ 0,00 e R$ 99.999,99.',
        ];
    }
}
