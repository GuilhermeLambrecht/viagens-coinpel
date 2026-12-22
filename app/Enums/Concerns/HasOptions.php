<?php

namespace App\Enums\Concerns;

trait HasOptions
{
    /**
     * Opções para os campos de seleção.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->all();
    }
}
