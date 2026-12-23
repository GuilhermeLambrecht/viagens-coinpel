<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PaginatesLists;
use App\Http\Requests\DriverRequest;
use App\Http\Requests\ListDriversRequest;
use App\Models\Driver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        return $this->list($request, new Driver, 'drivers.form');
    }

    public function store(DriverRequest $request): RedirectResponse
    {
        $this->save($request, new Driver);

        return redirect()->route('drivers.index')->with('success', 'Motorista cadastrado.');
    }

    public function show(ListDriversRequest $request, Driver $driver): View
    {
        return $this->list($request, $driver, 'drivers.details');
    }

    public function edit(ListDriversRequest $request, Driver $driver): View
    {
        return $this->list($request, $driver, 'drivers.form');
    }

    public function update(DriverRequest $request, Driver $driver): RedirectResponse
    {
        $this->save($request, $driver);

        return redirect()->route('drivers.index', $request->query())->with('success', 'Motorista atualizado.');
    }

    public function destroy(Request $request, Driver $driver): RedirectResponse
    {
        $list = redirect()->route('drivers.index', $request->query());

        if ($driver->trips()->exists()) {
            return $list->with('error', "{$driver->name} tem viagens cadastradas e não pode ser deletado.");
        }

        $driver->delete();

        return $list->with('success', 'Motorista deletado.');
    }

    private function save(DriverRequest $request, Driver $driver): void
    {
        // Se a foto não puder ser gravada, os outros dados também não são salvos.
        DB::transaction(function () use ($request, $driver) {
            $driver->fill($request->driverData())->save();

            if ($photo = $request->file('photo')) {
                $driver->replacePhoto($photo);
            }
        });
    }

    /**
     * Mostra a lista. Quando recebe um motorista, abre por cima a gaveta com os detalhes ou o formulário dele.
     */
    private function list(ListDriversRequest $request, ?Driver $drawerDriver = null, ?string $drawerView = null): View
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
            'drawerView' => $drawerView,
        ]);
    }
}
