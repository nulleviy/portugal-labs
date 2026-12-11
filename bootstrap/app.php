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
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        $exceptions->render(function (AuthenticationException $error, Request $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Передайте действующий Bearer-токен.'], 401);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $error, Request $request) {
            $message = match ($error->getStatusCode()) {
                403 => 'У вашей учётной записи нет прав на это действие.',
                404 => 'Запись или маршрут не найдены.',
                default => null,
            };
            if ($message && $request->is('api/*')) {
                return response()->json(['message' => $message], $error->getStatusCode());
            }
        });
    })->create();
