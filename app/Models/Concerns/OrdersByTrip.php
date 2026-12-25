<?php

namespace App\Models\Concerns;

use App\Models\Trip;
use Illuminate\Database\Eloquent\Builder;

/**
 * Para o que pertence a uma viagem.
 */
trait OrdersByTrip
{
    /**
     * A mesma ordem da lista de viagens: primeiro as que ainda não chegaram, da mais próxima para a mais distante.
     *
     * @param  Builder<static>  $query
     */
    public function scopeNextTripsFirst(Builder $query): void
    {
        $departureOf = fn (Builder $trips) => $trips->select('departure_at')->whereColumn('trips.id', $this->qualifyColumn('trip_id'));

        // Para as outras, a primeira consulta volta vazia, e o Postgres deixa os vazios no fim.
        $query
            ->orderBy($departureOf(Trip::notArrived()))
            ->orderByDesc($departureOf(Trip::query()))
            ->orderByDesc('trip_id');
    }
}
