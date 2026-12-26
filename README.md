<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

- **[Vehikl](https://vehikl.com/)**
- **[Tighten Co.](https://tighten.co)**
- **[WebReinvent](https://webreinvent.com/)**
- **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
- **[64 Robots](https://64robots.com)**
- **[Curotec](https://www.curotec.com/services/technologies/laravel/)**
- **[Cyber-Duck](https://cyber-duck.co.uk)**
- **[DevSquad](https://devsquad.com/hire-laravel-developers)**
- **[Jump24](https://jump24.co.uk)**
- **[Redberry](https://redberry.international/laravel/)**
- **[Active Logic](https://activelogic.com)**
- **[byte5](https://byte5.de)**
- **[OP.GG](https://op.gg)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
# DapurFlow - Smart Catering, BOM & Production Intelligence

TRASCOM 2027 Web/Mobile Apps | Sub-tema Kehidupan Sehari-hari & Keuangan

> **Mode Demo - Data Simulasi.** Seluruh akun, pelanggan, pesanan, dan transaksi dalam proyek ini adalah data demonstrasi UMKM katering fiktif, bukan data usaha nyata.

## Fitur Unggulan

- BOM explosion lintas menu dengan perhitungan HPP presisi `bcmath`.
- State machine produksi atomik dengan `lockForUpdate()`, idempotency stok, dan refund dari riwayat gerak stok.
- QR tracking 40 karakter, pembayaran DP/pelunasan, invoice dan label dapur print-friendly.
- Weighted Moving Average empat minggu untuk kebutuhan bahan.
- Matrix profitabilitas menu dengan kuadran Bintang, Andalan Volume, Margin Tinggi, dan Evaluasi.

## Arsitektur

```mermaid
flowchart LR
    U[Browser Blade + Alpine] --> R[Routes & Middleware RBAC]
    R --> C[Controller Tipis]
    C --> S1[BomCalculatorService]
    C --> S2[OrderService]
    C --> S3[AnalyticsService]
    S1 --> DB[(MySQL/MariaDB)]
    S2 --> DB
    S3 --> DB
```

## Tech Stack

| Lapisan | Teknologi |
|---|---|
| Backend | Laravel 11, PHP 8.2+ |
| Database | MySQL/MariaDB |
| Frontend | Blade, Tailwind CSS, Alpine.js, Chart.js |
| Build | Vite |
| QR | chillerlan/php-qrcode (SVG Data URI) |
| Presisi | bcmath |

## Akun Demo

| Role | Email | Password |
|---|---|---|
| Admin | `admin@dapurflow.local` | `AdminDemo123!` |
| Operator | `operator@dapurflow.local` | `OperatorDemo123!` |

## Instalasi Lokal Windows (PowerShell)

```powershell
git clone <URL_REPOSITORY> dapurflow
cd dapurflow
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
```

Aktifkan MySQL di XAMPP, buat database `dapurflow_db`, lalu sesuaikan `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dapurflow_db
DB_USERNAME=root
DB_PASSWORD=
SESSION_DRIVER=database
SESSION_LIFETIME=60
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
```

```powershell
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

### Troubleshooting

- PHP 8.2-8.4 direkomendasikan. PHP 8.5 dapat berjalan tetapi menghasilkan beberapa deprecation notice Laravel lama.
- Aktifkan `curl`, `pdo_mysql`, `mbstring`, `bcmath`, `gd`, dan `fileinfo` di `php.ini`.
- Jika XAMPP MySQL menolak root dengan error `1130`, periksa akun grant `mysql.user` atau akses via phpMyAdmin. Jangan ubah `.env` ke SQLite untuk produksi.

## Analitik dan Database

- Query evaluasi MySQL/MariaDB: `database/sql/analytics_queries.sql`
- Session Laravel: `sessions`
- 10 tabel domain memakai foreign key, DECIMAL, snapshot harga/HPP, dan guard `stock_deducted_at`.

## Verifikasi

```powershell
php artisan test
npm run build
php artisan optimize:clear
git status
```

## Struktur Penting

- `app/Services/BomCalculatorService.php`
- `app/Services/OrderService.php`
- `app/Services/AnalyticsService.php`
- `app/Http/Middleware/`
- `app/Http/Requests/`
- `tests/Feature/`
