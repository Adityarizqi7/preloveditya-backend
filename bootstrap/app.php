<?php

use App\Services\ApiResponseService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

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
        $exceptions->render(function (ValidationException $e, $request) {
            return ApiResponseService::error(
                $e->errors(),
                null,
                422
            );
        });

        // 404 Not Found
        $exceptions->render(function (NotFoundHttpException $e, $request) {
            return ApiResponseService::error(
                'Endpoint tidak ditemukan',
                null,
                404
            );
        });

        // 403 Forbidden
        $exceptions->render(function (AccessDeniedHttpException $e, $request) {
            return ApiResponseService::error(
                'Akses Ditolak',
                null,
                403
            );
        });

        // 401 Unauthorized
        $exceptions->render(function (AuthenticationException $e, $request) {
            return ApiResponseService::error(
                'Unauthorized',
                null,
                401
            );
        });

        // General HTTP Exception (fallback 4xx)
        $exceptions->render(function (HttpException $e, $request) {
            return ApiResponseService::error(
                $e->getMessage() ?: 'HTTP Error',
                null,
                $e->getStatusCode()
            );
        });

        // 500 Server Error (last fallback)
        $exceptions->render(function (Throwable $e, $request) {
            return ApiResponseService::error(
                'Internal server error',
                config('app.debug') ? $e->getMessage() : null,
                500
            );
        });
    })->create();
