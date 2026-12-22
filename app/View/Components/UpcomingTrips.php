<?php

namespace App\View\Components;

use App\Models\Trip;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Sino do cabeçalho, com as viagens que saem nas próximas 24 horas.
 */
class UpcomingTrips extends Component
{
    /**
     * @var Collection<int, Trip>
     */
    public Collection $trips;

    public function __construct()
    {
        $this->trips = Trip::query()->leavingSoon()->orderBy('departure_at')->orderBy('id')->get();
    }

    public function render(): View
    {
        return view('components.upcoming-trips');
    }
}
