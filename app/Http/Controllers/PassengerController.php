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
}
