<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\Concerns\LowercasesEmail;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    use LowercasesEmail;

    private const MAX_ATTEMPTS = 5;

    protected function prepareForValidation(): void
    {
        $this->lowercaseEmail();
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Tenta entrar. Depois de cinco erros seguidos, o acesso fica bloqueado por um minuto.
     */
    public function authenticate(): void
    {
        if (RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            $this->fail('auth.throttle', ['seconds' => RateLimiter::availableIn($this->throttleKey())]);
        }

        // O aviso de bloqueio só aparece com a senha certa, para não revelar quais e-mails têm cadastro.
        $isNotBlocked = fn (User $user) => $user->isBlocked() ? $this->fail('auth.blocked') : true;

        if (! Auth::attemptWhen($this->validated(), $isNotBlocked)) {
            RateLimiter::hit($this->throttleKey());

            $this->fail('auth.failed');
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * @param  array<string, int>  $replace
     */
    private function fail(string $message, array $replace = []): never
    {
        throw ValidationException::withMessages(['email' => __($message, $replace)]);
    }

    private function throttleKey(): string
    {
        return $this->input('email').'|'.$this->ip();
    }
}
