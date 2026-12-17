<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('integrator-access', static function ($user): bool {
            return in_array($user->role ?? null, config('integrator.roles', ['admin']), true);
        });

        // Di balik reverse proxy/HTTPS, percayai proxy agar skema, host, dan
        // IP klien terdeteksi benar (rate limiter login, URL pagination, cookie).
        // Dilakukan di sini karena config() belum tersedia saat kernel di-resolve
        // di bootstrap/app.php (dulu menyebabkan fatal error di HTTP request).
        $trustedProxies = config('app.trusted_proxies');
        if (! empty($trustedProxies)) {
            \Illuminate\Http\Middleware\TrustProxies::at(
                $trustedProxies === '*' ? '*' : array_map('trim', explode(',', $trustedProxies)),
            );
        }

        Vite::prefetch(concurrency: 3);
    }
}
