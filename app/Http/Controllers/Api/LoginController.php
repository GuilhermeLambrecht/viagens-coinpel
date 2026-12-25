<?php

namespace App\Http\Controllers\Api;

use App\Enums\ActivityAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class LoginController extends Controller
{
    /**
     * Devolve um token que vale por 24 horas e apaga os que já venceram.
     */
    public function store(LoginRequest $request): JsonResponse
    {
        $request->authenticate();

        $user = Auth::getLastAttempted();

        $access = Gate::forUser($user)->inspect('useApi', User::class);

        if ($access->denied()) {
            Activity::logAccess(ActivityAction::LoginFailed, $user, $user->isBlocked() ? 'Usuário bloqueado' : 'Senha provisória ainda não trocada');
        }

        $access->authorize();

        $user->tokens()->where('expires_at', '<=', now())->delete();

        $token = $user->createToken('api', expiresAt: now()->addDay());

        Activity::logAccess(ActivityAction::LoggedIn, $user);

        return response()->json([
            'token' => $token->plainTextToken,
            'expires_at' => $token->accessToken->expires_at->toIso8601String(),
        ]);
    }
}
