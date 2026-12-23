<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Auth\LoginRequest as WebLoginRequest;
use Illuminate\Support\Facades\Auth;

/**
 * Segue as regras do login do site, incluindo o limite de tentativas.
 */
class LoginRequest extends WebLoginRequest
{
    /**
     * A API não abre sessão, então só confere a senha. O bloqueio fica com a UserPolicy.
     */
    protected function attempt(): bool
    {
        return Auth::validate($this->validated());
    }
}
