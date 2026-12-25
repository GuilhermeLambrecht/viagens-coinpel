<?php

use App\Http\Middleware\RemoveInvalidCharacters;
use App\Http\Middleware\RestoreExpiredForm;
use App\Http\Middleware\SaveOneAtATime;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Session\Middleware\AuthenticatesSessions;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(RemoveInvalidCharacters::class);

        // A espera vem antes de o Laravel conferir a senha da sessão e buscar o registro do endereço, para nenhum dos dois ficar desatualizado.
        $middleware->prependToPriorityList(before: AuthenticatesSessions::class, prepend: SaveOneAtATime::class);

        // Sair não muda nenhum cadastro, e uma página muito antiga também precisa conseguir. Outro site não consegue enviar o cookie da sessão.
        $middleware->validateCsrfTokens(except: ['logout']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Na API, todo erro é JSON, mesmo quando ela é aberta no navegador.
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        $exceptions->render(fn (AuthenticationException $exception, Request $request) => $request->is('api/*')
            ? response()->json(['message' => __('auth.token')], 401)
            : null);

        $exceptions->render(fn (HttpExceptionInterface $exception, Request $request) => $exception->getStatusCode() === 419
            ? RestoreExpiredForm::keep($request)
            : null);

        // Depois de um erro, o que volta para a tela é só o que a pessoa preencheu.
        $exceptions->dontFlash(['_token', '_method']);

        // Só a mensagem. Com APP_DEBUG ligado, o Laravel juntaria centenas de linhas de detalhes internos.
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $message = match ($exception->getStatusCode()) {
                404 => 'Este endereço não existe na API.',
                405 => 'Este endereço não aceita o método '.$request->method().'.',
                default => $exception->getMessage(),
            };

            return response()->json(['message' => $message], $exception->getStatusCode(), $exception->getHeaders());
        });
    })->create();
