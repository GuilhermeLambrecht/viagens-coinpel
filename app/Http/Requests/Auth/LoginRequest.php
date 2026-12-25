<?php

namespace App\Http\Requests\Auth;

use App\Enums\ActivityAction;
use App\Http\Requests\Concerns\LowercasesEmail;
use App\Models\Activity;
use App\Models\User;
use App\Services\PasswordAttempts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    use LowercasesEmail;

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
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Tenta entrar. Depois de muitos erros seguidos, é preciso esperar um minuto.
     */
    public function authenticate(): void
    {
        $attempts = new PasswordAttempts($this->input('email'), $this->ip());

        if ($message = $attempts->waitMessage()) {
            $this->fail($message, status: 429);
        }

        if (! $this->attempt()) {
            $attempts->recordMistake();

            Activity::logAccess(ActivityAction::LoginFailed, null, "E-mail ou senha incorretos. E-mail digitado: {$this->input('email')}");

            $this->fail(__('auth.failed'));
        }

        $attempts->recordSuccess();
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

            $this->fail(__('auth.blocked'));
        }

        return true;
    }

    private function fail(string $message, int $status = 422): never
    {
        throw ValidationException::withMessages(['email' => $message])->status($status);
    }
}
