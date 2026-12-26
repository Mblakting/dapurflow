

Siap — karena sekarang sudah Sabtu, 26 Desember 2026 siang (sisa ~4 hari ke deadline 30 Desember), kita tidak buang waktu lagi untuk bolak-balik tanya-jawab kecil.   Di bawah ini adalah Paket Eksekusi Lengkap DapurFlow — Smart Catering, BOM &amp; Production Intelligence yang dirancang khusus untuk langsung kamu serahkan ke AI coding agent (Roo Code / Kiro / Copilot / Claude Code), tetap terstruktur per fase dengan Gate Verifikasi, sekaligus disetel tepat ke 9 aspek penilaian (100 poin) di Guide Book TRASCOM 2027.   Satu aturan wajib biar kamu tidak jatuh di Q&amp;A: Juri memberi bobot 10 poin untuk Pengetahuan Dasar Code, 15 poin Logika Code, 10 poin Keamanan, dan 10 poin Penggunaan Database/Query. Biarkan AI agent menulis kodenya, tetapi setiap akhir fase baca 3–5 poin ringkasan yang wajib dicetak agent dan jangan lanjut ke fase berikutnya sebelum gate verifikasi hijau.   Jadwal Eksekusi Cepat (26–30 Desember 2026)HariTarget Wajib SelesaiHari Ini — 26 Des (Siang–Malam)Simpan PROJECT_SPEC.md -&gt; jalankan Fase 1 (DB &amp; Seeder) &amp; Fase 2 (Auth, Session DB, RBAC, Layout)27 Des (Minggu)Jalankan Fase 3 (CRUD Bahan/Menu/Resep/Customer + Order Engine DB::transaction)28 Des (Senin)Jalankan Fase 4 (State Machine, QR Token Publik, Pembayaran, Audit Log) + mulai Fase 5 (Analitik SQL &amp; Forecast)29 Des (Selasa)Selesaikan Fase 5 (Test, Pint, README, push GitHub bersih) -&gt; buat Pitch Deck (wajib cantumkan link GitHub) &amp; rekam Video Demo   30 Des (Rabu — Pagi)Fresh-clone test di folder baru -&gt; pastikan .env aman -&gt; submit lebih awal &amp; simpan buktiLangkah 0: Buat File PROJECT_SPEC.md di Root Folder ProyekBuat folder proyek baru bernama dapurflow (terpisah 100% dari repo/folder proyek lomba lain agar aturan orisinalitas individu aman). Buat file PROJECT_SPEC.md lalu tempel seluruh isi di bawah ini. File ini jadi "hukum kontrak" yang wajib dibaca AI agent di setiap fase.   Markdown# DapurFlow — Master Specification (TRASCOM 2027 Web/Mobile Apps)

## Identitas Produk
- Nama: **DapurFlow — Smart Catering, BOM &amp; Production Intelligence**
- Sub-tema: Kehidupan Sehari-hari &amp; Keuangan (HPP/Margin UMKM katering)
- Bahasa UI &amp; komentar kode: **Bahasa Indonesia** (nama tabel, kolom, class, route, variabel: **Bahasa Inggris** standar Laravel).
- Label data: Cantumkan badge/footer jujur `"Mode Demo — Data Simulasi"` pada dashboard &amp; README.
- DILARANG menginstal: Laravel Breeze, Jetstream, Fortify, Livewire, Inertia, Filament, atau API berbayar.

## Stack &amp; Visual Identity (Bukan Template Generik)
- Backend: Laravel 11.x, PHP &gt;= 8.2, MySQL/MariaDB (`dapurflow_db`), Eloquent ORM + parameterized `DB::select` untuk analitik.
- Frontend: Blade + Tailwind CSS + Alpine.js + Chart.js (via Vite atau CDN lokal yang rapi — utamakan NPM/Vite agar konsisten, chart.js &amp; alpinejs via npm).
- QR Code: SVG output via Composer package kompatibel PHP/Laravel aktif yang TIDAK butuh `ext-imagick` (mis. `chillerlan/php-qrcode` atau `simplesoftwareio/simple-qrcode` format SVG dengan `bacon/bacon-qr-code`).
- Palet Warna UI:
  - Sidebar/Header: Deep Slate `#1E293B`
  - Primary Accent (Culinary Identity): Amber/Saffron `#D97706` (hover `#B45309`)
  - Canvas: `#F8FAFC`, Card: `#FFFFFF`, Border: `#E2E8F0`
  - Success/Surplus/Lunas: `#059669` | Warning/Pending: `#D97706` | Danger/Defisit/Batal: `#DC2626` | Info/Prepping: `#0284C7`
  - Angka uang/qty di tabel wajib `tabular-nums`.

## Arsitektur Bersih (MVC + 3 Service Classes SAJA)
1. `app/Services/BomCalculatorService.php` — menghitung HPP per porsi, kebutuhan bahan pesanan/batch, status surplus/defisit, dan daftar belanja.
2. `app/Services/OrderService.php` — create order + snapshot harga/HPP + atomic state transition + `lockForUpdate()` + idempotency `stock_deducted_at` + stock rollback on cancel + audit log.
3. `app/Services/AnalyticsService.php` — query SQL agregasi (JOIN, GROUP BY, HAVING, SUM CASE), Weighted Moving Average demand forecast 7 hari, capacity bottleneck alert, dan menu profitability matrix.
- Semua validasi input wajib di **FormRequest** (`app/Http/Requests/`).
- Semua akses berbasis role wajib di **Middleware** (`RoleMiddleware`).
- Controller tipis — logika bisnis ditaruh di Service.

## Skema Database Final (`dapurflow_db` — 10 Tabel + `sessions` Laravel)
1. `users`: `id`, `name`, `email` (unique), `password`, `role` (`admin`/`operator`), `timestamps`.
2. `customers`: `id`, `name`, `phone`, `address` (nullable), `customer_type` (`personal`/`corporate`/`event`), `timestamps`.
3. `ingredients`: `id`, `code` (unique), `name`, `unit` (`kg`/`gram`/`liter`/`ml`/`pcs`/`ekor`), `stock_qty` `DECIMAL(12,3)`, `min_stock` `DECIMAL(12,3)`, `unit_cost` `DECIMAL(14,2)`, `timestamps`.
4. `menu_items`: `id`, `code` (unique), `name`, `category` (`nasi_kotak`/`snack_box`/`prasmanan`/`tumpeng`/`minuman`), `selling_price` `DECIMAL(14,2)`, `min_order_qty` (int, default 10), `prep_lead_hours` (int, default 24), `is_active` (bool), `timestamps`.
5. `recipe_ingredients`: `id`, `menu_item_id` (FK cascadeOnDelete), `ingredient_id` (FK restrictOnDelete), `qty_per_portion` `DECIMAL(12,3)`, `UNIQUE(menu_item_id, ingredient_id)`. *(Aturan satuan: `qty_per_portion` selalu memakai `unit` yang sama persis dengan `ingredients.unit` agar bebas bug konversi).*
6. `orders`: `id`, `order_code` (unique, mis `DF-202612-0001`), `tracking_token` (unique, 40 char acak via `Str::random(40)`), `customer_id` (FK restrictOnDelete), `user_id` (FK restrictOnDelete), `event_date` (date, indexed), `event_time` (time, nullable), `delivery_address` (text, nullable), `status` (string, indexed: `pending`/`confirmed`/`prepping`/`quality_check`/`ready`/`delivered`/`cancelled`), `total_amount` `DECIMAL(14,2)`, `total_hpp` `DECIMAL(14,2)`, `stock_deducted_at` (timestamp, nullable — **guard anti double-deduct**), `notes` (text, nullable), `timestamps`.
7. `order_items`: `id`, `order_id` (FK cascadeOnDelete), `menu_item_id` (FK restrictOnDelete), `quantity` (int), `unit_price` `DECIMAL(14,2)` snapshot, `unit_hpp` `DECIMAL(14,2)` snapshot, `subtotal` `DECIMAL(14,2)`, `subtotal_hpp` `DECIMAL(14,2)`, `timestamps`.
8. `stock_movements`: `id`, `ingredient_id` (FK restrictOnDelete), `order_id` (nullable FK nullOnDelete), `user_id` (FK restrictOnDelete), `movement_type` (`in`/`out_order`/`adjustment`/`return_cancel`), `quantity` `DECIMAL(12,3)`, `balance_after` `DECIMAL(12,3)`, `note` (string), `timestamps`. Index `(ingredient_id, created_at)`.
9. `payments`: `id`, `order_id` (FK restrictOnDelete), `user_id` (FK restrictOnDelete), `amount` `DECIMAL(14,2)`, `method` (`cash`/`transfer`/`qris`), `paid_at` (timestamp), `reference_note` (string, nullable), `timestamps`.
10. `audit_logs`: `id`, `user_id` (nullable FK nullOnDelete), `action` (string), `entity_type` (string), `entity_id` (bigint, nullable), `meta` (json, nullable), `ip_address` (string, nullable), `created_at` (timestamp).

## Aturan State Machine &amp; Stok (INTI LOGIKA CODE)
Transisi valid:
- `pending` -&gt; `confirmed` | `cancelled`
- `confirmed` -&gt; `prepping` | `cancelled`
- `prepping` -&gt; `quality_check` | `cancelled`
- `quality_check` -&gt; `ready`
- `ready` -&gt; `delivered`
- `delivered` / `cancelled` -&gt; terminal (tidak bisa diubah)

Aturan Stok Atomik:
- `pending` &amp; `confirmed`: stok fisik BELUM dipotong, dihitung sebagai **alokasi virtual** di halaman defisit &amp; kalkulator BOM.
- Masuk `prepping`: dalam `DB::transaction()` + `lockForUpdate()`, cek `stock_deducted_at === null`. Hitung total bahan dari `order_items × recipe_ingredients`. Jika ADA bahan dengan `stock_qty &lt; kebutuhan`, **batalkan transaksi &amp; lempar exception berisi daftar lengkap bahan defisit**. Jika cukup, kurangi `ingredients.stock_qty`, catat `stock_movements` (`out_order` + `balance_after`), isi `stock_deducted_at = now()`.
- Masuk `cancelled`: jika `stock_deducted_at !== null`, dalam `DB::transaction()` + `lockForUpdate()`, kembalikan stok ke `ingredients.stock_qty`, catat `stock_movements` (`return_cancel`), dan reset `stock_deducted_at = null`.

## Standar Keamanan Wajib (Bobot 10 Poin)
- `SESSION_DRIVER=database`, `SESSION_LIFETIME=60`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`.
- Login manual dengan `Auth::attempt()`, `RateLimiter` (maks 5 gagal/menit per email+IP), `$request-&gt;session()-&gt;regenerate()` saat login, `invalidate()` + `regenerateToken()` saat logout.
- Security Headers middleware: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`.
- Strict `$fillable` di SEMUA Model (dilarang `$guarded = []`).
- Dilarang `{!! !!}` kecuali untuk SVG QR server-side yang sudah di-escape/dibangkitkan library terpercaya.
- Query SQL di `AnalyticsService` wajib memakai parameter binding (`?`), dilarang konkatenasi variabel ke SQL.
- Route `/track/{token}`: lookup `tracking_token` acak (40 char), **dilarang** memakai integer `id`. Jangan tampilkan HPP, margin, catatan internal, nama operator, atau nomor telepon penuh (masking: `0812****890`).
- Pastikan `.env` terdaftar di `.gitignore` dan tidak pernah ter-commit.

## Aturan Wajib AI Agent di Setiap Akhir Fase
1. HANYA kerjakan ruang lingkup fase yang diminta.
2. Jalankan perintah verifikasi fase (`migrate`, test, `git status`, dsb.) sebelum melapor.
3. Akhiri laporan dengan bagian **"Ringkasan untuk Rahmad (Bekal Q&amp;A Juri)"** maksimal 5 poin singkat (file inti, alur logika, keputusan keamanan/database).
4. Lakukan 1 git commit bersih per fase.
Playbook 5 Prompt Berurutan untuk AI AgentTempel SATU fase per perintah ke AI agent. Tunggu gate verifikasi hijau, baru lanjut ke fase berikutnya.Fase 1 — Setup Proyek, 10 Migrations, Models, &amp; Seeder Simulasi (Target: 26 Des Siang)PlaintextBaca file `PROJECT_SPEC.md` terlebih dahulu dan patuhi seluruh aturannya.
Kerjakan **FASE 1 SAJA**: Setup Laravel 11, konfigurasi, 10 migrations, Eloquent models, dan seeder realistis.

Tugas:
1. Jika folder proyek Laravel 11 belum ada, buat `laravel/laravel:^11.0` di folder ini. Cek &amp; laporkan versi PHP, Composer, Node, Laravel.
2. Install NPM deps (`alpinejs`, `chart.js`) + jalankan `npm run build` nanti di akhir setup, dan install 1 paket QR code SVG yang kompatibel dengan versi PHP/Laravel terpasang tanpa membutuhkan `ext-imagick`.
3. Buat database MySQL `dapurflow_db` dan atur `.env` (`APP_NAME="DapurFlow"`, `APP_TIMEZONE=Asia/Jakarta`, `DB_CONNECTION=mysql`, `DB_DATABASE=dapurflow_db`, `SESSION_DRIVER=database`, `SESSION_LIFETIME=60`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`). Perbarui `.env.example` agar sama bersihnya tanpa credential rahasia.
4. Buat `config/dapurflow.php` berisi:
   - `daily_capacity_portions` =&gt; 300
   - `order_transitions` =&gt; map state machine sesuai `PROJECT_SPEC.md`
   - `status_labels` &amp; `status_colors` (Bahasa Indonesia + class badge Tailwind)
   - `demo_mode` =&gt; env('DAPURFLOW_DEMO_MODE', true)
5. Buat 10 migrations sesuai urutan foreign key &amp; index di `PROJECT_SPEC.md` (users modifikasi tambah `role`, customers, ingredients, menu_items, recipe_ingredients, orders dengan `stock_deducted_at`, order_items, stock_movements, payments, audit_logs). Pastikan DECIMAL untuk uang/qty dan FK `restrictOnDelete`/`cascadeOnDelete` tepat.
6. Buat seluruh Eloquent Model lengkap `$fillable` ketat, `$casts`, relasi Eloquent lengkap, dan komentar PHPDoc Bahasa Indonesia singkat.
7. Buat DatabaseSeeder realistis (mode simulasi UMKM katering Jawa Tengah/Klaten, tanpa menyalin data usaha nyata):
   - 2 user: `admin@dapurflow.local` (Admin, pw: `AdminDemo123!`) dan `operator@dapurflow.local` (Operator, pw: `OperatorDemo123!`).
   - 12 bahan baku realistis (beras, ayam, telur, minyak goreng, cabai merah, bawang merah, kotak nasi, mika snack, dus tumpeng, kertas nasi, gula, teh). Sengaja buat **2 bahan mendekati/di bawah minimum stok** dan **1 skenario pesanan mendatang defisit stok** agar alert langsung terlihat saat demo!
   - 6 menu (`Nasi Kotak Ayam Bakar`, `Nasi Kotak Rendang`, `Snack Box Rapat`, `Prasmanan Syukuran`, `Tumpeng Mini`, `Es Teh Botol`) lengkap dengan resep realistis (3–6 bahan per menu) dan **satuan 100% cocok** dengan `ingredients.unit`.
   - 8 pelanggan fiktif campuran `personal`, `corporate`, `event`.
   - ~35 pesanan historis tersebar selama 30 hari ke belakang hingga 7 hari ke depan (dominan `delivered`, beberapa `pending`/`confirmed`/`prepping`/`ready`, 2 `cancelled`), lengkap `order_items` (snapshot harga &amp; HPP dihitung akurat dari resep), `payments` (campuran lunas, DP/partial, belum bayar), `stock_movements`, dan `audit_logs`. Pastikan data hari mendatang memuat 1 tanggal dengan total porsi &gt; 300 agar peringatan bottleneck kapasitas langsung muncul!
8. Jalankan `php artisan migrate:fresh --seed` dan verifikasi jumlah baris setiap tabel lewat tinker. Commit git: `feat(db): setup laravel 11, schema 10 tables, models, and realistic simulation seeder`.

Akhiri dengan "Ringkasan untuk Rahmad (Bekal Q&amp;A Juri)".
Fase 2 — Auth Manual, Session DB, Keamanan, RBAC, &amp; Master Layout UI (Target: 26 Des Sore)PlaintextBaca `PROJECT_SPEC.md`. Kerjakan **FASE 2 SAJA**: Autentikasi manual (tanpa Breeze), Security Headers, RBAC Middleware, dan Master Layout Dashboard profesional.

Tugas:
1. Buat `app/Http/Middleware/RoleMiddleware.php` (terima parameter role mis. `role:admin` atau `role:admin,operator`; abort 403 ramah jika tidak berhak) dan `app/Http/Middleware/SecurityHeadersMiddleware.php` (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`). Daftarkan keduanya di `bootstrap/app.php`.
2. Buat `app/Http/Controllers/AuthController.php` + `LoginRequest`:
   - `showLogin()`, `login()` dengan `RateLimiter` (5x/menit per email+IP), `Auth::attempt()`, `$request-&gt;session()-&gt;regenerate()`, tulis `audit_logs` (`auth.login`), redirect ke `/dashboard`.
   - `logout()` dengan `audit_logs` (`auth.logout`), `Auth::logout()`, `$request-&gt;session()-&gt;invalidate()`, `$request-&gt;session()-&gt;regenerateToken()`.
3. Buat halaman login bersih split-screen palet `#1E293B` + `#D97706` (brand `DapurFlow` + tagline + SVG icon dapur sederhana). Jika `config('dapurflow.demo_mode')` true dan `app()-&gt;isLocal()`, tampilkan kotak info akun demo (`admin` &amp; `operator`) dengan tombol isi-otomatis Alpine.js dan label `"Hanya untuk Mode Demo Lokal"`.
4. Buat Master Layout `resources/views/layouts/app.blade.php` menggunakan Vite (`@vite`) berisi:
   - Sidebar collapsible responsif `#1E293B` dengan navigasi aktif Amber `#D97706` (menu khusus admin otomatis disembunyikan untuk operator, dan tetap dijaga middleware di backend!): Dashboard, Pesanan, Kalkulator BOM &amp; Belanja, Menu &amp; Resep (Admin), Bahan Baku, Pelanggan, Analitik &amp; SQL (Admin), Audit Log (Admin).
   - Topbar menampilkan judul halaman, badge `"Mode Demo — Data Simulasi"`, nama &amp; role user, tombol Logout (POST + `@csrf`).
   - Komponen Blade reusable: `&lt;x-status-badge&gt;`, `&lt;x-flash-alert&gt;`, `&lt;x-kpi-card&gt;`.
5. Buat halaman `/dashboard` placeholder sementara yang menampilkan metrik hitungan nyata dari DB (jumlah pesanan aktif, bahan kritis, total porsi 7 hari ke depan) agar auth &amp; layout langsung teruji.
6. Buat route `/` redirect ke `/dashboard` jika login, atau ke `/login` jika guest. Buat custom halaman error `resources/views/errors/403.blade.php` dan `404.blade.php` yang serasi.
7. Jalankan `npm run build` dan verifikasi route lewat `php artisan route:list`. Uji login berhasil, login salah kena rate limit, operator tidak bisa akses route khusus admin (403). Commit git: `feat(auth): manual session auth, rate limiting, security headers, rbac, and dashboard shell`.

Akhiri dengan "Ringkasan untuk Rahmad (Bekal Q&amp;A Juri)".
Fase 3 — Master Data, Resep/BOM, &amp; Order Creation Engine (Target: 27 Des)PlaintextBaca `PROJECT_SPEC.md`. Kerjakan **FASE 3 SAJA**: CRUD Master Data + `BomCalculatorService` + `OrderService` (Order Creation + Live BOM Preview).

Tugas:
1. Buat `app/Services/BomCalculatorService.php`:
   - `calculateMenuHpp(MenuItem $menu): string` (akumulasi presisi `qty_per_portion * unit_cost` menggunakan `bcmath`/rounding 2 desimal yang aman, BUKAN float ceroboh).
   - `explodeItems(array $items): array` (menerima `[['menu_item_id' =&gt; int, 'quantity' =&gt; int], ...]`, mengembalikan agregasi kebutuhan tiap bahan baku: `ingredient_id`, `code`, `name`, `unit`, `required_qty`, `current_stock`, `virtual_allocated`, `available_after`, `deficit_qty`, `estimated_restock_cost`).
   - `calculateActiveDemandDeficits(): Collection` (agregasi seluruh pesanan berstatus `pending` &amp; `confirmed` yang belum memotong stok fisik, dibandingkan `ingredients.stock_qty` -&gt; menghasilkan Smart Shopping List).
2. Buat CRUD lengkap + FormRequest + pagination + search:
   - **Bahan Baku (`IngredientController`)**: semua authenticated user bisa lihat; **Admin** bisa tambah/edit/restock/adjustment (setiap tambah/adjust stok WAJIB dalam `DB::transaction()` dan otomatis menulis baris ke `stock_movements` + `audit_logs`). Operator hanya bisa lihat &amp; catat restock `in` jika perlu (atau batasi edit harga/hapus khusus Admin — pastikan konsisten &amp; terdokumentasi). Jangan izinkan hapus bahan yang sudah dipakai resep (tangani exception FK dengan pesan ramah Bahasa Indonesia).
   - **Menu &amp; Resep (`MenuItemController` — khusus Admin untuk CUD, Operator read-only)**: form resep dinamis memakai Alpine.js (tambah/hapus baris bahan, otomatis menampilkan `unit` bahan yang dipilih + live preview estimasi HPP &amp; margin % sebelum disave!). Validasi duplikat bahan &amp; min qty.
   - **Pelanggan (`CustomerController`)**: CRUD + riwayat total pesanan &amp; nilai belanja pelanggan di halaman detail.
3. Buat `app/Services/OrderService.php` (bagian pembuatan order + preview):
   - `createOrder(array $validated, User $actor): Order` dalam `DB::transaction()`: generate `order_code` unik (`DF-YYYYMM-XXXX`), `tracking_token = Str::random(40)`, hitung &amp; simpan snapshot `unit_price`, `unit_hpp`, `subtotal`, `subtotal_hpp`, `total_amount`, `total_hpp` pada `orders` &amp; `order_items` (abaikan total yang dikirim client!), simpan `audit_logs`.
4. Buat `OrderController` (`index`, `create`, `store`, `show`) + endpoint JSON internal terproteksi auth `POST /api/orders/preview-bom` (menerima item &amp; qty, mengembalikan estimasi harga, HPP, margin %, peringatan kapasitas harian, DAN tabel perbandingan stok bahan — **momen WOW saat demo input 150 Nasi Kotak!**).
5. Pastikan form `/orders/create` interaktif pakai Alpine.js: pilih pelanggan, tanggal acara, tambah banyak menu &amp; jumlah porsi, klik/auto-debounce panggil preview BOM -&gt; langsung muncul **total harga, estimasi profit (khusus Admin), dan tabel bahan mana yang AMAN/DEFISIT sebelum tombol Simpan ditekan**.
6. Gunakan eager loading (`with(...)`) di `index` dan `show` agar nol N+1 query. Tambahkan komentar Bahasa Indonesia di `BomCalculatorService` &amp; `OrderService`.
7. Jalankan `php artisan route:list`, uji manual buat menu+resep &amp; order 150 porsi via `php artisan tinker` atau Feature test singkat. Commit git: `feat(core): master crud, recipe bom builder, bom calculator, and order creation engine`.

Akhiri dengan "Ringkasan untuk Rahmad (Bekal Q&amp;A Juri)".
Fase 4 — State Machine Atomik, Pembayaran, QR Tracking Publik, &amp; Audit Log (Target: 28 Des)PlaintextBaca `PROJECT_SPEC.md`. Kerjakan **FASE 4 SAJA**: State Machine Produksi dengan `lockForUpdate()`, Idempotency Stok, Pembayaran, Halaman QR Tracking Publik bertoken acak, dan Audit Log Viewer.

Tugas:
1. Lengkapi `OrderService.php`:
   - `transitionStatus(Order $order, string $targetStatus, User $actor, ?string $note = null): Order`:
     - Validasi transisi wajib sesuai `config('dapurflow.order_transitions')`. Lempar domain exception (`InvalidOrderTransitionException`) jika melompat tahap.
     - Saat `$targetStatus === 'prepping'`: dalam `DB::transaction()` gunakan `Order::lockForUpdate()` dan `Ingredient::whereIn(...)-&gt;orderBy('id')-&gt;lockForUpdate()-&gt;get()` (urutan ID cegah deadlock!). Cek `$order-&gt;stock_deducted_at === null`. Jika ada bahan kurang, lempar `InsufficientStockException` berisi daftar nama bahan, butuh, tersedia, kurang. Jika cukup, potong stok, tulis `stock_movements` (`out_order` + `balance_after`), isi `stock_deducted_at = now()`.
     - Saat `$targetStatus === 'cancelled'` dan `$order-&gt;stock_deducted_at !== null`: kembalikan semua stok yang terpotong, catat `stock_movements` (`return_cancel`), reset `stock_deducted_at = null`.
     - Catat `audit_logs` setiap perubahan status.
   - `recordPayment(Order $order, array $validated, User $actor): Payment`:
     - Dalam `DB::transaction()` dengan `Order::lockForUpdate()`, hitung `paid_sum = $order-&gt;payments()-&gt;sum('amount')`, hitung `remaining = total_amount - paid_sum`. Tolak jika `amount &lt;= 0` atau `amount &gt; remaining`. Simpan payment + `audit_logs`.
2. Tambahkan tombol transisi status di `/orders/{order}` yang hanya menampilkan **target status yang valid** + modal konfirmasi untuk `prepping` (info stok akan dipotong!) dan `cancelled` (info pengembalian stok jika sudah prepping). Tampilkan pesan error detail (daftar bahan kurang) bila `InsufficientStockException` terjadi, lengkap tautan cepat ke `/bom-planner`!
3. Buat halaman **Pembayaran &amp; Riwayat** di detail pesanan (badge `Belum Lunas` / `DP Sebagian` / `Lunas`, progress bar pelunasan, form input pembayaran baru, cetak struk/invoice print-friendly).
4. Buat **QR Tracking Publik (`PublicTrackingController`)**:
   - Route publik TANPA login: `GET /track/{token}` (throttle middleware `throttle:30,1` agar tahan spam/brute-force!).
   - Query `Order::where('tracking_token', $token)-&gt;firstOrFail()` (tidak pernah expose integer `id`).
   - Tampilkan halaman mobile-first elegan (palet `#1E293B` + `#D97706`): stepper status produksi visual, `order_code`, nama depan pelanggan / nama disamarkan + telepon dimasking (`0812****890`), tanggal acara, daftar menu &amp; porsi, ringkasan status bayar (`Lunas`/`DP`/`Menunggu Pembayaran`). **DILARANG** menampilkan HPP, margin, catatan dapur internal, nama operator, atau data pelanggan lain.
   - Di halaman internal `/orders/{order}` tampilkan SVG QR Code menuju `route('tracking.public', $order-&gt;tracking_token)` + tombol salin tautan &amp; tombol cetak label dapur.
5. Buat halaman **Kalkulator BOM &amp; Daftar Belanja (`/bom-planner`)**: tampilkan seluruh bahan yang defisit untuk pesanan aktif (`pending`/`confirmed`), tombol `"Cetak Daftar Belanja"` (`window.print()` CSS `@media print`), dan simulasi cepat "What-If" (masukkan menu &amp; jumlah porsi -&gt; lihat kecukupan bahan tanpa menyimpan pesanan!).
6. Buat `AuditLogController` (khusus **Admin**): daftar log paginated dengan filter aksi/user.
7. Commit git: `feat(ops): atomic state machine with stock locking, payments, public qr tracking, and audit logs`.

Akhiri dengan "Ringkasan untuk Rahmad (Bekal Q&amp;A Juri)".
Fase 5 — Analytics SQL, Forecast AI-Lite, Dashboard Chart.js, Testing, &amp; README (Target: 28 Malam–29 Des)PlaintextBaca `PROJECT_SPEC.md`. Kerjakan **FASE 5 SAJA**: Modul Data Science/Analitik SQL (`AnalyticsService`), Dashboard lengkap, Export Query SQL, Feature Tests, dan `README.md` instalasi 5 menit.

Tugas:
1. Buat `app/Services/AnalyticsService.php` menggunakan **parameterized `DB::select`** (tanpa konkatenasi variabel!) untuk:
   - **KPI &amp; Tren Pendapatan + Profit Harian (14–30 hari)**: `JOIN`, `GROUP BY`, `SUM(CASE WHEN ...)`.
   - **Rekap Profitabilitas Menu (Matrix Margin vs Volume)**: klasifikasikan tiap menu otomatis (*Bintang*, *Andalan Volume*, *Margin Tinggi*, *Evaluasi*) berdasarkan median volume &amp; median margin % dari pesanan selesai/aktif.
   - **Deteksi Bottleneck Kapasitas Dapur 7 Hari ke Depan**: jumlah porsi per `event_date` dibandingkan `config('dapurflow.daily_capacity_portions')`, tandai status `Aman` / `Padat (&gt;80%)` / `Overload (&gt;100%)`.
   - **Weighted Moving Average (WMA) Demand Forecast 7 Hari**: hitung prediksi kebutuhan bahan baku mingguan dari riwayat konsumsi 4 minggu terakhir (bobot minggu terbaru lebih tinggi: 0.4, 0.3, 0.2, 0.1) dibandingkan stok aktual + pesanan terjadwal.
   - **Bahan Kritis &amp; Overstock**: query `HAVING` &amp; perbandingan `stock_qty &lt;= min_stock`.
   - Buat file dokumentasi **`database/sql/analytics_queries.sql`** berisi 5 query SQL analitik tersebut dengan komentar penjelasan agar juri mudah membacanya langsung.
2. Percantik **Dashboard (`/dashboard`)** &amp; halaman **Analitik &amp; Laporan (`/reports`, khusus Admin)**:
   - Dashboard: 4 KPI card (Omzet Bulan Ini, Estimasi Profit/Margin *Admin only*, Pesanan Aktif, Bahan Kritis), Grafik Chart.js 1 (Omzet vs HPP 14 hari), Grafik Chart.js 2 (Komposisi Status Pesanan doughnut), Panel **Peringatan Kapasitas Dapur** + **Alert Bahan Defisit**, Tabel 7 Pesanan Mendatang dengan quick link.
   - `/reports`: tampilkan Matrix Profitabilitas Menu (scatter/bar Chart.js + tabel), Tabel Forecast WMA Bahan 7 Hari (dengan label jujur *"Estimasi statistik Weighted Moving Average dari data simulasi — bukan prediksi absolut"*), filter rentang tanggal, dan tombol Cetak Laporan / Export CSV aman (cegah CSV formula injection dengan prefix `'` bila karakter awal `=`, `+`, `-`, `@`).
3. Tulis **Feature Tests PHPUnit** (`tests/Feature/DapurFlowCoreTest.php`) minimal 7 test yang menguji rubrik inti:
   - Login valid meregenerasi session; login salah dibatasi rate limit; operator ditolak (403) di route khusus Admin.
   - Pembuatan order menyimpan snapshot `unit_price`/`unit_hpp` akurat (mengabaikan manipulasi input total).
   - Transisi status valid berhasil; lompat tahap (`pending` -&gt; `ready`) ditolak.
   - Transisi ke `prepping` memotong stok akurat &amp; mengisi `stock_deducted_at`; jika stok kurang, transaksi rollback &amp; stok tidak berubah.
   - Pembatalan dari `prepping` mengembalikan stok akurat (`return_cancel`) dan reset `stock_deducted_at`.
   - Pembayaran menolak nominal melebihi sisa tagihan.
   - `/track/{token}` bisa diakses publik tanpa bocor field `total_hpp` atau nomor HP penuh; token salah 404.
4. Jalankan `php artisan test` dan pastikan **100% PASS**! Jalankan `./vendor/bin/pint` untuk merapikan indentasi &amp; standar PSR-12.
5. Audit keamanan &amp; kebersihan repo:
   - Pastikan tidak ada `{!!` berbahaya, tidak ada `$guarded = []`, tidak ada query SQL raw tanpa binding, dan `.env` tidak ikut ter-commit (`git ls-files | findstr .env` -&gt; hanya `.env.example`!).
   - Tulis `README.md` profesional untuk juri (*Easy Development 10 poin*): deskripsi singkat, badge tech stack, fitur unggulan, diagram alur (Mermaid), panduan instalasi lokal 5 menit (copy-paste), tabel akun demo, penjelasan arsitektur keamanan, lokasi `database/sql/analytics_queries.sql`, dan pernyataan jujur bahwa data seeder adalah data simulasi.
6. Jalankan `npm run build`, `php artisan optimize:clear`, dan buat commit final: `feat(analytics): sql analytics, wma demand forecast, chartjs dashboard, feature tests, and readme`.

Akhiri dengan output ringkasan hasil `php artisan test`, `git log --oneline`, dan "Bekal Q&amp;A Juri Final".
Checklist Verifikasi Sebelum Submit (29–30 Desember)Test Easy Development (10 poin): Clone repository GitHub ke folder baru, ikuti persis langkah di README.md dari nol (composer install → .env → migrate --seed → npm run build → serve). Pastikan tidak ada satu langkah pun yang terlewat.   Keamanan GitHub: Pastikan repo publik (agar juri bisa mengakses link di Pitch Deck), dan .env tidak pernah ter-commit.   Deliverable Wajib TRASCOM 2027:Software Sistem (source code di GitHub)Pitch Deck (WAJIB mencantumkan link repository GitHub)Video demo/presentasi   Hitung-hitungan hadiah &amp; jalur: Lolos penyisihan masuk 10 terbaik semifinal (presentasi video Pitch Deck &amp; demo), lalu 5 terbaik final pada 20–22 Januari 2027 (konsep masih boleh dipoles untuk final), dengan hadiah Juara 1 Rp5 juta, Juara 2 Rp3 juta, Juara 3 Rp2 juta, Finalis Rp1 juta tanpa potongan pajak.   Cara pakai sekarang:Buat folder dapurflow, tempel PROJECT_SPEC.md, lalu kirim Fase 1 ke AI agent kamu.Setelah Fase 1–5 selesai (atau kalau agent nemu error di fase mana pun), paste output/error-nya ke sini — saya langsung bedah solusinya.Begitu Fase 5 hijau, bilang "Lanjut Pitch Deck, Video, &amp; Q&amp;A" dan saya langsung buatkan outline slide Pitch Deck lengkap, naskah + storyboard momen WOW Video Demo, serta daftar 15 pertanyaan juri tersulit + jawaban presisi berdasarkan kode DapurFlow.

