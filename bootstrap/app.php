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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'check.user.status' => \App\Http\Middleware\CheckUserStatus::class,
            'parent.token' => \App\Http\Middleware\ParentAppToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Handle validation exceptions
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => true,
                    'message' => 'Validation failed',
                    'errors' => $e->errors(),
                    'timestamp' => now()->timestamp * 1000,
                ], 422);
            }
        });

        // Handle database exceptions
        $exceptions->render(function (\Illuminate\Database\QueryException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => true,
                    'message' => 'Database error occurred',
                    'code' => 'DATABASE_ERROR',
                    'timestamp' => now()->timestamp * 1000,
                ], 500);
            }
        });

        // Handle PDO exceptions (lower-level database errors)
        $exceptions->render(function (\PDOException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => true,
                    'message' => 'Database connection error',
                    'code' => 'DATABASE_CONNECTION_ERROR',
                    'timestamp' => now()->timestamp * 1000,
                ], 500);
            }
        });

        // Handle model not found exceptions
        $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => true,
                    'message' => 'Resource not found',
                    'code' => 'RESOURCE_NOT_FOUND',
                    'timestamp' => now()->timestamp * 1000,
                ], 404);
            }
        });

        // Not logged in
        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => true,
                    'message' => 'Unauthorized',
                    'code' => 'UNAUTHORIZED',
                    'timestamp' => now()->timestamp * 1000,
                ], 401);
            }
        });

        // Keep the real status of HTTP errors (404, 419, 429...) instead of a generic 500
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, $request) {
            if ($request->is('api/*')) {
                $status = $e->getStatusCode();

                return response()->json([
                    'error' => true,
                    'message' => \Symfony\Component\HttpFoundation\Response::$statusTexts[$status] ?? 'Request failed',
                    'code' => 'HTTP_' . $status,
                    'timestamp' => now()->timestamp * 1000,
                ], $status, $e->getHeaders());
            }
        });

        // Handle general exceptions for API routes
        $exceptions->render(function (\Throwable $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'error' => true,
                    'message' => 'An unexpected error occurred',
                    'code' => 'INTERNAL_SERVER_ERROR',
                    'timestamp' => now()->timestamp * 1000,
                ], 500);
            }
        });
    })->create();
