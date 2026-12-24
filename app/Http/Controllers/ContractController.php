<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PaginatesLists;
use App\Http\Requests\ContractRequest;
use App\Http\Requests\ListContractsRequest;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContractController extends Controller
{
    use PaginatesLists;

    public function index(ListContractsRequest $request): View
    {
        return $this->list($request);
    }

    public function create(ListContractsRequest $request): View
    {
        return $this->list($request, new Contract)->with([
            'clients' => Client::query()->orderAlphabetically()->orderBy('id')->get(),
            'trips' => Trip::upcoming()
                ->with(['vehicle', 'packages' => fn ($query) => $query->orderAlphabetically()->orderBy('id')])
                ->withCount('soldSeats')
                ->orderBy('departure_at')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function store(ContractRequest $request): RedirectResponse
    {
        Contract::create($request->contractData());

        return redirect()->route('contracts.index')->with('success', 'Contrato cadastrado.');
    }

    public function edit(ListContractsRequest $request, Contract $contract): View
    {
        return $this->list($request, $contract);
    }

    public function update(ContractRequest $request, Contract $contract): RedirectResponse
    {
        $contract->update($request->validated());

        return redirect()->route('contracts.index', $request->query())->with('success', 'Contrato atualizado.');
    }

    public function destroy(Request $request, Contract $contract): RedirectResponse
    {
        $contract->delete();

        return redirect()->route('contracts.index', $request->query())->with('success', 'Contrato deletado.');
    }

    /**
     * Mostra a lista, com os clientes de cada viagem juntos. Quando recebe um contrato, abre por cima a gaveta com os dados dele.
     */
    private function list(ListContractsRequest $request, ?Contract $drawerContract = null): View
    {
        $query = Contract::query()
            ->with(['client', 'trip', 'package'])
            ->when($request->validated('search'), fn ($query, $search) => $query->search($search))
            ->when($request->validated('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->validated('trip_status'), fn ($query, $status) => $query->whereRelation('trip', 'status', $status))
            ->orderByDesc(Trip::select('departure_at')->whereColumn('trips.id', 'contracts.trip_id'))
            ->orderByDesc('trip_id')
            ->orderAlphabetically('(select clients.name from clients where clients.id = contracts.client_id)')
            ->orderBy('id');

        return view('contracts.index', [
            'contracts' => $this->paginate($query, 'contracts.index'),
            'activeFilters' => $request->activeFilters(),
            'drawerContract' => $drawerContract,
        ]);
    }
}
