<?php

namespace App\Http\Requests;

use App\Enums\ContractStatus;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Depois da venda, só dá para cancelar o contrato. "Pendente" e "Pago" dependem dos pagamentos.
 */
class UpdateContractRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['status' => ['bail', 'required', 'string', $this->isAllowed(...)]];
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
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['status' => 'situação'];
    }
}
