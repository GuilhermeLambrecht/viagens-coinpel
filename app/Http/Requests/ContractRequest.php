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
            'purchase' => ['bail', 'required', $this->isForSale(...)],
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
        $this->sale = is_scalar($value) ? SeatSale::find($value) : null;

        if (! $this->sale) {
            $fail('Esta opção não está mais à venda. Escolha outra.');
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
        if (! $this->sale) {
            return;
        }

        $errors = $validator->errors();

        if (! $this->hasNewClient() && ! $errors->has('client_id') && $problem = $this->sale->clientProblem($this->integer('client_id'))) {
            $errors->add('client_id', $problem);
        }

        // Vale mesmo com outros erros: a página volta com os dados novos, e a mudança passaria sem ninguém ver.
        if ($problem = $this->sale->seatsProblem() ?? $this->changeProblem()) {
            $errors->add('purchase', $problem);
        }
    }

    /**
     * O que a tela mostrava vem em "seen". Sem ele, não há com o que comparar.
     */
    private function changeProblem(): ?string
    {
        return $this->has('seen') ? $this->sale->changeProblem((array) $this->input('seen')) : null;
    }

    /**
     * Quem vai viajar, cadastrado agora se for um cliente novo. Se a venda não for salva, ele também não é.
     */
    public function saveClient(): Client
    {
        return $this->hasNewClient()
            ? Client::create($this->safe()->only(array_keys($this->clientRules())))
            : Client::findOrFail($this->validated('client_id'));
    }

    /**
     * Dados de um contrato novo. Quem vendeu é quem está no sistema, e não um campo do formulário.
     *
     * @return array<string, mixed>
     */
    public function contractData(): array
    {
        return [...$this->safe()->only('status'), ...$this->sale->contractData(), 'seller_id' => $this->user()->id];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->clientMessages(),
            'client_id.required' => 'Escolha um cliente da lista.',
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
