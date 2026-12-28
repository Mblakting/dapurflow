# DapurFlow

DapurFlow adalah platform operasional katering untuk mengelola pesanan, kalkulasi BOM, stok bahan, produksi, pembayaran, pelacakan pelanggan, dan analitik margin dalam satu alur kerja.

> Data seeder dan akun contoh bersifat simulasi untuk evaluasi lokal. Data pelanggan, pesanan, dan transaksi tidak berasal dari usaha nyata.

## Fitur Utama

- Kalkulasi kebutuhan bahan lintas resep dan deteksi defisit stok secara real-time.
- State machine produksi dengan penguncian database atomik, penandaan stok terpotong, dan pengembalian stok terkontrol.
- Pembayaran DP/pelunasan, invoice, dan label dapur siap cetak.
- QR tracking token publik dengan masking privasi nomor telepon.
- Analitik margin, kapasitas harian, profitabilitas menu, dan Weighted Moving Average untuk kebutuhan tujuh hari.

## Arsitektur Teknis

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
| Presisi | DECIMAL + BCMath |

Controller menjaga tanggung jawab HTTP tetap tipis. Logika BOM berada di `BomCalculatorService`, lifecycle pesanan dan stok di `OrderService`, serta KPI/forecast di `AnalyticsService`. Mutasi transaksi menggunakan pembatasan stok dan `lockForUpdate()` untuk mencegah pengurangan ganda.

## Persyaratan

- PHP 8.2 atau lebih baru
- Composer
- Node.js dan npm
- MySQL 8 atau MariaDB 10.4+
- Ekstensi PHP: `curl`, `pdo_mysql`, `mbstring`, `bcmath`, `gd`, dan `fileinfo`

## Instalasi Lokal

```powershell
git clone https://github.com/Mblakting/dapurflow.git dapurflow
cd dapurflow
composer install
npm ci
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
# Destruktif: perintah ini menghapus semua tabel pada database yang dikonfigurasi. Gunakan database lokal baru/khusus.
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Buka `http://127.0.0.1:8000`.

Gunakan `npm ci` agar dependensi frontend mengikuti `package-lock.json`. Pada PHP 8.5, dependensi saat ini dapat menampilkan deprecation notice; notice tersebut tidak dengan sendirinya berarti instalasi atau test gagal.

## Akun Contoh

| Peran | Email | Password |
|---|---|---|
| Admin | `admin@dapurflow.local` | `AdminDemo123!` |
| Operator | `operator@dapurflow.local` | `OperatorDemo123!` |

Ubah kredensial ini sebelum deploy ke lingkungan bersama. Jangan menggunakan akun contoh pada layanan publik yang memuat data nyata.

Tombol isi otomatis akun contoh hanya ditampilkan saat `APP_ENV=local` dan `DAPURFLOW_DEMO_MODE=true`. Pada konfigurasi aplikasi, nilai default flag tersebut adalah `false`; pertahankan `DAPURFLOW_DEMO_MODE=false` di production.

## Analitik dan Database

- Query evaluasi MySQL/MariaDB: `database/sql/analytics_queries.sql`
- Session Laravel disimpan pada tabel `sessions`.
- Sepuluh tabel domain memakai foreign key, DECIMAL, snapshot harga/HPP, dan guard stok atomik.

## Verifikasi

```powershell
vendor\bin\pint --test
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
