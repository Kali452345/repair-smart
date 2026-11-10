<?php

use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\EnsureUserIsEnabled;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(
            append: [EnsureUserIsEnabled::class],
            prepend: [AssignRequestId::class],
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->context(function (Throwable $exception, array $context): array {
            $request = app()->bound('request') ? request() : null;
            $requestId = $request?->attributes->get('request_id');

            return is_string($requestId) ? ['request_id' => $requestId] : [];
        });

        $exceptions->respond(function ($response) {
            $request = app()->bound('request') ? request() : null;
            $requestId = $request?->attributes->get('request_id');

            if (is_string($requestId) && $response instanceof Response) {
                $response->headers->set('X-Request-ID', $requestId);
            }

            return $response;
        });
    })->create();
