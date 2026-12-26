<?php

namespace App\Http\Requests;

use App\Enums\CostType;
use App\Http\Requests\Concerns\ValidatesPrice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TripCostRequest extends FormRequest
{
    use ValidatesPrice;

    protected function prepareForValidation(): void
    {
        $this->readPrice('amount');
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(CostType::class)],
            'description' => ['nullable', 'required_if:type,'.CostType::Other->value, 'string', 'max:255'],
            'amount' => [...$this->priceRules(), 'min:0.01'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'description.required_if' => 'Em "Outros", diga o que foi pago.',
            'amount.min' => 'Informe um valor maior que zero.',
            ...$this->priceMessages('amount'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'tipo',
            'description' => 'descrição',
            'amount' => 'valor',
        ];
    }
}
