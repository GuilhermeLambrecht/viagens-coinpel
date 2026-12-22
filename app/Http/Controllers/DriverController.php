<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PaginatesLists;
use App\Http\Requests\DriverRequest;
use App\Http\Requests\ListDriversRequest;
use App\Models\Driver;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DriverController extends Controller
{
    use PaginatesLists;

    public function index(ListDriversRequest $request): View
    {
        return $this->list($request);
    }

    public function create(ListDriversRequest $request): View
    {
        return $this->list($request, new Driver);
    }

    public function store(DriverRequest $request): RedirectResponse
    {
        Driver::create($request->driverData());

        return redirect()->route('drivers.index')->with('success', 'Motorista cadastrado.');
    }

    public function edit(ListDriversRequest $request, Driver $driver): View
    {
        return $this->list($request, $driver);
    }

    public function update(DriverRequest $request, Driver $driver): RedirectResponse
    {
        $driver->update($request->driverData());

        return redirect()->route('drivers.index', $request->query())->with('success', 'Motorista atualizado.');
    }

    /**
     * Mostra a lista. Quando recebe um motorista, abre por cima a gaveta com os dados dele.
     */
    private function list(ListDriversRequest $request, ?Driver $drawerDriver = null): View
    {
        $alphabetically = fn (string $column) => "{$column} COLLATE \"pt-BR-x-icu\"";

        $query = Driver::query()
            ->when($request->validated('search'), fn ($query, $search) => $query->search($search))
            ->when($request->validated('city'), fn ($query, $city) => $query->where('city', $city))
            ->when($request->validated('state'), fn ($query, $state) => $query->where('state', $state))
            ->orderByRaw($alphabetically('name'))
            ->orderBy('id');

        return view('drivers.index', [
            'drivers' => $this->paginate($query, 'drivers.index'),
            'cities' => Driver::query()->groupBy('city')->orderByRaw($alphabetically('city'))->pluck('city', 'city')->all(),
            'drawerDriver' => $drawerDriver,
        ]);
    }
}
