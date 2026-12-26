<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Http\Requests\Concerns\ShowsProblemAsNotice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RefundRequest extends FormRequest
{
    use ShowsProblemAsNotice;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'refund_method' => ['required', Rule::enum(PaymentMethod::class)],
            // O valor que a pessoa viu na janela. Enquanto isso, alguém pode ter mudado a multa.
            'refund_amount' => ['required', Rule::in([$this->route('contract')->refundAmount()])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'refund_method.*' => 'Escolha a forma do reembolso.',
            'refund_amount.*' => 'O valor a devolver mudou. Confira o contrato e tente de novo.',
        ];
    }

    public function refundMethod(): PaymentMethod
    {
        return $this->enum('refund_method', PaymentMethod::class);
    }
}
