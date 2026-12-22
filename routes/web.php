<?php

use App\Http\Controllers\Auth\FirstAccessController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\UserBlockController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureUserIsNotBlocked;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');
});

// O auth.session encerra as sessões abertas de um usuário quando a senha dele é trocada.
Route::middleware(['auth', 'auth.session', EnsureUserIsNotBlocked::class])->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('first-access', [FirstAccessController::class, 'edit'])->name('first-access.edit');
    Route::put('first-access', [FirstAccessController::class, 'update'])->name('first-access.update');

    Route::middleware(EnsurePasswordIsChanged::class)->group(function () {
        Route::redirect('/', '/trips');

        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::post('users/{user}/block', [UserBlockController::class, 'store'])->name('users.block');
        Route::delete('users/{user}/block', [UserBlockController::class, 'destroy'])->name('users.unblock');

        // Telas ainda não criadas. O PR de cada módulo troca a sua linha pela rota definitiva.
        Route::view('clients', 'coming-soon', ['title' => 'Clientes'])->name('clients.index');
        Route::view('drivers', 'coming-soon', ['title' => 'Motoristas'])->name('drivers.index');
        Route::view('statistics', 'coming-soon', ['title' => 'Estatísticas'])->name('statistics.index');
        Route::view('vehicles', 'coming-soon', ['title' => 'Veículos'])->name('vehicles.index');
        Route::view('trips', 'coming-soon', ['title' => 'Viagens'])->name('trips.index');
        Route::view('contracts', 'coming-soon', ['title' => 'Contratos'])->name('contracts.index');
        Route::view('packages', 'coming-soon', ['title' => 'Pacotes'])->name('packages.index');

        // Demonstração dos componentes, disponível só no ambiente de desenvolvimento.
        if (app()->isLocal()) {
            Route::view('preview', 'preview.list', ['drawer' => false])->name('preview.list');
            Route::view('preview/drawer', 'preview.list', ['drawer' => true])->name('preview.drawer');
            Route::view('preview/form', 'preview.form')->name('preview.form');
        }
    });
});
