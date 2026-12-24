<?php

namespace App\Http\Requests;

use App\Enums\ContractStatus;
use App\Models\Client;
use App\Services\SeatSale;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ContractRequest extends FormRequest
{
    private ?SeatSale $sale = null;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        // Depois de cadastrado, só a situação do contrato muda.
        if ($this->route('contract')) {
            return ['status' => ['required', Rule::enum(ContractStatus::class), $this->staysCanceled(...)]];
        }

        return [
            'client_id' => ['bail', 'required', 'integer', Rule::exists(Client::class, 'id')],
            'purchase' => ['bail', 'required', 'regex:/^[0-9]{1,18}(-[0-9]{1,18})?$/D', $this->isForSale(...)],
            'seen_price' => ['nullable', 'string'],
            'status' => ['required', Rule::enum(ContractStatus::class)->except(ContractStatus::Canceled)],
        ];
    }

    /**
     * O lugar de um contrato cancelado já pode ter sido vendido para outra pessoa.
     */
    private function staysCanceled(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->route('contract')->status === ContractStatus::Canceled && $value !== ContractStatus::Canceled->value) {
            $fail('Um contrato cancelado não pode ser reaberto. Faça uma nova venda.');
        }
    }

    private function isForSale(string $attribute, mixed $value, Closure $fail): void
    {
        $this->sale = SeatSale::find($value);

        if (! $this->sale) {
            $fail('Escolha uma opção de uma viagem em andamento que ainda não saiu.');
        }
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [$this->checkSale(...)];
    }

    private function checkSale(Validator $validator): void
    {
        if (! $this->sale || $validator->errors()->isNotEmpty()) {
            return;
        }

        if ($problem = $this->sale->clientProblem($this->integer('client_id'))) {
            $validator->errors()->add('client_id', $problem);
        } elseif ($problem = $this->sale->seatsProblem() ?? $this->sale->priceProblem($this->input('seen_price'))) {
            $validator->errors()->add('purchase', $problem);
        }
    }

    /**
     * Dados de um contrato novo.
     *
     * @return array<string, mixed>
     */
    public function contractData(): array
    {
        return [...$this->safe()->only(['client_id', 'status']), ...$this->sale->contractData()];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['purchase.regex' => 'Escolha uma opção válida no campo :attribute.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'client_id' => 'cliente',
            'purchase' => 'passagem ou pacote',
            'status' => 'situação',
        ];
    }
}
