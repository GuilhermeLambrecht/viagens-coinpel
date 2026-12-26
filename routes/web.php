<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Auth\FirstAccessController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CancellationFeeController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ClientSearchController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\ContractStatementController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\DriverPhotoController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PassengerController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentReceiptController;
use App\Http\Controllers\RefundController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\TripCostController;
use App\Http\Controllers\UserBlockController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\ZipCodeController;
use App\Http\Middleware\EnsurePasswordIsChanged;
use App\Http\Middleware\EnsureUserIsNotBlocked;
use App\Http\Middleware\RefuseOutdatedForm;
use App\Http\Middleware\RestoreExpiredForm;
use App\Http\Middleware\SaveOneAtATime;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');
});

// O auth.session encerra as sessões abertas de um usuário quando a senha dele é trocada.
// Com o no_store, o navegador não guarda as páginas. Sem ele, o botão "voltar" mostraria a última lista depois de sair.
Route::middleware(['auth', 'auth.session', 'cache.headers:no_store', SaveOneAtATime::class, EnsureUserIsNotBlocked::class])->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('first-access', [FirstAccessController::class, 'edit'])->name('first-access.edit');
    Route::put('first-access', [FirstAccessController::class, 'update'])->name('first-access.update');

    Route::middleware([EnsurePasswordIsChanged::class, RestoreExpiredForm::class, RefuseOutdatedForm::class])->group(function () {
        Route::redirect('/', '/trips');

        Route::resource('users', UserController::class)->except('show');
        Route::post('users/{user}/block', [UserBlockController::class, 'store'])->name('users.block');
        Route::delete('users/{user}/block', [UserBlockController::class, 'destroy'])->name('users.unblock');

        Route::resource('vehicles', VehicleController::class)->except('show');

        Route::resource('drivers', DriverController::class);
        Route::get('drivers/{driver}/photo', [DriverPhotoController::class, 'show'])->withoutMiddleware('cache.headers:no_store')->name('drivers.photo.show');
        Route::put('drivers/{driver}/photo', [DriverPhotoController::class, 'update'])->name('drivers.photo.update');

        Route::get('zip-codes/{zipCode}', ZipCodeController::class)->where('zipCode', '[0-9]{8}')->name('zip-codes.show');

        Route::resource('trips', TripController::class)->except('show');
        Route::get('trips/{trip}/duplicate', [TripController::class, 'duplicate'])->name('trips.duplicate');
        Route::get('trips/{trip}/return', [TripController::class, 'createReturn'])->name('trips.return');
        Route::get('trips/{trip}/passengers', [PassengerController::class, 'index'])->name('trips.passengers');
        Route::get('trips/{trip}/boarding-list', [PassengerController::class, 'print'])->name('trips.boarding-list');
        Route::resource('trips.costs', TripCostController::class)->shallow()->except('show')->names('trips.costs');

        Route::resource('packages', PackageController::class)->except('show');

        Route::get('clients/search', ClientSearchController::class)->name('clients.search');
        Route::resource('clients', ClientController::class)->except('show');

        Route::resource('contracts', ContractController::class)->except('show');
        Route::get('contracts/{contract}/statement', ContractStatementController::class)->name('contracts.statement');
        Route::get('trips/{trip}/contracts/create', [ContractController::class, 'create'])->name('contracts.create-for-trip');
        Route::get('clients/{client}/contracts/create', [ContractController::class, 'create'])->name('contracts.create-for-client');

        // Um pagamento nasce com a venda e some com o contrato. Aqui, só muda o vencimento ou o recebimento.
        Route::put('payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');
        Route::post('payments/{payment}/receipt', [PaymentReceiptController::class, 'store'])->name('payments.receive');
        Route::delete('payments/{payment}/receipt', [PaymentReceiptController::class, 'destroy'])->name('payments.undo-receipt');

        // Quem cancelou recebe de volta o que pagou, menos a multa.
        Route::put('contracts/{contract}/cancellation-fee', [CancellationFeeController::class, 'update'])->name('contracts.update-fee');
        Route::post('contracts/{contract}/refund', [RefundController::class, 'store'])->name('contracts.refund');
        Route::delete('contracts/{contract}/refund', [RefundController::class, 'destroy'])->name('contracts.undo-refund');

        Route::get('statistics', StatisticsController::class)->name('statistics.index');

        // O log só pode ser lido.
        Route::get('activities', ActivityController::class)->name('activities.index');
    });
});
