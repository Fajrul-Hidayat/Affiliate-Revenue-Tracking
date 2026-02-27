<?php

use App\Http\Middleware\RequireRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // NOTE: statefulApi() is intentionally removed.
        // This SPA uses Bearer Token auth (not cookie-based Sanctum),
        // so CSRF verification is not needed and was causing 419 CSRF errors.

        // Allow CORS for SPA (Vite at localhost:5173)
        $middleware->append(\Illuminate\Http\Middleware\HandleCors::class);

        // Register role middleware alias
        $middleware->alias([
            'role' => RequireRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Return JSON for API authentication/authorization errors
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'success'    => false,
                    'error_code' => 'UNAUTHENTICATED',
                    'message'    => 'Authentication required.',
                ], 401);
            }
        });

        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, Request $request) {
            if ($request->is('api/*') || $request->is('postback')) {
                return response()->json([
                    'success'    => false,
                    'error_code' => 'VALIDATION_ERROR',
                    'message'    => 'The given data was invalid.',
                    'errors'     => $e->errors(),
                ], 422);
            }
        });
    })->create();
