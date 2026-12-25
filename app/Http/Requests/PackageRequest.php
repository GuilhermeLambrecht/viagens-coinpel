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

        // Quem já comprou conta com a viagem e os itens do dia da venda. Só uma página aberta antes da primeira venda ainda envia os dois.
        if ($this->route('package')?->contracts()->exists()) {
            return [...$rules, 'trip_id' => ['missing']];
        }

        return [
            ...$rules,
            'trip_id' => ['bail', 'required', 'integer', $this->tripWillStillHappen(...)],
            'items' => ['required', 'list'],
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
            'trip_id.missing' => 'O pacote acabou de ser vendido, então a viagem e os itens não mudam mais. Confira os dados e salve de novo.',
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
