<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

trait FiltersByPeriod
{
    /**
     * Do começo do primeiro dia até o fim do último. Um dos dois pode faltar.
     *
     * @param  Builder<static>  $query
     */
    public function scopeBetweenDays(Builder $query, string $column, ?string $first, ?string $last): void
    {
        $query
            ->when($first, fn ($query) => $query->where($column, '>=', $first))
            ->when($last, fn ($query) => $query->where($column, '<', Carbon::parse($last)->addDay()));
    }
}
