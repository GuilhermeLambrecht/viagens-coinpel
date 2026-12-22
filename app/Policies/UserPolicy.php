<?php

namespace App\Policies;

use App\Models\User;

/**
 * Ninguém bloqueia nem deleta a si mesmo, então sempre sobra um administrador ativo.
 */
class UserPolicy
{
    public function block(User $loggedUser, User $user): bool
    {
        return $loggedUser->isNot($user);
    }

    public function delete(User $loggedUser, User $user): bool
    {
        return $loggedUser->isNot($user);
    }
}
