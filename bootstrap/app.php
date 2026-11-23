<?php

use App\Counter\CursorResetRequiredException;
use App\Counter\OperationIdReusedException;
use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\CounterResponseHeaders;
use App\Http\Middleware\EnsureUserIsEnabled;
use App\Http\Middleware\ForceCounterJson;
use App\Http\Middleware\VerifyCounterOrigin;
use App\Repairs\RepairVersionConflictException;
use App\Support\CounterApiError;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware(AssignRequestId::class)
                ->group(base_path('routes/counter-public.php'));

            Route::middleware('counter')
                ->prefix('api/counter/v1')
                ->name('counter.')
                ->group(base_path('routes/counter.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trimStrings(except: ['unlock_value']);
        $middleware->trustHosts(at: fn (): array => [
            '^'.preg_quote((string) parse_url(config('app.url'), PHP_URL_HOST), '/').'$',
        ], subdomains: false);

        $middleware->web(
            append: [EnsureUserIsEnabled::class],
            prepend: [AssignRequestId::class],
        );

        $middleware->group('counter', [
            AssignRequestId::class,
            CounterResponseHeaders::class,
            ForceCounterJson::class,
            VerifyCounterOrigin::class,
            'web',
            'auth',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/counter/*')) {
                return null;
            }

            $details = $exception instanceof RepairVersionConflictException
                ? [
                    'current_version' => $exception->currentVersion,
                    'current_status' => $exception->currentStatus,
                ]
                : [];

            [$status, $code, $message, $fields] = match (true) {
                $exception instanceof AuthenticationException => [
                    401,
                    'UNAUTHENTICATED',
                    'Sign in is required.',
                    [],
                ],
                $exception instanceof TokenMismatchException => [
                    419,
                    'CSRF_EXPIRED',
                    'The session token expired. Refresh and try again.',
                    [],
                ],
                $exception instanceof AuthorizationException,
                $exception instanceof AccessDeniedHttpException => [
                    403,
                    'FORBIDDEN',
                    'You do not have access to this action.',
                    [],
                ],
                $exception instanceof ValidationException => [
                    422,
                    'VALIDATION_FAILED',
                    'The request contains invalid input.',
                    $exception->errors(),
                ],
                $exception instanceof OperationIdReusedException => [
                    409,
                    'OP_ID_REUSED',
                    'The operation ID was already used by a different command.',
                    [],
                ],
                $exception instanceof RepairVersionConflictException => [
                    409,
                    'VERSION_CONFLICT',
                    'The repair changed since it was loaded.',
                    [],
                ],
                $exception instanceof CursorResetRequiredException => [
                    409,
                    'RESET_REQUIRED',
                    'The change cursor is too old or invalid for this branch.',
                    [],
                ],
                $exception instanceof ThrottleRequestsException => [
                    429,
                    'RATE_LIMITED',
                    'Too many requests. Wait before retrying.',
                    [],
                ],
                $exception instanceof HttpExceptionInterface && $exception->getStatusCode() === 419 => [
                    419,
                    'CSRF_EXPIRED',
                    'The session token expired. Refresh and try again.',
                    [],
                ],
                $exception instanceof ModelNotFoundException,
                $exception instanceof NotFoundHttpException => [
                    404,
                    'NOT_FOUND',
                    'Not found.',
                    [],
                ],
                $exception instanceof HttpExceptionInterface => [
                    $exception->getStatusCode(),
                    'HTTP_ERROR',
                    $exception->getMessage() !== '' ? $exception->getMessage() : 'The request failed.',
                    [],
                ],
                default => [
                    500,
                    'SERVER_ERROR',
                    'The request could not be completed.',
                    [],
                ],
            };

            $headers = $exception instanceof HttpExceptionInterface
                ? $exception->getHeaders()
                : [];

            return CounterApiError::response($request, $status, $code, $message, $fields, $details, $headers);
        });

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

            if ($request?->is('api/counter/*') && $response instanceof Response) {
                $response->headers->set('Cache-Control', 'private, no-store');
                $response->headers->set('Pragma', 'no-cache');
                $response->headers->set('X-Content-Type-Options', 'nosniff');
            }

            return $response;
        });
    })->create();
