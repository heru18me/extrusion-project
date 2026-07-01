<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['prefix' => 'api/v1', 'middleware' => ['api', 'auth:sanctum']]
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Register middleware aliases per NAMING.md
        $middleware->alias([
            'role'         => \App\Http\Middleware\CheckRole::class,
            'device.token' => \App\Http\Middleware\CheckDeviceToken::class,
            'web.admin'    => \App\Http\Middleware\EnsureWebAdmin::class,
        ]);

        // Stateful domains for Sanctum (web session auth)
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // 429 Too Many Requests → clean JSON per UI_TEXT.md
        $exceptions->render(function (
            \Illuminate\Http\Exceptions\ThrottleRequestsException $e,
            \Illuminate\Http\Request $request
        ) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Too many attempts. Try again in 60 seconds.',
                ], 429);
            }
        });

        // 401 Unauthenticated → clean JSON per UI_TEXT.md
        $exceptions->render(function (
            \Illuminate\Auth\AuthenticationException $e,
            \Illuminate\Http\Request $request
        ) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Your session has expired. Please sign in again.',
                ], 401);
            }
        });
    })->create();
