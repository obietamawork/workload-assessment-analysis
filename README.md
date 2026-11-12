# Workload Assessment Analysis (latihan)

Aplikasi web Laravel 13 untuk menghitung beban kerja (FTE) dan menilai potensi otomasi aktivitas karyawan PT ABC dengan bantuan AI.

> README ini versi awal (Tahap 0). Versi lengkap, termasuk pendekatan, rumus FTE, kriteria high/medium/low, model AI, dan panduan cepat untuk penguji, menyusul di Tahap 7.

## Kebutuhan

- Docker Desktop (dengan Docker Compose)

PHP, Composer, dan Node tidak perlu dipasang di komputer. Semuanya berjalan di dalam container.

## Menjalankan secara lokal

Jalankan perintah berikut secara berurutan dari folder utama project:

```
docker compose build
docker compose run --rm app composer install
docker compose run --rm app php -r "file_exists('.env') || copy('.env.example', '.env');"
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate --seed
docker compose run --rm node install
docker compose run --rm node run build
docker compose up -d app
```

Lalu buka http://localhost:8000.

## Akun demo

| Email | Password |
|---|---|
| `demo@ptabc.test` | `Demo#2026!` |

Akun demo hanya dibuat di lingkungan lokal (`APP_ENV=local`).

## Menjalankan tes

```
docker compose exec app php artisan test
```
