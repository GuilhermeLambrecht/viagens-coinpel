<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PaginatesLists;
use App\Http\Requests\ClientRequest;
use App\Http\Requests\ListClientsRequest;
use App\Models\Client;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    use PaginatesLists;

    public function index(ListClientsRequest $request): View
    {
        return $this->list($request);
    }

    public function create(ListClientsRequest $request): View
    {
        return $this->list($request, new Client);
    }

    public function store(ClientRequest $request): RedirectResponse
    {
        Client::create($request->validated());

        return redirect()->route('clients.index')->with('success', 'Cliente cadastrado.');
    }

    public function edit(ListClientsRequest $request, Client $client): View
    {
        return $this->list($request, $client);
    }

    public function update(ClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->validated());

        return redirect()->route('clients.index', $request->query())->with('success', 'Cliente atualizado.');
    }

    public function destroy(Request $request, Client $client): RedirectResponse
    {
        $list = redirect()->route('clients.index', $request->query());

        if ($client->contracts()->exists()) {
            return $list->with('error', "O cliente {$client->name} tem contratos e não pode ser deletado.");
        }

        $client->delete();

        return $list->with('success', 'Cliente deletado.');
    }

    /**
     * Mostra a lista. Quando recebe um cliente, abre por cima a gaveta com os dados dele.
     */
    private function list(ListClientsRequest $request, ?Client $drawerClient = null): View
    {
        $query = Client::query()
            ->when($request->validated('search'), fn ($query, $search) => $query->search($search))
            ->when($request->validated('city'), fn ($query, $city) => $query->where('city', $city))
            ->when($request->validated('state'), fn ($query, $state) => $query->where('state', $state))
            ->orderAlphabetically()
            ->orderBy('id');

        return view('clients.index', [
            'clients' => $this->paginate($query, 'clients.index'),
            'activeFilters' => $request->activeFilters(),
            'cities' => Client::query()->groupBy('city')->orderAlphabetically('city')->pluck('city', 'city')->all(),
            'drawerClient' => $drawerClient,
        ]);
    }
}
