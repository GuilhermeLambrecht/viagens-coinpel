<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Http\Controllers\Concerns\PaginatesLists;
use App\Http\Requests\ContractRequest;
use App\Http\Requests\ListContractsRequest;
use App\Http\Requests\UpdateContractRequest;
use App\Models\Client;
use App\Models\Contract;
use App\Models\Trip;
use App\Models\User;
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

    /**
     * A venda também abre pelo menu de uma viagem ou de um cliente, que já vem escolhido.
     */
    public function create(ListContractsRequest $request, ?Trip $trip = null, ?Client $client = null): View
    {
        if ($trip && ! $trip->isForSale()) {
            // Quando o formulário volta com um erro, o motivo já está no campo.
            if (! $request->session()->has('errors')) {
                $request->session()->now('error', "A viagem {$trip->name} não está à venda.");
            }

            $trip = null;
        }

        return $this->list($request, new Contract)->with([
            'client' => $this->chosenClient($request, $client),
            'purchase' => $trip?->id,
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
        $request->saveSale();

        return redirect()->route('contracts.index')->with('success', $request->hasNewClient() ? 'Cliente e contrato cadastrados.' : 'Contrato cadastrado.');
    }

    public function edit(ListContractsRequest $request, Contract $contract): View
    {
        return $this->list($request, $contract->load(['payments.receiver', 'refund.refunder']));
    }

    public function update(UpdateContractRequest $request, Contract $contract): RedirectResponse
    {
        $contract->update($request->contractData());

        $notice = $contract->isToRefund() ? " Falta devolver {$contract->formattedRefund()} ao cliente." : '';

        return redirect($request->listUrl('contracts'))->with('success', "Contrato atualizado.{$notice}");
    }

    /**
     * O que já foi recebido é o registro de um dinheiro que entrou, e o cancelado conta uma venda desfeita. Só um contrato sem nada disso pode ter sido um engano.
     */
    public function destroy(Request $request, Contract $contract): RedirectResponse
    {
        $list = redirect($request->listUrl('contracts'));

        if ($contract->status === ContractStatus::Canceled) {
            return $list->with('error', "O contrato de {$contract->description()} foi cancelado e fica guardado como histórico.");
        }

        if ($contract->payments()->received()->exists()) {
            return $list->with('error', "O contrato de {$contract->description()} tem pagamento recebido e não pode ser deletado. Se o cliente desistiu, mude a situação para \"Cancelado\".");
        }

        $contract->delete();

        return $list->with('success', 'Contrato deletado.');
    }

    /**
     * Quando o formulário volta com um erro, vale o cliente que estava nele, e não o do menu.
     */
    private function chosenClient(Request $request, ?Client $client): ?Client
    {
        if (! $request->session()->hasOldInput()) {
            return $client;
        }

        $id = $request->old('client_id');

        return is_scalar($id) && preg_match('/^[0-9]{1,18}$/D', (string) $id) ? Client::find($id) : null;
    }

    /**
     * Mostra a lista na ordem das viagens, com os clientes de cada uma juntos. Quando recebe um contrato, abre por cima a gaveta com os dados dele.
     */
    private function list(ListContractsRequest $request, ?Contract $drawerContract = null): View
    {
        $query = Contract::query()
            ->with(['client', 'trip', 'package'])
            ->withMoney()
            ->when($request->validated('search'), fn ($query, $search) => $query->search($search))
            ->when($request->validated('status'), fn ($query, $status) => match ($status) {
                ContractStatus::LATE_FILTER => $query->late(),
                ContractStatus::TO_REFUND_FILTER => $query->toRefund(),
                default => $query->where('status', $status),
            })
            ->when($request->validated('trip_status'), fn ($query, $status) => $query->whereRelation('trip', 'status', $status))
            ->when($request->validated('seller'), fn ($query, $seller) => $query->where('seller_id', $seller))
            ->nextTripsFirst()
            ->orderByClient();

        return view('contracts.index', [
            'contracts' => $this->paginate($query, 'contracts.index'),
            'sellers' => User::query()->orderAlphabetically()->orderBy('id')->pluck('name', 'id')->all(),
            'activeFilters' => $request->activeFilters(),
            'drawerContract' => $drawerContract,
        ]);
    }
}
