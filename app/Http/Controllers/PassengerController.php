<?php

namespace App\Http\Controllers;

use App\Models\Trip;
use Illuminate\View\View;

/**
 * Quem vai em uma viagem. Cada contrato que ocupa um lugar vale por um passageiro.
 */
class PassengerController extends Controller
{
    public function index(Trip $trip): View
    {
        return view('passengers.index', ['trip' => $trip, 'contracts' => $trip->passengerContracts()]);
    }

    /**
     * A lista de embarque, que vai no papel com o motorista ou o guia.
     */
    public function print(Trip $trip): View
    {
        return view('passengers.print', ['trip' => $trip, 'contracts' => $trip->passengerContracts()]);
    }
}
