<?php

namespace App\Http\Requests\Concerns;

use App\Enums\State;
use App\Models\Client;
use App\Rules\Cpf;
use App\Rules\Phone;
use Illuminate\Validation\Rule;

/**
 * Os dados de um cliente, que pode ser cadastrado na tela dele ou junto com a primeira compra.
 */
trait ValidatesClient
{
    use LowercasesEmail, RemovesPunctuation;

    protected function prepareForValidation(): void
    {
        $this->removePunctuation('cpf', 'phone');
        $this->removeCountryCode('phone');
        $this->lowercaseEmail();
    }

    /**
     * @param  Client|null  $current  O cliente que está sendo editado. No cadastro, não há nenhum.
     * @return array<string, list<mixed>>
     */
    private function clientRules(?Client $current = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'birth_date' => ['bail', 'required', 'date_format:Y-m-d', 'after:1900-01-01', 'before_or_equal:today'],
            'cpf' => ['bail', 'required', new Cpf, Rule::unique(Client::class)->ignore($current)],
            'phone' => ['bail', 'required', new Phone],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', Rule::enum(State::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function clientMessages(): array
    {
        return array_fill_keys(['birth_date.date_format', 'birth_date.after', 'birth_date.before_or_equal'], 'Informe uma data de nascimento válida.');
    }

    /**
     * @return array<string, string>
     */
    private function clientAttributes(): array
    {
        return [
            'name' => 'nome completo',
            'birth_date' => 'data de nascimento',
            'cpf' => 'CPF',
            'phone' => 'telefone',
            'city' => 'cidade',
            'state' => 'estado',
        ];
    }
}
