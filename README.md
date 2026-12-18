# SIAKAD STIT Al Wafi

Sistem Informasi Akademik (SIAKAD) berbasis Laravel 12 + Inertia + React untuk
STIT Al Wafi. Mencakup modul akademik, KRS/KHS, LMS, PMB, OBE, MBKM, Tugas
Akhir, LPM, Raker, Integrator PDDikti, dan absensi.

## Kebutuhan

- PHP 8.3+
- Node.js 20+
- SQLite (lokal) atau MySQL/MariaDB (produksi)

## Setup Lokal

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
php artisan migrate
php artisan db:seed
php artisan storage:link
npm run dev
php artisan serve
```

## Konfigurasi Penting

| Variabel | Keterangan |
|---|---|
| `APP_TIMEZONE` | Zona waktu akademik, default `Asia/Jakarta`. Jangan pakai `UTC` untuk jadwal/absensi. |
| `APP_DEBUG` | **Wajib `false` di produksi.** |
| `JWT_SECRET` | Wajib untuk modul Integrator (`php artisan jwt:secret`). |
| `TRUSTED_PROXIES` | IP/CIDR reverse proxy (pisah koma) atau `*` bila di balik proxy internal. |
| `QUEUE_CONNECTION` | `database` di produksi; worker dijalankan lewat scheduler (lihat bawah). |
| `SIAKAD_CORS_ORIGINS` | Origin frontend Integrator yang diizinkan (pisah koma). |

## Deployment Produksi

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

**Cron wajib** (setiap menit):

```
* * * * * cd /path/ke/proyek && php artisan schedule:run >> /dev/null 2>&1
```

Scheduler menjalankan warm-up cache dashboard dan worker antrean
(`queue:work --stop-when-empty`). Tanpa cron ini, generate materi AI dan
sinkronisasi Integrator akan menggantung dalam status antrean.

Jangan menjalankan seeder akun demo di produksi (seeder tersebut otomatis
diblokir saat `APP_ENV=production`).

Jika upload file (LMS/PMB) gagal dengan **413 Content Too Large**, pastikan
`upload_max_filesize` dan `post_max_size` minimal `12M` (lihat `.user.ini`
atau php.ini cPanel) dan web server tidak membatasi body request
(mis. `client_max_body_size` di nginx).

## Testing

```bash
php artisan test
npm run build
```

## Lisensi

Aplikasi internal STIT Al Wafi.
