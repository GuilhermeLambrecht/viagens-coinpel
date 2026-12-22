<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotBlocked
{
    /**
     * Quem é bloqueado enquanto está usando o sistema sai na próxima página que abrir.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->isBlocked()) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => __('auth.blocked')]);
        }

        return $next($request);
    }
}
