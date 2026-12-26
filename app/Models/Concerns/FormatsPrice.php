<?php

namespace App\Models\Concerns;

trait FormatsPrice
{
    /**
     * Valor no formato R$ 1.250,00. Um prejuízo fica como -R$ 1.250,00.
     */
    protected function formatPrice(?string $price): ?string
    {
        if ($price === null) {
            return null;
        }

        return ((float) $price < 0 ? '-' : '').'R$ '.number_format(abs((float) $price), 2, ',', '.');
    }
}
