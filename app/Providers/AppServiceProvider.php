<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Só números que cabem em um id do banco. Sem isso, /trips/abc/edit daria erro 500, e não página não encontrada.
        Route::patterns(array_fill_keys(['client', 'contract', 'driver', 'package', 'trip', 'user', 'vehicle'], '[0-9]{1,18}'));

        // Vale para toda senha nova. As que já existem continuam funcionando.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());
    }
}
