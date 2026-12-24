<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SaveOneAtATime
{
    /** Qualquer número serve, desde que nenhuma outra trava do sistema use o mesmo. */
    private const LOCK = 1;

    /**
     * Quando duas pessoas salvam ao mesmo tempo, a segunda espera a primeira terminar. Assim ela é conferida com os dados já atualizados,
     * e não vende o mesmo lugar nem usa o mesmo veículo. A trava é do banco e se abre sozinha no fim, mesmo se der erro.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            return $next($request);
        }

        return DB::transaction(function () use ($request, $next) {
            DB::select('select pg_advisory_xact_lock(?)', [self::LOCK]);

            // Quem está salvando pode ter sido bloqueado durante a espera.
            $request->user()->refresh();

            return $next($request);
        });
    }
}
