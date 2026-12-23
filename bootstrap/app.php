<?php

use Illuminate\Auth\AuthenticationException;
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
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Na API, todo erro é JSON, mesmo quando ela é aberta no navegador.
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        $exceptions->render(fn (AuthenticationException $exception, Request $request) => $request->is('api/*')
            ? response()->json(['message' => __('auth.token')], 401)
            : null);

        // Só a mensagem. Com APP_DEBUG ligado, o Laravel juntaria centenas de linhas de detalhes internos.
        $exceptions->render(fn (HttpExceptionInterface $exception, Request $request) => $request->is('api/*')
            ? response()->json(['message' => $exception->getMessage()], $exception->getStatusCode(), $exception->getHeaders())
            : null);
    })->create();
