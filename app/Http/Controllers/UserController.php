<?php

namespace App\Http\Controllers;

use App\Enums\UserStatus;
use App\Http\Controllers\Concerns\PaginatesLists;
use App\Http\Requests\ListUsersRequest;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    use PaginatesLists;

    public function index(ListUsersRequest $request): View
    {
        return $this->list($request);
    }

    public function create(ListUsersRequest $request): View
    {
        return $this->list($request, new User);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        User::create([...$request->validated(), 'must_change_password' => true]);

        return redirect()->route('users.index')->with('success', 'Usuário cadastrado.');
    }

    public function edit(ListUsersRequest $request, User $user): View
    {
        return $this->list($request, $user);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $user->fill($request->safe(['name', 'email']));

        if ($request->filled('password')) {
            // A senha definida por outra pessoa é provisória. A que o usuário escolhe para si, não.
            $user->password = $request->validated('password');
            $user->must_change_password = $user->isNot($request->user());
        }

        $user->save();

        if ($user->is($request->user())) {
            // Sem isso, trocar a própria senha encerraria a sessão atual.
            Auth::setUser($user);
        }

        return redirect()->route('users.index', $request->query())->with('success', 'Usuário atualizado.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('delete', $user);

        $list = redirect()->route('users.index', $request->query());

        if ($user->sales()->exists() || $user->receivedPayments()->exists() || $user->refunds()->exists()) {
            $advice = $user->isBlocked() ? 'O acesso já está bloqueado.' : 'Para tirar o acesso, use "Bloquear usuário".';

            return $list->with('error', "O usuário {$user->name} tem vendas, pagamentos ou reembolsos registrados e não pode ser deletado. {$advice}");
        }

        $user->delete();

        return $list->with('success', 'Usuário deletado.');
    }

    /**
     * Mostra a lista. Quando recebe um usuário, abre por cima a gaveta com os dados dele.
     */
    private function list(ListUsersRequest $request, ?User $drawerUser = null): View
    {
        $query = User::query()
            ->when($request->validated('search'), fn ($query, $search) => $query->search($search))
            ->when($request->validated('status'), fn ($query, $status) => $query->status(UserStatus::from($status)))
            ->orderAlphabetically()
            ->orderBy('id');

        return view('users.index', [
            'users' => $this->paginate($query, 'users.index'),
            'activeFilters' => $request->activeFilters(),
            'drawerUser' => $drawerUser,
        ]);
    }
}
