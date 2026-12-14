# CalorieTrack — Calorie In & Out Statistics System

Aplikasi web pencatatan kalori harian (Tugas Besar PL). Dibangun dengan **PHP 8.1+ OOP**, **MySQL/MariaDB** lewat **MySQLi Object-Oriented** (ekstensi bawaan PHP), HTML, CSS, dan JavaScript murni. Tampilan responsif untuk desktop, tablet, dan handphone.

**Tanpa framework dan tanpa library**: tidak ada Bootstrap, Tailwind, jQuery, Chart.js, Laravel, Composer, maupun CDN. Seluruh CSS (`assets/css/app.css`), JavaScript termasuk grafik (`assets/js/app.js`), ikon SVG, dan test runner ditulis sendiri. Font memakai font bawaan sistem operasi. File `init.php` hanyalah file inisialisasi (autoloader + konfigurasi) buatan sendiri.

## Fitur

| Kode | Fitur |
| --- | --- |
| FR-01–FR-04 | Dashboard "Overview": 4 kartu ringkasan, grafik Daily Calorie Comparison (5D/7D/1M), statistik, Recent Records |
| FR-05–FR-09 | Tambah, lihat detail, edit, dan hapus catatan harian beserta item makanan & aktivitas |
| FR-10–FR-12 | Balance (In − Out) dan status SURPLUS / DEFICIT / BALANCED dihitung otomatis, termasuk saat mengetik (Real-time Balance) |
| FR-13–FR-14 | Cari tanggal/status/catatan, filter bulan, rentang 7/30/90 hari, tahun ini, atau rentang kustom; paginasi 10/25/50 |
| Tambahan | Multi-profil (tanpa login) dengan BMI & BMR, kelola kategori (aktif/nonaktif), export CSV |

## Instalasi di MAMP

1. Salin folder `calorie-tracker` ke folder web MAMP:
   - macOS: `/Applications/MAMP/htdocs/`
   - Windows: `C:\MAMP\htdocs\`
2. Buka MAMP → **Start Servers** (Apache & MySQL). Pastikan versi PHP **8.1 atau lebih baru** (Preferences → PHP).
3. Buka phpMyAdmin (`http://localhost:8888/phpMyAdmin/` di macOS, `http://localhost/phpMyAdmin/` di Windows):
   1. Buat database `calorie_management` (collation `utf8mb4_unicode_ci`).
   2. Tab **Import** → pilih `database/calorie_management.sql` → Go.
   3. (Opsional, untuk demo) Import `database/sample_data.sql`. Isinya 2 profil dan 21 catatan yang tanggalnya relatif terhadap hari import.
4. Sesuaikan `config/config.php` bagian `db`:

   | Lingkungan | host | port | user | pass |
   | --- | --- | --- | --- | --- |
   | MAMP macOS | localhost | 8889 | root | root |
   | MAMP Windows | localhost | 3306 | root | root |
   | XAMPP | localhost | 3306 | root | *(kosong)* |

5. Buka `http://localhost:8888/calorie-tracker/` (macOS) atau `http://localhost/calorie-tracker/` (Windows).
   Tanpa data contoh, aplikasi langsung meminta Anda membuat profil pertama.

Alternatif tanpa MAMP: `php -S localhost:8000` di folder proyek, lalu buka `http://localhost:8000`.

## Menjalankan pengujian

```bash
# Semua test (unit + integration + feature). Membutuhkan MySQL aktif;
# test membuat database sementara "calorie_management_test" lalu menghapusnya.
php tests/run.php

# Hanya unit test (tanpa database)
php tests/run.php Unit

# Sekaligus menulis laporan Markdown
php tests/run.php --report=docs/test-report.md
```

Di MAMP macOS, gunakan PHP milik MAMP, misalnya:
`/Applications/MAMP/bin/php/php8.2.0/bin/php tests/run.php`

Test runner ditulis sendiri (tanpa PHPUnit/Composer), sesuai aturan tanpa framework atau library.

## Struktur kode

```
index.php            Front controller
init.php             Inisialisasi: autoloader + konfigurasi (kode sendiri)
config/              config.php (DB, debug), routes.php
database/            calorie_management.sql, sample_data.sql
src/Core/            App, Router, Request, Response, Session, View, Url, Container, Database, Validator, Controller
src/Controllers/     DashboardController, RecordController, UserController, CategoryController
src/Services/        RecordService, StatisticsService, UserService, CategoryService, CalorieCalculator, HealthCalculator
src/Repositories/    BaseRepository + repository per tabel (Template Method untuk tabel in/out)
src/Models/          Entity: User, DailyRecord, CalorieEntry, Category (+ turunan In/Out)
src/Enums/           BalanceStatus, EntryType
src/Support/         RecordFilter, Paginator, Formatter, Icon
src/Exceptions/      AppException dan turunannya
views/               Template PHP (layout, dashboard, records, users, categories, errors)
assets/              css/app.css, js/app.js
tests/               Unit, Integration, Feature (runner buatan sendiri)
docs/                Class diagram (PNG & SVG), laporan test
```

## Keamanan & keandalan

- Semua query memakai prepared statement (`bind_param`), termasuk pencarian.
- Semua output di-escape dengan `htmlspecialchars` (fungsi `e()`).
- Setiap form POST memakai token CSRF.
- Simpan record + detail berjalan dalam satu transaksi (rollback jika gagal).
- Error database ditampilkan sebagai halaman yang ramah; detail teknis hanya muncul jika `debug = true`.
- File `.htaccess` menutup akses langsung ke `config/`, `src/`, `views/`, `database/`, `tests/`, `storage/`.

## Troubleshooting

| Gejala | Solusi |
| --- | --- |
| Halaman "Database belum terhubung" | MySQL MAMP belum aktif, database belum di-import, atau port/password di `config/config.php` salah |
| "Aplikasi ini membutuhkan PHP 8.1" | Ganti versi PHP di MAMP → Preferences → PHP |
| Tanggal "hari ini" tidak sesuai | Ubah `timezone` di `config/config.php` (default `Asia/Makassar`; WIB = `Asia/Jakarta`) |
