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
    ->withMiddleware(function (Middleware $middleware) {
        // Sanctum SPA auth untuk API integrator (session cookie, withCredentials).
        $middleware->statefulApi();

        $middleware->validateCsrfTokens(except: [
            'dosen/lms/chapters/*/materials/generate',
            'upload/ckeditor',
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
            \Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets::class,
        ]);

        // Di balik reverse proxy/HTTPS, percayai proxy agar skema, host, dan
        // IP klien terdeteksi benar (rate limiter login, URL pagination, cookie).
        $trustedProxies = config('app.trusted_proxies');
        if (! empty($trustedProxies)) {
            $middleware->trustProxies(
                at: $trustedProxies === '*' ? '*' : array_map('trim', explode(',', $trustedProxies)),
            );
        }

        // Register role middleware
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'komitmen' => \App\Http\Middleware\CheckSuratKomitmen::class,
            'not-mahasiswa' => \App\Http\Middleware\NotMahasiswa::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
