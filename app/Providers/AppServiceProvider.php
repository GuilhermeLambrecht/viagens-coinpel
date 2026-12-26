<?php

namespace App\Providers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Só números que cabem em um id do banco. Sem isso, /trips/abc/edit daria erro 500, e não página não encontrada.
        Route::patterns(array_fill_keys(['client', 'contract', 'cost', 'driver', 'package', 'payment', 'trip', 'user', 'vehicle'], '[0-9]{1,18}'));

        // O que volta para um campo depois de um erro. Um envio adulterado pode trazer uma lista, que não cabe em um campo de texto.
        Request::macro('oldText', function (string $field, mixed $default = null): string {
            $value = $this->old($field, $default);

            return (string) (is_array($value) ? $default : $value);
        });

        // Para onde voltar depois de editar: a lista do módulo, com a mesma busca, ou os passageiros da viagem de onde a pessoa veio.
        Request::macro('listUrl', function (string $module): string {
            $passengersOf = $this->query('passengers_of');

            return is_numeric($passengersOf['trip'] ?? null) ? route('trips.passengers', $passengersOf) : route("{$module}.index", $this->query());
        });

        // O token da API começa com o id dele. Um id que não cabe no banco daria erro 500, e não acesso recusado.
        Sanctum::getAccessTokenFromRequestUsing(function (Request $request): ?string {
            $token = $request->bearerToken();

            return preg_match('/^\d{1,18}\|/', (string) $token) ? $token : null;
        });

        // Vale para toda senha nova. As que já existem continuam funcionando.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());
    }
}
