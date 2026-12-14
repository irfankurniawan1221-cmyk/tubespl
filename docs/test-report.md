# Laporan Pengujian Otomatis

Dijalankan: 2026-12-14 21:00 · PHP 8.3.6 · 65 test · 351 assertion · 0 gagal

| Kode | Suite | Skenario | Hasil |
| --- | --- | --- | --- |
| TC-U01 | Unit | Total kalori = jumlah seluruh detail (BR-14) | Lulus |
| TC-U02 | Unit | Balance = Calories In − Calories Out (FR-10) | Lulus |
| TC-U03 | Unit | Status SURPLUS / DEFICIT / BALANCED sesuai balance (FR-11) | Lulus |
| TC-U04 | Unit | Pembulatan desimal tidak menghasilkan status keliru | Lulus |
| TC-U05 | Unit | Kata kunci status dikenali (Inggris & Indonesia) | Lulus |
| TC-U06 | Unit | Edit detail menghitung ulang total, balance, dan status (FR-12) | Lulus |
| TC-U07 | Unit | Detail dikelompokkan per kategori untuk halaman detail (FR-07) | Lulus |
| TC-U08 | Unit | BMI dan kategorinya (WHO) | Lulus |
| TC-U09 | Unit | BMR Mifflin-St Jeor untuk laki-laki dan perempuan | Lulus |
| TC-U10 | Unit | Pencarian: kata status dipisah dari teks, nama bulan Indonesia diterjemahkan | Lulus |
| TC-U11 | Unit | Rentang waktu "Semua Waktu" dan rentang kustom yang terbalik (FR-14) | Lulus |
| TC-U12 | Unit | Parameter filter tidak valid diabaikan (bulan, rentang, tanggal) | Lulus |
| TC-U13 | Unit | Paginasi: rentang data, batas halaman, dan penanda "…" (FR-06) | Lulus |
| TC-U14 | Unit | Format angka dan tanggal seperti UI referensi | Lulus |
| TC-U15 | Unit | Router: route dikenal, route tidak ada (404), method salah (405) | Lulus |
| TC-U16 | Unit | Field wajib menolak nilai kosong / spasi saja | Lulus |
| TC-U17 | Unit | Format tanggal divalidasi termasuk tanggal yang tidak ada di kalender | Lulus |
| TC-U18 | Unit | Tanggal di masa depan ditolak | Lulus |
| TC-U19 | Unit | Angka: negatif, di atas batas, dan bukan angka ditolak (BR-10) | Lulus |
| TC-U20 | Unit | Konversi angka mendukung koma desimal ("250,5") | Lulus |
| TC-U21 | Unit | Panjang teks dihitung per karakter (multibyte) dan error pertama dipertahankan | Lulus |
| TC-U22 | Unit | throwIfFailed melempar ValidationException berisi daftar error | Lulus |
| TC-I01 | Integration | Tambah kategori; nama duplikat (beda huruf besar/kecil) dan nama kosong ditolak | Lulus |
| TC-I02 | Integration | Kategori yang sudah dipakai tidak bisa dihapus permanen (BR-12) | Lulus |
| TC-I03 | Integration | Kategori dapat dinonaktifkan/diaktifkan; kategori aktif terakhir dilindungi | Lulus |
| TC-I04 | Integration | Kategori nonaktif hilang dari form baru, tetapi tetap sah untuk record lama yang memakainya | Lulus |
| TC-I05 | Integration | Total In/Out tidak berlipat saat record punya banyak detail (subquery, bukan JOIN langsung) | Lulus |
| TC-I06 | Integration | Paginasi 16 catatan: halaman 1 = 10, halaman 2 = 6, urut terbaru, halaman berlebih dikoreksi | Lulus |
| TC-I07 | Integration | Cari berdasarkan status: "surplus", "defisit", "seimbang" (FR-13) | Lulus |
| TC-I08 | Integration | Cari berdasarkan teks tanggal ("Nov 24", "2026-11-24", "24 Agustus") dan catatan (FR-13) | Lulus |
| TC-I09 | Integration | Filter bulan, rentang 7 hari, dan rentang tanggal kustom (FR-14) | Lulus |
| TC-I10 | Integration | Input berbahaya (SQL injection, wildcard %) di kolom pencarian tidak mengubah query | Lulus |
| TC-I11 | Integration | Statistik agregat: rata-rata, total, dan jumlah hari per status | Lulus |
| TC-I12 | Integration | Koneksi MySQLi aktif; transaksi di-rollback jika terjadi error | Lulus |
| TC-I13 | Integration | Kredensial/port salah menghasilkan DatabaseException (503) dengan pesan yang jelas | Lulus |
| TC-I14 | Integration | Simpan record + detail; total, balance, dan status dihitung dari detail (FR-05, BR-14) | Lulus |
| TC-I15 | Integration | Satu user hanya satu record per tanggal; user lain boleh di tanggal yang sama (BR-04) | Lulus |
| TC-I16 | Integration | Kalori negatif, bukan angka, di atas batas, dan nama kosong ditolak (BR-10) | Lulus |
| TC-I17 | Integration | Setiap detail wajib memiliki kategori yang valid (BR-08, BR-09) | Lulus |
| TC-I18 | Integration | Record tanpa item ditolak; baris kosong di form diabaikan | Lulus |
| TC-I19 | Integration | Tanggal wajib, valid, tidak di masa depan, dan tidak sebelum tanggal lahir; catatan maks. 500 karakter | Lulus |
| TC-I20 | Integration | Edit record mengganti detail dan menghitung ulang balance & status (FR-08, FR-12) | Lulus |
| TC-I21 | Integration | Hapus record hanya menghapus record terpilih beserta detailnya (FR-09, BR-13) | Lulus |
| TC-I22 | Integration | Record milik profil lain tidak dapat dilihat, diubah, atau dihapus | Lulus |
| TC-I23 | Integration | Jumlah item per jenis dibatasi (maks. 30) | Lulus |
| TC-I24 | Integration | Ringkasan harian memakai catatan terbaru; data grafik 30 hari ke belakang dari catatan terbaru (FR-02, FR-03) | Lulus |
| TC-I25 | Integration | Statistik periode: rata-rata, distribusi status, kategori teratas, dan perbandingan dengan BMR | Lulus |
| TC-I26 | Integration | Profil baru tersimpan dengan ID unik dan data tubuh (BR-01, BR-02) | Lulus |
| TC-I27 | Integration | Validasi profil: nama, gender, tanggal lahir, tinggi, dan berat badan | Lulus |
| TC-I28 | Integration | Edit profil memperbarui data dan BMI | Lulus |
| TC-I29 | Integration | Profil yang masih punya catatan tidak bisa dihapus (BR-11), di level aplikasi dan database | Lulus |
| TC-F01 | Feature | Tanpa profil, dashboard mengarahkan ke form "Profil Baru" | Lulus |
| TC-F02 | Feature | Buat profil lewat form lalu dashboard "Overview" tampil dengan profil aktif | Lulus |
| TC-F03 | Feature | Request POST tanpa token CSRF ditolak (419) dan tidak mengubah data | Lulus |
| TC-F04 | Feature | Route tidak dikenal = 404, method salah = 405, ID tidak valid = 404 | Lulus |
| TC-F05 | Feature | Form record tidak valid: status 422, pesan error per field, input lama dipertahankan | Lulus |
| TC-F06 | Feature | Simpan record lewat form: redirect, pesan sukses berisi balance, data tampil di tabel | Lulus |
| TC-F07 | Feature | Teks berisi HTML/JavaScript di-escape (pencegahan XSS) | Lulus |
| TC-F08 | Feature | Edit lewat form: data lama terisi, setelah disimpan status berubah Surplus → Deficit | Lulus |
| TC-F09 | Feature | Hapus dari tabel: hanya baris terpilih terhapus, filter & halaman dikembalikan | Lulus |
| TC-F10 | Feature | Pencarian "defisit" di dashboard hanya menampilkan baris DEFICIT | Lulus |
| TC-F11 | Feature | Export CSV sesuai filter (nice to have) | Lulus |
| TC-F12 | Feature | Database mati: halaman 503 dengan langkah perbaikan, tanpa membocorkan password | Lulus |
| TC-F13 | Feature | Pelanggaran business rule tampil sebagai pesan, bukan halaman error (BR-11, BR-12) | Lulus |
| TC-F14 | Feature | Pengalih profil: data dashboard mengikuti profil aktif | Lulus |
