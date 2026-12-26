---
name: dapurflow-anti-slop
description: Standar anti-AI-slop UI dan kode Laravel 11 untuk DapurFlow TRASCOM 2027
---

Acuan utama proyek: baca dan patuhi `PROJECT_SPEC.md`.

# DapurFlow Anti-AI-Slop Standard (UI + Code)

## A. Anti-UI-Slop (Target Rubrik User Interface: 15 Poin)
1. **Dilarang tampilan dashboard AI generik:**
   - Dilarang gradient ungu/indigo/pink, efek neon glow, glassmorphism berlebihan, atau warna kartu KPI pelangi.
   - Dilarang memakai emoji sebagai ikon navigasi, judul, atau status. Gunakan SVG outline minimalis (`stroke-width="1.5"`–`1.75`, ukuran konsisten `w-4 h-4` atau `w-5 h-5`).
   - Dilarang menumpuk kartu di dalam kartu dengan shadow tebal (`shadow-lg` bertingkat). Gunakan permukaan `#FFFFFF` di atas kanvas `#F8FAFC` dengan border tipis `border border-slate-200` (tanpa shadow berat).
   - Dilarang kalimat basa-basi AI ("Selamat datang kembali di dashboard luar biasa Anda!", "Kelola semuanya dengan mudah dalam satu tempat!", "Lorem ipsum"). Tulis mikro-teks ringkas, faktual, dan operasional seperti aplikasi SaaS dapur profesional.
2. **Disiplin Palet Identitas DapurFlow:**
   - Struktur & Sidebar: Deep Slate `#1E293B` (teks utama `text-slate-900`, teks sekunder `text-slate-500`).
   - Aksen Utama (Culinary Saffron/Amber): `#D97706` (hover `#B45309`) — **batasi maksimal ~10% area layar** (hanya tombol aksi utama, indikator menu aktif, highlight penting) agar tetap tajam dan berkelas.
   - Warna semantik konsisten: Hijau `#059669` (aman/surplus/lunas), Sky `#0284C7` (diproses/prepping), Amber `#D97706` (menunggu/menipis/DP), Merah `#DC2626` (defisit/overload/dibatalkan).
3. **Tipografi, Angka & Kerapihan Tabel:**
   - Setiap nominal Rupiah, kuantitas bahan, porsi, persentase, dan angka KPI WAJIB memakai `tabular-nums` dan format Bahasa Indonesia (`Rp 1.500.000`, `12,5 kg` — dilarang `1500000.00`).
   - Hirarki jelas: label kecil (`text-xs font-medium text-slate-500`), nilai KPI tegas (`text-2xl font-semibold tracking-tight text-slate-900`), header halaman tidak terlalu raksasa.
   - Gunakan `font-mono` hanya untuk kode (`DF-202612-0001`, kode bahan, token).
   - Setiap tabel wajib punya: wrapper `overflow-x-auto`, alignment benar (teks rata kiri, angka rata kanan, status badge rata tengah/kiri rapi), whitespace lega (`px-4 py-3`), dan *empty state* yang informatif beserta tombol aksi.
4. **Responsif, Print & Kelengkapan State:**
   - Dashboard utama tajam di desktop (>= 1280px) tetap rapi di mobile; halaman publik `/track/{token}` WAJIB mobile-first (375px) seperti aplikasi tracking modern.
   - Halaman cetak (Invoice, Label Dapur, Daftar Belanja) wajib menyembunyikan sidebar/tombol dengan `print:hidden` dan kontras hitam-putih tajam.
   - Setiap tombol/form menampilkan state yang nyata: validasi error ramah di bawah input, feedback sukses/gagal, konfirmasi modal untuk aksi destruktif/stok, dan tanpa tombol mati.

## B. Anti-Code-Slop (Target Logika 15, Kerapihan 10, Keamanan 10, Pengetahuan Dasar 10)
1. **Controller tipis, 3 Service terfokus:** Taruh logika bisnis hanya di `BomCalculatorService`, `OrderService`, dan `AnalyticsService`. Jangan menulis query/kalkulasi bisnis di Blade.
2. **Keamanan & Presisi Tanpa Kompromi:**
   - Dilarang `{!! !!}` (QR Code gunakan Base64 SVG Data URI di tag `<img>`).
   - Dilarang `$guarded = []`, dilarang interpolasi variabel ke raw SQL (wajib parameter binding `?`), dilarang `float` untuk uang/stok/resep (wajib `bcmath`).
   - Dilarang mengirim raw Eloquent model ke view publik `/track/{token}` (kirim DTO array terfilter).
3. **Komentar Bernilai, Bukan Basa-Basi:**
   - Dilarang komentar yang mengulang kode (`// Ambil data order`, `// Return view`).
   - Tulis komentar Bahasa Indonesia singkat yang menjelaskan **"KENAPA"** (misal: alasan `orderBy('id')->lockForUpdate()` mencegah deadlock, atau alasan refund stok membaca `stock_movements.out_order`).
4. **Zero Bloat:** Dilarang menambah file helper spekulatif, import tidak terpakai, `dd()`/`var_dump()`/`console.log()`, atau `catch (\Throwable)` kosong yang menelan error.

## C. Audit Cepat Wajib Sebelum Selesai Setiap View / Fitur UI
Periksa 5 poin ini (adaptasi ringkas audit anti-slop) dan perbaiki jika belum lulus:
1. **Scan 3 Detik:** Apakah juri langsung tahu aksi utama halaman ini tanpa membaca paragraf?
2. **Restraint Warna:** Apakah Amber `#D97706` tidak membanjiri layar, dan status badge mudah dibedakan?
3. **Presisi Angka:** Apakah semua uang/qty rata kanan, `tabular-nums`, format Indonesia, nol float kotor?
4. **Keutuhan State:** Apakah tampilan kosong, error validasi, mobile 375px, dan (jika relevan) print layout sudah rapi?
5. **Copywriting Alami:** Apakah seluruh label, tombol, dan pesan error terasa ditulis engineer Indonesia untuk pemilik katering nyata (bukan terjemahan kaku AI)?
