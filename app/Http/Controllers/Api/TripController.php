<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TripResource;
use App\Models\Trip;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TripController extends Controller
{
    /**
     * Lista todas as viagens, sem paginação, da mais nova para a mais antiga.
     */
    public function index(): AnonymousResourceCollection
    {
        // Do motorista, só o nome é lido do banco. Os outros dados são pessoais.
        return TripResource::collection(Trip::query()->with(['vehicle', 'driver:id,name'])->latestFirst()->get());
    }
}
