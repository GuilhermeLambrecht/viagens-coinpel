<?php

namespace App\Models\Concerns;

trait FormatsPrice
{
    /**
     * Valor no formato R$ 1.250,00.
     */
    protected function formatPrice(?string $price): ?string
    {
        return $price === null ? null : 'R$ '.number_format((float) $price, 2, ',', '.');
    }
}
