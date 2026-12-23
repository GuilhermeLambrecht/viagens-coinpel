<?php

namespace App\Http\Requests;

use App\Enums\PackageItem;
use App\Http\Requests\Concerns\ValidatesPrice;
use App\Models\Trip;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PackageRequest extends FormRequest
{
    use ValidatesPrice;

    protected function prepareForValidation(): void
    {
        $this->readPrice('price');
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'price' => $this->priceRules(),
        ];

        // Quem já comprou conta com a viagem e os itens do dia da venda.
        if ($this->route('package')?->contracts()->exists()) {
            return $rules;
        }

        return [
            ...$rules,
            'trip_id' => ['bail', 'required', 'integer', $this->tripWillStillHappen(...)],
            'items' => ['required', 'array'],
            'items.*' => ['distinct', Rule::enum(PackageItem::class)],
        ];
    }

    /**
     * Um pacote já cadastrado pode ser corrigido mesmo depois que a viagem dele saiu ou foi cancelada.
     */
    private function tripWillStillHappen(string $attribute, mixed $value, Closure $fail): void
    {
        $isUnchanged = (int) $value === $this->route('package')?->trip_id;

        if (! $isUnchanged && Trip::upcoming()->whereKey($value)->doesntExist()) {
            $fail('Escolha uma viagem em andamento que ainda não saiu.');
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Escolha pelo menos um item.',
            ...$this->priceMessages('price'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nome do pacote',
            'trip_id' => 'viagem',
            'price' => 'valor por pessoa',
            'items' => 'itens inclusos',
            'items.*' => 'item incluso',
        ];
    }
}
