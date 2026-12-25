<?php

namespace App\Http\Controllers;

use App\Enums\ContractStatus;
use App\Http\Requests\ReceivePaymentRequest;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;

/**
 * Marca um pagamento como recebido e desfaz. A janela abre em mais de uma tela, e a resposta volta para a mesma.
 */
class PaymentReceiptController extends Controller
{
    public function store(ReceivePaymentRequest $request, Payment $payment): RedirectResponse
    {
        if (! $payment->isCollectable()) {
            return back()->with('error', Payment::NOT_COLLECTABLE);
        }

        $payment->receive($request->paymentMethod(), $request->user());

        $isPaid = $payment->contract->status === ContractStatus::Paid;

        return back()->with('success', "Pagamento de {$payment->formattedAmount()} recebido.".($isPaid ? ' O contrato está pago.' : ''));
    }

    public function destroy(Payment $payment): RedirectResponse
    {
        if (! $payment->canUndoReceipt()) {
            return back()->with('error', 'Este recebimento não pode mais ser desfeito. Confira o contrato.');
        }

        $payment->undoReceipt();

        return back()->with('success', "O pagamento de {$payment->formattedAmount()} voltou a ficar pendente.");
    }
}
