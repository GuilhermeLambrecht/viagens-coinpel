<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentRequest;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;

class PaymentController extends Controller
{
    public function update(PaymentRequest $request, Payment $payment): RedirectResponse
    {
        if (! $payment->isCollectable()) {
            return back()->with('error', Payment::NOT_COLLECTABLE);
        }

        $payment->update($request->validated());

        return back()->with('success', 'Vencimento atualizado.');
    }
}
