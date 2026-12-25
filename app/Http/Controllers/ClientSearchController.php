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
     * Os clientes que aparecem enquanto se digita o nome ou o CPF na venda. A busca só olha o que a lista mostra:
     * achada pelo e-mail, a pessoa errada seria a primeira, e o Enter a escolheria.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $search = $request->validate(['search' => ['required', 'string', 'max:255']])['search'];

        // Só com números, é um CPF, que pode vir com a pontuação pela metade.
        $digits = preg_replace('/[\s.-]/', '', $search);
        [$column, $text] = ctype_digit($digits) ? ['cpf', $digits] : ['name', $search];

        $clients = Client::query()
            ->search($text, [$column])
            ->startingWithFirst($column, $text)
            ->orderAlphabetically()
            ->orderBy('id')
            ->limit(self::MAX_RESULTS + 1)
            ->get();

        return response()->json([
            'clients' => $clients->take(self::MAX_RESULTS)->map->toOption(),
            'hasMore' => $clients->count() > self::MAX_RESULTS,
        ]);
    }
}
