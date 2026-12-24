<?php

namespace App\Http\Requests;

use App\Enums\ContractStatus;
use App\Http\Requests\Concerns\ValidatesClient;
use App\Models\Client;
use App\Services\SeatSale;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ContractRequest extends FormRequest
{
    use ValidatesClient;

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
            ...$this->hasNewClient() ? $this->clientRules() : ['client_id' => ['bail', 'required', 'integer', Rule::exists(Client::class, 'id')]],
            'purchase' => ['bail', 'required', 'regex:/^[0-9]{1,18}(-[0-9]{1,18})?$/D', $this->isForSale(...)],
            'seen_price' => ['nullable', 'string'],
            'status' => ['required', Rule::enum(ContractStatus::class)->except(ContractStatus::Canceled)],
        ];
    }

    /**
     * Quem ainda não tem cadastro pode ser cadastrado junto com a venda.
     */
    public function hasNewClient(): bool
    {
        return $this->boolean('new_client');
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

        if (! $this->hasNewClient() && $problem = $this->sale->clientProblem($this->integer('client_id'))) {
            $validator->errors()->add('client_id', $problem);
        } elseif ($problem = $this->sale->seatsProblem() ?? $this->sale->priceProblem($this->input('seen_price'))) {
            $validator->errors()->add('purchase', $problem);
        }
    }

    /**
     * Quem vai viajar. Se a venda não for salva, o cliente novo também não é.
     */
    public function client(): Client
    {
        return $this->hasNewClient()
            ? Client::create($this->safe()->only(array_keys($this->clientRules())))
            : Client::findOrFail($this->validated('client_id'));
    }

    /**
     * Dados de um contrato novo.
     *
     * @return array<string, mixed>
     */
    public function contractData(): array
    {
        return [...$this->safe()->only('status'), ...$this->sale->contractData()];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_id.required' => 'Escolha um cliente da lista.',
            'purchase.regex' => 'Escolha uma opção válida no campo :attribute.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            ...$this->clientAttributes(),
            'client_id' => 'cliente',
            'purchase' => 'passagem ou pacote',
            'status' => 'situação',
        ];
    }
}
