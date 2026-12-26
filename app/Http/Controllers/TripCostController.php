<?php

namespace App\Http\Controllers;

use App\Http\Requests\TripCostRequest;
use App\Models\Trip;
use App\Models\TripCost;
use App\Services\TripBalance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Os custos de uma viagem, na mesma tela que mostra o lucro dela.
 */
class TripCostController extends Controller
{
    public function index(Trip $trip): View
    {
        return $this->list($trip);
    }

    public function create(Trip $trip): View
    {
        return $this->list($trip, new TripCost);
    }

    public function store(TripCostRequest $request, Trip $trip): RedirectResponse
    {
        $trip->costs()->make($request->validated())->creator()->associate($request->user())->save();

        return $this->backToList($request, $trip, 'Custo cadastrado.');
    }

    public function edit(TripCost $cost): View
    {
        return $this->list($cost->trip, $cost);
    }

    public function update(TripCostRequest $request, TripCost $cost): RedirectResponse
    {
        $cost->update($request->validated());

        return $this->backToList($request, $cost->trip, 'Custo atualizado.');
    }

    public function destroy(Request $request, TripCost $cost): RedirectResponse
    {
        $cost->delete();

        return $this->backToList($request, $cost->trip, 'Custo deletado.');
    }

    /**
     * Mostra as contas e os custos, do mais novo para o mais antigo. Quando recebe um custo, abre por cima a gaveta com os dados dele.
     */
    private function list(Trip $trip, ?TripCost $drawerCost = null): View
    {
        return view('costs.index', [
            'trip' => $trip,
            'balance' => TripBalance::of(Trip::query()->whereKey($trip->id)->withBalance()->get()),
            'costs' => $trip->costs()->with('creator')->latest('id')->get(),
            'drawerCost' => $drawerCost,
        ]);
    }

    /**
     * Leva junto a busca da lista de viagens, para o "Voltar" cair no mesmo lugar.
     */
    private function backToList(Request $request, Trip $trip, string $message): RedirectResponse
    {
        return redirect()->route('trips.costs.index', ['trip' => $trip] + $request->query())->with('success', $message);
    }
}
