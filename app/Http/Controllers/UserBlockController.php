<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UserBlockController extends Controller
{
    public function store(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('block', $user);

        $user->block();

        return redirect()->route('users.index', $request->query())->with('success', 'Usuário bloqueado.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('block', $user);

        $user->unblock();

        return redirect()->route('users.index', $request->query())->with('success', 'Usuário desbloqueado.');
    }
}
