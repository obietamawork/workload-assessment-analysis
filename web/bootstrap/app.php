<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global, bukan grup "web": middleware auth punya prioritas lebih tinggi dan bisa
        // mengembalikan redirect sebelum grup web selesai, sehingga header bisa terlewat.
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Error API selalu JSON dengan pesan umum, tanpa nama kelas, path, atau detail internal.
        $api = fn (Request $request) => $request->is('api/*');

        $exceptions->render(fn (NotFoundHttpException $e, Request $request) => $api($request)
            ? response()->json(['message' => 'Data tidak ditemukan.'], 404) : null);
        $exceptions->render(fn (MethodNotAllowedHttpException $e, Request $request) => $api($request)
            ? response()->json(['message' => 'Tindakan ini tidak tersedia. API hanya untuk membaca data.'], 405) : null);
        $exceptions->render(fn (AuthenticationException $e, Request $request) => $api($request)
            ? response()->json(['message' => 'Sesi berakhir atau token tidak valid. Silakan masuk lagi.'], 401) : null);
        $exceptions->render(fn (AuthorizationException|AccessDeniedHttpException $e, Request $request) => $api($request)
            ? response()->json(['message' => 'Token ini tidak memiliki izin untuk tindakan tersebut.'], 403) : null);
        $exceptions->render(fn (ThrottleRequestsException $e, Request $request) => $api($request)
            ? response()->json(['message' => 'Terlalu banyak permintaan. Tunggu sebentar, lalu coba lagi.'], 429, $e->getHeaders()) : null);
    })->create();
