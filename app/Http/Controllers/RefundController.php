<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Http\Requests\RefundRequest;
use App\Models\Contract;
use App\Models\Refund;
use Illuminate\Http\RedirectResponse;

class RefundController extends Controller
{
    public function store(RefundRequest $request, Contract $contract): RedirectResponse
    {
        if (! $contract->isToRefund()) {
            return back()->with('error', 'Este contrato não tem mais o que devolver. Confira o contrato e a viagem.');
        }

        $refund = Refund::give($contract, $request->refundMethod(), $request->user());

        return back()->with('success', "Reembolso de {$refund->formattedAmount()} registrado.");
    }

    public function destroy(Contract $contract): RedirectResponse
    {
        if (! $refund = $contract->refund) {
            return back()->with('error', 'Este reembolso já foi desfeito. Confira o contrato.');
        }

        $refund->undo();

        // Quem lembra do contrato valendo precisa saber que ele não voltou, para vender de novo se o cliente ainda for viajar.
        $notice = $refund->canceled_contract && $contract->status === ContractStatus::Canceled ? ' O contrato continua cancelado.' : '';

        return back()->with('success', "O reembolso de {$refund->formattedAmount()} voltou a ficar pendente.{$notice}");
    }
}
