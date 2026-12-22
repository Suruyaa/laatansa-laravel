<?php

use App\Http\Middleware\CheckAccountValidity;
use App\Http\Middleware\CustomRoleRequired;
use App\Http\Middleware\OperatorProductRequired;
use App\Http\Middleware\RoleRequired;
use App\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(
            append: [
                CheckAccountValidity::class,
            ],
            replace: [
                \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class => ValidateCsrfToken::class,
            ],
        );
        $middleware->alias([
            'auth.custom' => \App\Http\Middleware\Authenticated::class,
            'role' => RoleRequired::class,
            'role.custom' => CustomRoleRequired::class,
            'operator.product' => OperatorProductRequired::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $renderError = function (Request $request, string $title, string $message, int $status) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], $status);
            }

            return response()->view('base', [
                'error_title' => $title,
                'error_message' => $message,
            ], $status);
        };

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) use ($renderError) {
            $status = $e->getStatusCode();
            if ($status === 403) {
                return $renderError($request, 'Akses Ditolak (403)', 'Anda tidak memiliki wewenang untuk membuka halaman ini.', 403);
            }
            if ($status === 404) {
                return $renderError($request, 'Halaman Tidak Ditemukan (404)', 'Halaman yang Anda tuju tidak ditemukan.', 404);
            }
            if ($status === 500) {
                return $renderError($request, 'Kesalahan Server (500)', 'Terjadi kesalahan pada sistem. Silakan coba kembali nanti.', 500);
            }

            return null;
        });

        $exceptions->render(function (Throwable $e, Request $request) use ($renderError) {
            if ($e instanceof HttpExceptionInterface) {
                return null;
            }

            return $renderError($request, 'Kesalahan Server (500)', 'Terjadi kesalahan pada sistem. Silakan coba kembali nanti.', 500);
        });
    })->create();
