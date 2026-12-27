# DapurFlow - Smart Catering, BOM & Production Intelligence

**TRASCOM 2027 Web/Mobile Apps** | Sub-tema Kehidupan Sehari-hari & Keuangan

> **Mode Demo - Data Simulasi.** Seluruh akun, pelanggan, pesanan, dan transaksi adalah data demonstrasi UMKM katering fiktif, bukan data usaha nyata.

## Fitur Unggulan

- BOM explosion lintas menu dan perhitungan HPP presisi dengan `bcmath`.
- State machine produksi atomik dengan `lockForUpdate()`, guard `stock_deducted_at`, dan refund stok dari riwayat gerak stok.
- Pembayaran DP/pelunasan, invoice dan label dapur print-friendly.
- QR tracking 40 karakter melalui SVG Base64 Data URI tanpa `{!! !!}`.
- Weighted Moving Average empat minggu untuk prakiraan kebutuhan bahan.
- Matrix profitabilitas menu: Bintang, Andalan Volume, Margin Tinggi, dan Evaluasi.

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

## Instalasi Lokal Windows

```powershell
git clone https://github.com/Mblakting/dapurflow.git dapurflow
cd dapurflow
composer install
```

Jika PHP XAMPP belum memiliki `curl` atau Composer melaporkan platform requirement `ext-curl`, aktifkan `extension=php_curl.dll` di `php.ini` atau gunakan fallback sementara:

```powershell
composer install --ignore-platform-req=ext-curl
```

```powershell
npm install
Copy-Item .env.example .env
php artisan key:generate
```

Aktifkan MySQL di XAMPP dan buat database `dapurflow_db`.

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

- PHP 8.2-8.4 direkomendasikan. PHP 8.5 dapat berjalan tetapi menghasilkan beberapa deprecation notice.
- Aktifkan `curl`, `pdo_mysql`, `mbstring`, `bcmath`, `gd`, dan `fileinfo` di `php.ini`.
- Jika XAMPP menolak root dengan error `1130`, perbaiki grant akun MySQL atau akses melalui phpMyAdmin. Jangan mengganti `.env` ke SQLite untuk mode produksi.

## Analitik dan Database

- Query evaluasi MySQL/MariaDB: `database/sql/analytics_queries.sql`
- Session Laravel disimpan pada tabel `sessions`.
- Sepuluh tabel domain memakai foreign key, DECIMAL, snapshot harga/HPP, dan guard stok atomik.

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
