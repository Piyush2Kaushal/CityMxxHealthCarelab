<?php

use App\Exceptions\Handler;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\JwtAuthenticate;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // CORS + security headers on every API response.
        $middleware->api(prepend: [
            \Illuminate\Http\Middleware\HandleCors::class,
            SecurityHeaders::class,
        ]);

        $middleware->alias([
            'jwt.auth' => JwtAuthenticate::class,
            'role'     => EnsureRole::class,
        ]);

        // Nothing here is session-based, so CSRF doesn't apply to /api/*.
        $middleware->validateCsrfTokens(except: ['api/*']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Delegate to our handler so every API error is one consistent shape.
        $exceptions->render(function (Throwable $e, $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return app(Handler::class)->render($request, $e);
            }
            return null;
        });
    })
    ->create();
