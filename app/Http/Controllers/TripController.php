<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PaginatesLists;
use App\Http\Requests\ListTripsRequest;
use App\Http\Requests\TripRequest;
use App\Models\Driver;
use App\Models\Trip;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TripController extends Controller
{
    use PaginatesLists;

    public function index(ListTripsRequest $request): View
    {
        $query = Trip::query()
            ->with(['vehicle', 'driver'])
            ->when($request->validated('search'), fn ($query, $search) => $query->search($search))
            ->when($request->validated('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->validated('rule'), fn ($query, $rule) => $query->where('rule', $rule))
            ->orderByDesc('departure_at')
            ->orderByDesc('id');

        return view('trips.index', ['trips' => $this->paginate($query, 'trips.index')]);
    }

    public function create(): View
    {
        return $this->form(new Trip);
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
        $trip->update($request->tripData());

        return redirect()->route('trips.index', $request->query())->with('success', 'Viagem atualizada.');
    }

    private function form(Trip $trip): View
    {
        return view('trips.form', [
            'trip' => $trip,
            'vehicles' => Vehicle::query()->orderBy('prefix')->get(),
            'drivers' => Driver::query()->orderByRaw('name COLLATE "pt-BR-x-icu"')->orderBy('id')->get(),
        ]);
    }
}
