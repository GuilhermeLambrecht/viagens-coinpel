<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientSearchController extends Controller
{
    /** Cabe na gaveta sem rolar. Com mais gente, a pessoa digita mais um pouco. */
    private const MAX_RESULTS = 6;

    /**
     * Os clientes que aparecem enquanto se digita o nome ou o CPF na venda.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate(['search' => ['required', 'string', 'max:255']]);

        $clients = Client::query()->search($data['search'])->orderAlphabetically()->orderBy('id')->limit(self::MAX_RESULTS)->get();

        return response()->json([
            'clients' => $clients->map->toOption(),
            'isFull' => $clients->count() === self::MAX_RESULTS,
        ]);
    }
}
