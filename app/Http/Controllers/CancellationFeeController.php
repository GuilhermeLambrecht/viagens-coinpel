<?php

namespace App\Http\Controllers;

use App\Http\Requests\CancellationFeeRequest;
use App\Models\Contract;
use Illuminate\Http\RedirectResponse;

class CancellationFeeController extends Controller
{
    public function update(CancellationFeeRequest $request, Contract $contract): RedirectResponse
    {
        if (! $contract->canChangeFee()) {
            return back()->with('error', 'Esta multa não pode mais mudar. Confira o contrato e a viagem.');
        }

        $contract->update(['cancellation_fee' => $request->fee()]);

        return back()->with('success', 'Multa atualizada. '.($contract->isToRefund() ? "Falta devolver {$contract->formattedRefund()}." : 'Não há nada para devolver.'));
    }
}
