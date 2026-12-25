<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class SaveOneAtATime
{
    /** Qualquer número serve, desde que nenhuma outra trava do sistema use o mesmo. */
    private const LOCK = 1;

    /**
     * Quando duas pessoas salvam ao mesmo tempo, a segunda espera a primeira terminar. Assim ela é conferida com os dados já atualizados,
     * e não vende o mesmo lugar nem usa o mesmo veículo. A trava é do banco e se abre sozinha no fim, mesmo se der erro.
     *
     * Se o servidor falhar no meio, nada fica salvo pela metade.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            return $next($request);
        }

        DB::beginTransaction();

        try {
            DB::select('select pg_advisory_xact_lock(?)', [self::LOCK]);

            // Durante a espera, quem está salvando pode ter sido bloqueado ou recebido outra senha.
            $request->user()->refresh();

            $response = $next($request);
        } catch (Throwable $exception) {
            DB::rollBack();

            throw $exception;
        }

        // Uma falha nas etapas seguintes não chega aqui como exceção, porque o Laravel já a transformou em página de erro.
        $response->isServerError() ? DB::rollBack() : DB::commit();

        return $response;
    }
}
