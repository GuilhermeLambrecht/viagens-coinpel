<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PaginatesLists;
use App\Http\Requests\ListPackagesRequest;
use App\Http\Requests\PackageRequest;
use App\Models\Package;
use App\Models\Trip;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PackageController extends Controller
{
    use PaginatesLists;

    public function index(ListPackagesRequest $request): View
    {
        return $this->list($request);
    }

    public function create(ListPackagesRequest $request): View
    {
        return $this->list($request, new Package);
    }

    public function store(PackageRequest $request): RedirectResponse
    {
        Package::create($request->validated());

        return redirect()->route('packages.index')->with('success', 'Pacote cadastrado.');
    }

    public function edit(ListPackagesRequest $request, Package $package): View
    {
        return $this->list($request, $package);
    }

    public function update(PackageRequest $request, Package $package): RedirectResponse
    {
        $package->update($request->validated());

        return redirect()->route('packages.index', $request->query())->with('success', 'Pacote atualizado.');
    }

    public function destroy(Request $request, Package $package): RedirectResponse
    {
        $list = redirect()->route('packages.index', $request->query());

        if ($package->contracts()->exists()) {
            return $list->with('error', "O pacote {$package->name} tem contratos e não pode ser deletado.");
        }

        $package->delete();

        return $list->with('success', 'Pacote deletado.');
    }

    /**
     * Mostra a lista, na mesma ordem das viagens. Quando recebe um pacote, abre por cima a gaveta com os dados dele.
     */
    private function list(ListPackagesRequest $request, ?Package $drawerPackage = null): View
    {
        $query = Package::query()
            ->with('trip')
            ->when($request->validated('search'), fn ($query, $search) => $query->search($search))
            ->when($request->validated('item'), fn ($query, $item) => $query->whereJsonContains('items', $item))
            ->when($request->validated('status'), fn ($query, $status) => $query->whereRelation('trip', 'status', $status))
            ->orderByDesc(Trip::select('departure_at')->whereColumn('trips.id', 'packages.trip_id'))
            ->orderAlphabetically()
            ->orderBy('id');

        return view('packages.index', [
            'packages' => $this->paginate($query, 'packages.index'),
            'activeFilters' => $request->activeFilters(),
            'drawerPackage' => $drawerPackage,
            'trips' => $drawerPackage ? $this->tripsFor($drawerPackage) : null,
        ]);
    }

    /**
     * Viagens que ainda vão acontecer, a partir da mais próxima, e a que o pacote já tem.
     *
     * @return Collection<int, Trip>
     */
    private function tripsFor(Package $package): Collection
    {
        return Trip::upcoming()->orWhere('id', $package->trip_id)->with('vehicle')->orderBy('departure_at')->orderBy('id')->get();
    }
}
