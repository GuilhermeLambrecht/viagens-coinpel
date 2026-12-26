<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response;

/**
 * Um formulário parado por mais de duas horas não pode mais ser enviado, porque a sessão terminou. Em vez de perder o que foi digitado,
 * keep() guarda os dados, e o handle() devolve todos eles na primeira página aberta depois do login.
 */
class RestoreExpiredForm
{
    private const KEY = 'expired_form';

    /**
     * Os dois primeiros são do próprio formulário, e as senhas nunca ficam guardadas.
     * Os últimos são das janelas de um pagamento e de um reembolso, que voltam fechadas e podem ser abertas para outro.
     */
    private const NOT_KEPT = ['_token', '_method', 'password', 'password_confirmation', 'current_password', 'payment_method', 'due_date', 'refund_method', 'refund_amount', 'fee'];

    public static function keep(Request $request): ?RedirectResponse
    {
        $page = $request->headers->get('referer', '');

        // Um envio que não veio de uma página do sistema fica na página de erro.
        if (! str_starts_with($page, url('/').'/')) {
            return null;
        }

        if ($request->routeIs('login.store')) {
            return redirect()->route('login')
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'A página ficou muito tempo parada. Entre de novo.']);
        }

        $request->session()->put(self::KEY, [
            'url' => self::normalize($page),
            'input' => Arr::except($request->post(), self::NOT_KEPT),
        ]);

        return $request->user()
            ? redirect()->to($page)
            : redirect()->guest(route('login'))->withErrors(['email' => 'Sua sessão terminou. Entre de novo para continuar de onde parou.']);
    }

    public function handle(Request $request, Closure $next): Response
    {
        $form = $request->session()->pull(self::KEY);

        // Se a primeira página for outra, os dados são descartados, para não aparecerem no formulário errado.
        if ($form && $form['url'] === self::normalize($request->fullUrl())) {
            $request->session()->now('_old_input', $form['input']);
            $request->session()->now('error', 'A página ficou muito tempo parada, e nada foi salvo. Confira os dados e tente de novo.');
        }

        return $next($request);
    }

    /**
     * O mesmo endereço pode chegar com os parâmetros em outra ordem.
     */
    private static function normalize(string $url): string
    {
        return Request::create($url)->fullUrl();
    }
}
