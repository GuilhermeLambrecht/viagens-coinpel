<?php

namespace App\Http\Requests\Auth;

use App\Enums\ActivityAction;
use App\Http\Requests\Concerns\LowercasesEmail;
use App\Models\Activity;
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
            $this->fail('auth.throttle', ['seconds' => RateLimiter::availableIn($this->throttleKey())], status: 429);
        }

        if (! $this->attempt()) {
            RateLimiter::hit($this->throttleKey());

            Activity::logAccess(ActivityAction::LoginFailed, null, "E-mail ou senha incorretos. E-mail digitado: {$this->input('email')}");

            $this->fail('auth.failed');
        }

        RateLimiter::clear($this->throttleKey());
    }

    protected function attempt(): bool
    {
        return Auth::attemptWhen($this->validated(), $this->isNotBlocked(...));
    }

    /**
     * O aviso de bloqueio só aparece com a senha certa, para não revelar quais e-mails têm cadastro.
     */
    private function isNotBlocked(User $user): bool
    {
        if ($user->isBlocked()) {
            Activity::logAccess(ActivityAction::LoginFailed, $user, 'Usuário bloqueado');

            $this->fail('auth.blocked');
        }

        return true;
    }

    /**
     * @param  array<string, int>  $replace
     */
    private function fail(string $message, array $replace = [], int $status = 422): never
    {
        throw ValidationException::withMessages(['email' => __($message, $replace)])->status($status);
    }

    private function throttleKey(): string
    {
        return $this->input('email').'|'.$this->ip();
    }
}
