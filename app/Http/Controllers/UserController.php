<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListUsersRequest;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    private const PER_PAGE = 10;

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

    /**
     * Mostra a lista. Quando recebe um usuário, abre por cima a gaveta com os dados dele.
     */
    private function list(ListUsersRequest $request, ?User $drawerUser = null): View
    {
        $query = User::query()
            ->when($request->validated('search'), fn ($query, $search) => $query->search($search))
            // Ordem do português: sem isso, "João" viria depois de "Jones".
            ->orderByRaw('name COLLATE "pt-BR-x-icu"')
            ->orderBy('id');

        $users = $query->paginate(self::PER_PAGE);

        // Se a página pedida não existe mais, mostra a última.
        if ($users->currentPage() > $users->lastPage()) {
            $users = $query->paginate(self::PER_PAGE, page: $users->lastPage());
        }

        return view('users.index', [
            'users' => $users->withPath(route('users.index'))->withQueryString(),
            'drawerUser' => $drawerUser,
        ]);
    }
}
