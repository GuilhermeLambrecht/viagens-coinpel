<?php

namespace App\Http\Requests;

use App\Enums\State;
use App\Http\Requests\Concerns\LowercasesEmail;
use App\Http\Requests\Concerns\RemovesPunctuation;
use App\Models\Client;
use App\Rules\Cpf;
use App\Rules\Phone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClientRequest extends FormRequest
{
    use LowercasesEmail, RemovesPunctuation;

    protected function prepareForValidation(): void
    {
        $this->removePunctuation('cpf', 'phone');
        $this->lowercaseEmail();
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'cpf' => ['bail', 'required', new Cpf, Rule::unique(Client::class)->ignore($this->route('client'))],
            'phone' => ['bail', 'required', new Phone],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'state' => ['required', Rule::enum(State::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nome completo',
            'cpf' => 'CPF',
            'phone' => 'telefone',
            'city' => 'cidade',
            'state' => 'estado',
        ];
    }
}
