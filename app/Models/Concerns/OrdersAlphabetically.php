<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait OrdersAlphabetically
{
    /**
     * Ordem alfabética do português. Na ordem padrão do banco, "João" viria depois de "Jones".
     *
     * @param  Builder<static>  $query
     */
    public function scopeOrderAlphabetically(Builder $query, string $column = 'name'): void
    {
        $query->orderByRaw("{$column} COLLATE \"pt-BR-x-icu\"");
    }
}
