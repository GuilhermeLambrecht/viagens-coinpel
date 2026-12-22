<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/trips');

// Telas ainda não criadas. O PR de cada módulo troca a sua linha pela rota definitiva.
Route::view('clients', 'coming-soon', ['title' => 'Clientes'])->name('clients.index');
Route::view('drivers', 'coming-soon', ['title' => 'Motoristas'])->name('drivers.index');
Route::view('statistics', 'coming-soon', ['title' => 'Estatísticas'])->name('statistics.index');
Route::view('vehicles', 'coming-soon', ['title' => 'Veículos'])->name('vehicles.index');
Route::view('trips', 'coming-soon', ['title' => 'Viagens'])->name('trips.index');
Route::view('contracts', 'coming-soon', ['title' => 'Contratos'])->name('contracts.index');
Route::view('packages', 'coming-soon', ['title' => 'Pacotes'])->name('packages.index');
Route::view('users', 'coming-soon', ['title' => 'Usuários'])->name('users.index');
