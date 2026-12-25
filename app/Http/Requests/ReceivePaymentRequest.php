<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Http\Requests\Concerns\ShowsProblemAsNotice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReceivePaymentRequest extends FormRequest
{
    use ShowsProblemAsNotice;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['payment_method' => ['required', Rule::enum(PaymentMethod::class)]];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['payment_method.*' => 'Escolha a forma de pagamento.'];
    }

    public function paymentMethod(): PaymentMethod
    {
        return $this->enum('payment_method', PaymentMethod::class);
    }
}
