<?php

namespace App\View\Components;

use App\Models\Trip;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Sino do cabeçalho, com as viagens que saem nas próximas 24 horas e as que chegaram e falta concluir.
 */
class UpcomingTrips extends Component
{
    /** O painel aparece em todas as páginas. Se alguém deixar muitas para trás, o resto fica na lista de viagens. */
    private const MAX_TO_COMPLETE = 10;

    /**
     * @var Collection<int, Trip>
     */
    public Collection $leaving;

    /**
     * @var Collection<int, Trip>
     */
    public Collection $toComplete;

    public int $toCompleteCount;

    public function __construct()
    {
        $this->leaving = Trip::query()->leavingSoon()->orderBy('departure_at')->orderBy('id')->get();
        $this->toComplete = Trip::query()->waitingCompletion()->orderByDesc('arrival_at')->orderBy('id')->limit(self::MAX_TO_COMPLETE)->get();
        $this->toCompleteCount = Trip::query()->waitingCompletion()->count();
    }

    public function render(): View
    {
        return view('components.upcoming-trips');
    }
}
