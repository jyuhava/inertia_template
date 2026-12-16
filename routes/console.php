<?php

use App\Services\AdminDashboardStats;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Panaskan cache statistik dashboard admin tiap 10 menit agar pengunjung
// tidak pernah kena hitungan cold (compile ~44 query ke DB remote).
Schedule::call(fn () => AdminDashboardStats::refresh())->everyTenMinutes();

// Worker antrean untuk shared hosting: cron cukup menjalankan
// `php artisan schedule:run` tiap menit. Tanpa ini job AI dan sinkronisasi
// Integrator (QUEUE_CONNECTION=database) akan menggantung selamanya.
Schedule::command('queue:work --stop-when-empty --max-time=50')
    ->everyMinute()
    ->withoutOverlapping(5);
