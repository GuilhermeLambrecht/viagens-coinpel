<?php

namespace App\Services;

use Illuminate\Support\Facades\RateLimiter;

/**
 * Limita as senhas erradas por minuto, no login do site, no da API e na troca da própria senha.
 */
class PasswordAttempts
{
    private const MAX_PER_EMAIL = 5;

    /** Mais alto porque os computadores da agência costumam sair para a internet com o mesmo IP. */
    private const MAX_PER_IP = 20;

    private string $emailKey;

    private string $ipKey;

    public function __construct(string $email, string $ip)
    {
        // O resumo tem tamanho fixo. Um e-mail comprido não caberia na coluna que guarda a chave.
        $this->emailKey = 'password-email:'.hash('sha256', "{$email}|{$ip}");
        $this->ipKey = "password-ip:{$ip}";
    }

    /**
     * O aviso para esperar, ou null se ainda dá para tentar.
     */
    public function waitMessage(): ?string
    {
        foreach ([$this->emailKey => self::MAX_PER_EMAIL, $this->ipKey => self::MAX_PER_IP] as $key => $max) {
            if (RateLimiter::tooManyAttempts($key, $max)) {
                return __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]);
            }
        }

        return null;
    }

    public function recordMistake(): void
    {
        RateLimiter::hit($this->emailKey);
        RateLimiter::hit($this->ipKey);
    }

    /**
     * Depois do acerto, só os erros do e-mail são esquecidos. Senão, bastaria ter uma conta para testar as outras sem limite.
     */
    public function recordSuccess(): void
    {
        RateLimiter::clear($this->emailKey);
    }
}
