<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\LowercasesEmail;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    use LowercasesEmail;

    protected function prepareForValidation(): void
    {
        $this->lowercaseEmail();
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)->ignore($user)],
            // Na edição, a senha em branco mantém a atual.
            'password' => [$user ? 'nullable' : 'required', 'string', Password::min(8)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['password' => $this->user()->is($this->route('user')) ? 'nova senha' : 'senha provisória'];
    }
}
