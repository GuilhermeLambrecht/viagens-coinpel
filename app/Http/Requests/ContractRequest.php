<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Http\Requests\Concerns\ValidatesClient;
use App\Http\Requests\Concerns\ValidatesPrice;
use App\Models\Client;
use App\Services\PaymentPlan;
use App\Services\SeatSale;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Uma venda: quem vai viajar, o que comprou e como vai pagar.
 */
class ContractRequest extends FormRequest
{
    use ValidatesClient {
        prepareForValidation as prepareClient;
    }
    use ValidatesPrice;

    private ?SeatSale $sale = null;

    private ?PaymentPlan $plan = null;

    protected function prepareForValidation(): void
    {
        $this->prepareClient();
        $this->readPrice('discount');
        $this->readPrice('down_payment');
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->hasNewClient() ? $this->clientRules() : ['client_id' => ['bail', 'required', 'integer', Rule::exists(Client::class, 'id')]],
            'purchase' => ['bail', 'required', $this->isForSale(...)],
            'discount' => $this->priceRules('nullable'),
            'down_payment' => $this->priceRules('nullable'),
            'down_payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'due_dates' => ['bail', 'nullable', 'list', 'max:'.PaymentPlan::MAX_INSTALLMENTS],
            'due_dates.*' => ['bail', 'required', 'date_format:Y-m-d'],
        ];
    }

    /**
     * Quem ainda não tem cadastro pode ser cadastrado junto com a venda.
     */
    public function hasNewClient(): bool
    {
        return $this->boolean('new_client');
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
        return [$this->checkSale(...), $this->checkPayments(...)];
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

    private function checkPayments(Validator $validator): void
    {
        $errors = $validator->errors();

        if (! $this->sale || $errors->hasAny(['discount', 'down_payment', 'down_payment_method', 'due_dates', 'due_dates.*'])) {
            return;
        }

        $this->plan = $this->sale->paymentPlan($this->input('discount'), $this->input('down_payment'), $this->input('due_dates') ?? []);

        foreach ($this->plan->problem() as $field => $problem) {
            $errors->add($field, $problem);
        }

        if ($this->plan->hasDownPayment() && ! $this->filled('down_payment_method')) {
            $errors->add('down_payment_method', 'Escolha como a entrada foi paga.');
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
     * Quem vendeu e recebeu é quem está no sistema, e não um campo do formulário.
     */
    public function saveSale(): void
    {
        $contract = $this->saveClient()->contracts()->create([
            ...$this->sale->contractData(),
            ...$this->plan->contractData(),
            'seller_id' => $this->user()->id,
        ]);

        $this->plan->savePayments($contract, $this->enum('down_payment_method', PaymentMethod::class), $this->user());
    }

    /**
     * Quem vai viajar, cadastrado agora se for um cliente novo. Se a venda não for salva, ele também não é.
     */
    private function saveClient(): Client
    {
        return $this->hasNewClient()
            ? Client::create($this->safe()->only(array_keys($this->clientRules())))
            : Client::findOrFail($this->validated('client_id'));
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->clientMessages(),
            ...$this->priceMessages('discount'),
            ...$this->priceMessages('down_payment'),
            'client_id.required' => 'Escolha um cliente da lista.',
            'due_dates.*' => 'Informe o vencimento de cada parcela.',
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
            'discount' => 'desconto',
            'down_payment' => 'entrada',
            'down_payment_method' => 'forma de pagamento',
            'due_dates' => 'vencimentos',
        ];
    }
}
