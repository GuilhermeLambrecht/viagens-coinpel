<?php

namespace App\Policies;

use App\Models\User;

/**
 * Ninguém bloqueia a si mesmo, então sempre sobra um administrador ativo.
 */
class UserPolicy
{
    public function block(User $loggedUser, User $user): bool
    {
        return $loggedUser->isNot($user);
    }
}
