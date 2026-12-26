<?php

namespace App\Http\Requests;

use App\Enums\ContractStatus;
use App\Enums\TripStatus;
use App\Http\Requests\Concerns\ValidatesCancellationFee;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Depois da venda, só dá para cancelar o contrato, com ou sem multa. "Pendente" e "Pago" dependem dos pagamentos.
 */
class UpdateContractRequest extends FormRequest
{
    use ValidatesCancellationFee;

    protected function prepareForValidation(): void
    {
        $this->readPrice('cancellation_fee');
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['bail', 'required', 'string', $this->isAllowed(...), $this->hasNoFeeFromTheAgency(...)],
            'cancellation_fee' => $this->isCanceling() ? $this->feeRules() : ['exclude'],
        ];
    }

    private function isAllowed(string $attribute, string $value, Closure $fail): void
    {
        $current = $this->route('contract')->status;

        if (array_key_exists($value, $current->nextOptions())) {
            return;
        }

        // O lugar de um contrato cancelado já pode ter sido vendido para outra pessoa.
        $fail($current === ContractStatus::Canceled
            ? 'Um contrato cancelado não pode ser reaberto. Faça uma nova venda.'
            : 'A situação muda sozinha quando os pagamentos são recebidos. Aqui, só dá para cancelar.');
    }

    /**
     * O campo da multa não aparece em uma viagem cancelada, mas ela pode ter sido cancelada com a gaveta já aberta.
     */
    private function hasNoFeeFromTheAgency(string $attribute, string $value, Closure $fail): void
    {
        if ($this->isCanceling() && $this->input('cancellation_fee') > 0 && $this->route('contract')->trip->status === TripStatus::Canceled) {
            $fail('A agência cancelou esta viagem, então não há multa. O cliente recebe tudo de volta.');
        }
    }

    private function isCanceling(): bool
    {
        return $this->route('contract')->status !== ContractStatus::Canceled && $this->input('status') === ContractStatus::Canceled->value;
    }

    /**
     * @return array<string, mixed>
     */
    public function contractData(): array
    {
        $data = $this->validated();

        if ($this->isCanceling()) {
            $data['cancellation_fee'] ??= 0;
        }

        return $data;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->feeMessages('cancellation_fee');
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['status' => 'situação'];
    }
}
