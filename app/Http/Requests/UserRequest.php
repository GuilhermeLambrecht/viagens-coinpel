<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\LowercasesEmail;
use App\Models\User;
use App\Services\PasswordAttempts;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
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
            'password' => [$user ? 'nullable' : 'required', 'string', Password::defaults()],
            'current_password' => [Rule::excludeIf(! $this->changesOwnLogin()), 'bail', 'required', 'string', $this->matchesCurrentPassword(...)],
        ];
    }

    /**
     * Sem a senha atual, quem achasse o computador aberto trocaria o e-mail e a senha e ficaria com a conta.
     */
    private function changesOwnLogin(): bool
    {
        $user = $this->route('user');

        return $this->user()->is($user) && ($this->filled('password') || $this->input('email') !== $user->email);
    }

    private function matchesCurrentPassword(string $attribute, string $value, Closure $fail): void
    {
        $attempts = new PasswordAttempts($this->user()->email, $this->ip());

        if ($message = $attempts->waitMessage()) {
            $fail($message);
        } elseif (Hash::check($value, $this->user()->password)) {
            $attempts->recordSuccess();
        } else {
            $attempts->recordMistake();
            $fail('A senha atual está incorreta.');
        }
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['password' => $this->user()->is($this->route('user')) ? 'nova senha' : 'senha provisória'];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['current_password.required' => 'Para mudar o e-mail ou a senha, informe a senha atual.'];
    }
}
