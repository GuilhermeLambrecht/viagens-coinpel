<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsChanged
{
    /**
     * Quem ainda usa a senha provisória só acessa a tela de criar uma nova senha.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->must_change_password) {
            // guest() guarda a página pedida, para voltar a ela depois da troca.
            return redirect()->guest(route('first-access.edit'));
        }

        return $next($request);
    }
}
