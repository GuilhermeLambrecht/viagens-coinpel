<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PaginatesLists;
use App\Http\Requests\ListVehiclesRequest;
use App\Http\Requests\VehicleRequest;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VehicleController extends Controller
{
    use PaginatesLists;

    public function index(ListVehiclesRequest $request): View
    {
        return $this->list($request);
    }

    public function create(ListVehiclesRequest $request): View
    {
        return $this->list($request, new Vehicle);
    }

    public function store(VehicleRequest $request): RedirectResponse
    {
        Vehicle::create($request->validated());

        return redirect()->route('vehicles.index')->with('success', 'Veículo cadastrado.');
    }

    public function edit(ListVehiclesRequest $request, Vehicle $vehicle): View
    {
        return $this->list($request, $vehicle);
    }

    public function update(VehicleRequest $request, Vehicle $vehicle): RedirectResponse
    {
        $vehicle->update($request->validated());

        return redirect()->route('vehicles.index', $request->query())->with('success', 'Veículo atualizado.');
    }

    public function destroy(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $list = redirect()->route('vehicles.index', $request->query());

        if ($vehicle->trips()->exists()) {
            return $list->with('error', "O veículo {$vehicle->prefix} tem viagens cadastradas e não pode ser deletado.");
        }

        $vehicle->delete();

        return $list->with('success', 'Veículo deletado.');
    }

    /**
     * Mostra a lista. Quando recebe um veículo, abre por cima a gaveta com os dados dele.
     */
    private function list(ListVehiclesRequest $request, ?Vehicle $drawerVehicle = null): View
    {
        $query = Vehicle::query()
            ->when($request->validated('search'), fn ($query, $search) => $query->search($search))
            ->when($request->validated('type'), fn ($query, $type) => $query->where('type', $type))
            ->when($request->validated('seat_type'), fn ($query, $seatType) => $query->where('seat_type', $seatType))
            ->orderBy('prefix');

        return view('vehicles.index', [
            'vehicles' => $this->paginate($query, 'vehicles.index'),
            'activeFilters' => $request->activeFilters(),
            'drawerVehicle' => $drawerVehicle,
        ]);
    }
}
