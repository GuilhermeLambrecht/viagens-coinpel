<?php

namespace App\Http\Controllers;

use App\Enums\TripStatus;
use App\Http\Controllers\Concerns\PaginatesLists;
use App\Http\Requests\ListTripsRequest;
use App\Http\Requests\TripRequest;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TripController extends Controller
{
    use PaginatesLists;

    public function index(ListTripsRequest $request): View
    {
        $query = Trip::query()
            ->with(['vehicle', 'driver'])
            ->withCount('soldSeats')
            ->when($request->validated('search'), fn ($query, $search) => $query->search($search))
            ->when($request->validated('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->validated('rule'), fn ($query, $rule) => $query->where('rule', $rule))
            ->betweenDays('departure_at', $request->validated('from'), $request->validated('until'))
            ->nextFirst();

        return view('trips.index', [
            'trips' => $this->paginate($query, 'trips.index'),
            'activeFilters' => $request->activeFilters(),
        ]);
    }

    public function create(): View
    {
        return $this->form(new Trip);
    }

    /**
     * Abre o cadastro com os dados de outra viagem, inclusive os horários. Nada é salvo até enviar o formulário.
     */
    public function duplicate(Trip $trip): View
    {
        return $this->form($trip->copy(), $trip);
    }

    /**
     * Como o duplicate(), com a rota ao contrário. O horário da ida não serve para a volta, então fica em branco.
     */
    public function createReturn(Trip $trip): View
    {
        return $this->form($trip->copy()->fill(['origin' => $trip->destination, 'destination' => $trip->origin]));
    }

    public function store(TripRequest $request): RedirectResponse
    {
        Trip::create($request->tripData());

        return redirect()->route('trips.index')->with('success', 'Viagem cadastrada.');
    }

    public function edit(Trip $trip): View
    {
        return $this->form($trip);
    }

    public function update(TripRequest $request, Trip $trip): RedirectResponse
    {
        $wasCanceled = $trip->status === TripStatus::Canceled;

        $trip->update($request->tripData());

        if (! $wasCanceled && $trip->status === TripStatus::Canceled && $trip->hasRefundsToGive()) {
            return redirect()->route('trips.index', $request->query())->with('success', 'Viagem atualizada. Veja quem precisa ser reembolsado em "Ver passageiros".');
        }

        $moved = match ($count = $trip->bringPaymentsForward()) {
            0 => '',
            1 => ' 1 pagamento passou a vencer no dia da saída.',
            default => " {$count} pagamentos passaram a vencer no dia da saída.",
        };

        return redirect()->route('trips.index', $request->query())->with('success', "Viagem atualizada.{$moved}");
    }

    public function destroy(Request $request, Trip $trip): RedirectResponse
    {
        $list = redirect()->route('trips.index', $request->query());

        if ($trip->contracts()->exists()) {
            return $list->with('error', "A viagem {$trip->name} tem contratos e não pode ser deletada.");
        }

        if ($trip->packages()->exists()) {
            return $list->with('error', "A viagem {$trip->name} tem pacotes cadastrados e não pode ser deletada.");
        }

        if ($trip->costs()->exists()) {
            return $list->with('error', "A viagem {$trip->name} tem custos cadastrados e não pode ser deletada.");
        }

        $trip->delete();

        return $list->with('success', 'Viagem deletada.');
    }

    /**
     * @param  Trip|null  $original  De onde vêm os horários e a duração, quando a viagem é uma cópia.
     */
    private function form(Trip $trip, ?Trip $original = null): View
    {
        return view('trips.form', [
            'trip' => $trip,
            'schedule' => $original ?? $trip,
            'vehicles' => Vehicle::query()->orderBy('prefix')->get(),
            'drivers' => Driver::query()->orderAlphabetically()->orderBy('id')->get(),
        ]);
    }
}
