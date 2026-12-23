<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Ninguém bloqueia nem deleta a si mesmo, então sempre sobra um administrador ativo.
 */
class UserPolicy
{
    /**
     * Bloqueados e quem ainda não trocou a senha provisória ficam fora da API, como no site.
     */
    public function useApi(User $loggedUser): Response
    {
        return match (true) {
            $loggedUser->isBlocked() => Response::deny(__('auth.blocked')),
            $loggedUser->must_change_password => Response::deny(__('auth.provisional')),
            default => Response::allow(),
        };
    }

    public function block(User $loggedUser, User $user): bool
    {
        return $loggedUser->isNot($user);
    }

    public function delete(User $loggedUser, User $user): bool
    {
        return $loggedUser->isNot($user);
    }
}
