<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response;

/**
 * Quem salva uma página aberta há tempo desfaria, sem saber, o que outra pessoa mudou depois. Por isso, o formulário de edição leva
 * a versão do cadastro que ele mostrou. Se ela não é mais a atual, nada é salvo, e a página volta com os dados de agora.
 */
class RefuseOutdatedForm
{
    public function handle(Request $request, Closure $next): Response
    {
        $record = Arr::first($request->route()->parameters(), fn (mixed $parameter) => $parameter instanceof Model);

        if (! $record || ! $request->has('version') || $request->input('version') === self::version($record)) {
            return $next($request);
        }

        return back()->with('error', 'Este cadastro mudou enquanto a página estava aberta, e nada foi salvo. Confira os dados atuais e, se ainda precisar, faça a sua mudança de novo.');
    }

    /**
     * Muda junto com qualquer dado do cadastro.
     */
    public static function version(Model $record): string
    {
        return md5(json_encode($record->attributesToArray()));
    }
}
