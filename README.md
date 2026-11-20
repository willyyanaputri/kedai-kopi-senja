# Sistem Informasi Kedai Kopi Senja (UKK RPL Varian C)

## 1. Ringkasan
Sistem Informasi Kedai Kopi Senja adalah aplikasi manajemen operasional kedai kopi yang terdiri dari tampilan web desktop untuk staf (Manajer dan Kasir) serta aplikasi Android (APK) untuk Pelanggan. Sistem ini menyelesaikan masalah pencatatan pesanan manual, keterlambatan pengecekan stok bahan saat kedai ramai, serta ketidakakuratan perhitungan Harga Pokok Penjualan (HPP) dan margin keuntungan menu. Alur kerjanya mencakup pengelolaan inventaris, resep, dan laporan oleh Manajer, pemesanan mandiri oleh Pelanggan lewat APK, serta pemrosesan status pesanan oleh Kasir dengan pemotongan stok bahan otomatis berdasarkan takaran resep.

---

## 2. Teknologi
* **Backend & Web Desktop:** PHP 8.4, Laravel Framework 12, SQLite / MySQL, Bootstrap 5
* **Mobile APK:** Flutter 3.47.9 (Dart 3.13.7), package `http` dan `shared_preferences`
* **Alasan Pemilihan:**
* **Laravel** dipilih karena menyediakan struktur MVC yang bersih, Eloquent ORM untuk mengelola relasi menu–resep–bahan yang kompleks, *middleware* pembatasan hak akses berbasis peran, serta dukungan REST API Sanctum yang ringan.
* **Flutter** dipilih karena mampu mengompilasi aplikasi Android native (APK) yang cepat dan terhubung langsung ke REST API Laravel.

---

## 3. Cara Menjalankan Server
Langkah-langkah menjalankan server dari repositori kosong pada lingkungan **Windows (Laragon / Command Prompt / PowerShell)**:

1. Pastikan **PHP 8.4** dan **Composer** sudah terpasang di komputer.
2. *Clone* repositori ini lalu masuk ke direktori `backend`:
```bash
cd backend
```
3. Salin berkas `.env.example` menjadi `.env`:
```bash
copy .env.example .env
```
4. Instal seluruh dependensi PHP:
```bash
composer install
```
5. Buat *key* aplikasi dan jalankan migrasi database:
```bash
php artisan key:generate
php artisan migrate
```
6. Jalankan *seeder* untuk mengimpor data awal CSV (`bahan.csv`, `menu.csv`, `resep.csv`):
```bash
php artisan db:seed --class=InitialDataSeeder
```
7. Jalankan *seeder* data demo untuk menyiapkan kondisi awal (termasuk mengubah stok Susu UHT menjadi `0,3` liter):
```bash
php artisan db:seed --class=DemoSeeder
```
8. Atur alamat layanan Supplier dan API Key di dalam berkas `backend/.env`:
```env
SUPPLIER_API_URL=https://ukksmkn1katapang.next-it.co.id/kafe
SUPPLIER_API_KEY=lVWMc6V2SXhkeXjRMioax61WUuRhy2VW
```
9. Jalankan server agar dapat diakses baik dari browser laptop maupun HP Android pada jaringan Wi-Fi/Hotspot yang sama:
```bash
php artisan serve --host=0.0.0.0 --port=8000
```

---

## 4. Cara Memasang APK
1. Ambil berkas `kedai-kopi-senja.apk` dari folder `/apk` di repositori ini.
2. Salin dan pasang berkas APK tersebut ke perangkat HP Android (minimal **Android 8.0 / API 26**).
3. Pastikan HP Android dan komputer server terhubung ke jaringan Wi-Fi atau Hotspot yang sama.
4. *(Jika alamat IP komputer server berubah)*: Buka berkas `mobile_client/lib/config/api_config.dart`, ubah nilai `baseUrl` menjadi alamat IPv4 lokal komputer server (contoh: `[http://192.168.1.10:8000/api](http://192.168.1.10:8000/api)`), lalu bangun ulang APK dengan perintah `flutter build apk --release`.
> **Catatan:** Aplikasi APK tidak dapat terhubung jika memakai alamat `localhost` atau `127.0.0.1` karena alamat tersebut mengarah ke perangkat HP itu sendiri.

---

## 5. Akun Uji

| Peran | Nomor HP / Username | Password | Platform |
| --- | --- | --- | --- |
| **Manajer** | `081234567890` | `password123` | Web Desktop |
| **Kasir** | `081234567891` | `password123` | Web Desktop |
| **Pelanggan** | `081234567892` | `password123` | Aplikasi Android (APK) |

---

## 6. Letak Berkas
* **Migrasi Database:** `backend/database/migrations/`
* **Impor Data Awal (CSV):** `backend/database/seeders/InitialDataSeeder.php` *(berkas sumber CSV berada di `backend/database/csv/`)*
* **Seeder Data Demo:** `backend/database/seeders/DemoSeeder.php`
* **Perintah Menjalankan Seeder Data Demo:**
```bash
php artisan db:seed --class=DemoSeeder
```

---

## 7. Keputusan Anda
* **Penanganan Data Awal CSV (`InitialDataSeeder.php`):** Satuan `kg` dikonversi ke satuan dasar `g` (dikali 1.000) dan `liter` dikonversi ke `ml` (dikali 1.000) dengan harga per satuan disesuaikan secara proporsional. Batas minimum awal setiap bahan disetel ke `0`.
* **Pencocokan Nama Bahan Typo di `resep.csv`:** Dilakukan pembersihan spasi (*trim*), penyeragaman huruf kecil (*lowercase*), pemetaan koreksi salah ketik umum, dan pencocokan kemiripan teks (*similar_text*). Bahan di `resep.csv` yang tidak terdaftar sama sekali di `bahan.csv` dilewati dan tidak diimpor.
* **Format Nomor HP Pelanggan:** Wajib berupa angka seluruhnya (numerik), minimal 10 digit dan maksimal 15 digit, serta unik (tidak boleh dipakai dua akun).
* **Penyimpanan Harga Jual Historis pada Struk:** Harga jual menu saat pesanan dibuat disalin ke kolom `unit_price` pada tabel `order_items`, sehingga perubahan harga jual menu oleh Manajer tidak memengaruhi rincian struk maupun laporan transaksi lama.
* **Fallback Layanan Supplier:** Apabila layanan Supplier tidak dapat dihubungi atau API key ditolak, sistem tetap memakai harga bahan terakhir yang tersimpan di database beserta keterangan tanggal pembaruan terakhirnya.

---

## 8. Lembar Self-Check

### A. Daftar Penerimaan (14 Butir Wajib)

| No | Butir Penerimaan | Klaim (Ya/Tidak) | Langkah Uji Singkat |
| --- | --- | --- | --- |
| 1 | Kelola bahan (satuan dasar, nama tidak ganda), menu (bisa dinonaktifkan), dan resep (multi bahan, takaran) | Ya | Login Manajer, tambah bahan baru dengan nama sama (ditolak), buat menu, isi resep lebih dari satu bahan, dan uji nonaktifkan menu. |
| 2 | Pencatatan stok masuk; batas minimum per bahan diatur Manajer dan daftar bahan menipis langsung mengikutinya | Ya | Ubah batas minimum bahan hingga stok ≤ batas minimum (muncul di daftar menipis), lalu catat stok masuk hingga stok bertambah. |
| 3 | Pesanan dengan beberapa item; stok bahan berkurang sesuai resep × jumlah porsi; menu tanpa resep atau nonaktif tidak dapat dipesan | Ya | Buat pesanan berisi 2+ item berbeda, periksa stok bahan berkurang sesuai resep × porsi, dan pastikan menu nonaktif/tanpa resep tidak bisa dipesan. |
| 4 | **Pesanan ditolak bila bahan tidak cukup, kebutuhan gabungan antar item dihitung benar (butir inti)** | Ya | Pesan 2 menu berbeda yang memakai bahan sama (misal Susu UHT 0,3 liter) melebihi total stok tersedia; pastikan pesanan ditolak dan bahan kurang ditampilkan. |
| 5 | Menu otomatis berstatus Habis bila bahan tidak cukup untuk 1 porsi | Ya | Kurangi stok bahan utama hingga di bawah takaran 1 porsi; pastikan menu otomatis tampil berstatus Habis di Kasir dan APK. |
| 6 | Status pesanan berjenjang, loncat ditolak; batal hanya saat Baru, hanya oleh Kasir, dan stok kembali | Ya | Ubah status `Baru` → `Diproses` → `Selesai` (loncat `Baru` ke `Selesai` ditolak). Batalkan pesanan berstatus `Baru` di Kasir dan cek stok bahan kembali. |
| 7 | **Struk: subtotal, service 5%, pajak 10% (urutan benar), total; struk lama tidak berubah bila harga jual menu diubah (butir inti)** | Ya | Buat pesanan Rp100.000, cek struk (service Rp5.000, pajak Rp10.500, total Rp115.500). Ubah harga jual menu di Manajer, lalu buka ulang struk lama dan pastikan angkanya tetap. |
| 8 | HPP dan margin per menu dari resep | Ya | Periksa tabel menu di Manajer dan cocokkan nilai HPP = jumlah `(takaran × harga bahan)` serta margin = `harga jual − HPP`. |
| 9 | Laporan penjualan per menu, bahan menipis, margin per menu; hak akses: kelola menu, resep, bahan, stok masuk, dan laporan hanya Manajer; Kasir melihat daftar menu tanpa resep, HPP, margin; Manajer tidak membuat pesanan dan tidak mengubah statusnya | Ya | Login Kasir dan akses URL `/manager` (ditolak, serta daftar menu tanpa HPP/margin); login Manajer dan cek laporan tanpa akses buat/ubah status pesanan. |
| 10 | Data awal CSV: satuan dinormalkan, nama bahan salah ketik di resep dicocokkan, bahan tidak dikenal tidak diimpor, batas minimum awal 0 | Ya | Jalankan `InitialDataSeeder`, periksa normalisasi satuan bahan, resep typo tetap terhubung ke bahan benar, bahan asing terlewati, dan batas minimum bernilai 0. |
| 11 | Integrasi Supplier (dengan API key), fallback harga terakhir + tanggal | Ya | Sinkronkan harga Supplier saat aktif, lalu ubah `SUPPLIER_API_KEY` di `.env` menjadi salah dan cek sistem tetap jalan memakai harga terakhir + tanggal pembaruan. |
| 12 | Akun pelanggan lengkap (APK): daftar sendiri dengan nomor HP unik + password minimal 8 karakter, login dengan nomor HP, ganti password, lupa password direset Kasir (wajib ganti saat login berikutnya), logout | Ya | Daftar akun baru di APK, uji ganti password, minta Kasir mereset password menjadi `password123`, lalu login ulang di APK hingga muncul dialog wajib ganti password. |
| 13 | Pelanggan (APK) memesan dengan memilih nomor meja; aturan pesanan dan stok sama dengan pesanan dari Kasir; hanya boleh satu pesanan berstatus Baru pada satu waktu | Ya | Buat pesanan dari APK dengan memilih meja 1–10, lalu coba buat pesanan kedua saat pesanan pertama masih berstatus `Baru` (ditolak sistem). |
| 14 | Pelanggan (APK) memantau status dan struk pesanannya sendiri; pesanan orang lain tidak bisa dibuka | Ya | Buka halaman Status & Struk Pesanan di APK, verifikasi rincian biaya dan perubahan status saat Kasir memproses pesanan, serta hanya pesanan akun tersebut yang tampil. |

### B. Fitur Opsional (Nilai Tambah)

| No | Fitur Opsional | Dikerjakan (Ya/Tidak) |
| --- | --- | --- |
| O1 | Ukuran Reguler dan Large untuk kategori Minuman. Large: harga +Rp5.000; takaran bahan bersatuan g dan ml dikali 1,5, sedangkan takaran bahan bersatuan pcs (mis. gelas, tutup) tidak berubah. | Tidak |
| O2 | Promo happy hour: diskon 20% dari harga item kategori Minuman untuk pesanan yang dibuat pukul 14.00 sampai sebelum 16.00. Service dan pajak dihitung dari subtotal setelah diskon. | Ya |
| O3 | Penyesuaian stok karena bahan rusak atau opname, dengan alasan wajib | Ya |
| O4 | Laporan jam ramai: jumlah pesanan per jam | Tidak |
| O5 | Reset password lewat email: pengguna APK yang lupa password dapat meminta tautan atau kode reset yang dikirim ke email, memakai server email tiruan lokal (misalnya Mailpit; bukan layanan email sungguhan seperti Gmail). Email ditambahkan ke akun oleh pengguna di APK atau oleh staf dan boleh kosong; akun tanpa email tetap bisa login dan tetap direset staf. Saat demo, tunjukkan email yang masuk di server email tiruan. | Tidak |

---

## 9. Belum Selesai / Keterbatasan
* **Fitur Opsional O1, O4, dan O5:** Logika dasar pada sisi backend sudah disiapkan, namun belum diintegrasikan sepenuhnya ke antarmuka pengguna maupun server email tiruan lokal (Mailpit), sehingga diklaim **Tidak** dikerjakan pada lembar self-check.
* **Promo Happy Hour (O2) pada APK:** Perhitungan promo Happy Hour (pukul 14.00–15.59) berjalan penuh pada pembuatan pesanan melalui web desktop Kasir, sedangkan pemesanan dari APK Pelanggan menggunakan harga normal.

---

## 10. Referensi dan Bantuan
* **Dokumentasi Resmi:** Laravel 12 Documentation, Laravel Sanctum Documentation, Flutter & Dart Documentation, dan Bootstrap 5 Documentation.
* **Asisten AI:**
* **Backend & Web (Laravel):** Digunakan sebagai alat bantu konsultasi perancangan skema relasi database (migrasi dan model Eloquent), pembuatan logika impor dan pencocokan teks *fuzzy* untuk data CSV (`InitialDataSeeder`), perancangan antarmuka dashboard staf berbasis Bootstrap 5, serta debugging error validasi, query database, dan sintaks Blade.
* **Mobile (Flutter):** Digunakan sebagai alat bantu konsultasi perancangan struktur proyek Flutter, debugging error komunikasi REST API antara Flutter dan Laravel, penyesuaian konfigurasi Gradle Android, serta penyusunan kerangka dokumentasi README.
* Seluruh kode hasil saran telah diuji, disesuaikan secara mandiri dengan aturan bisnis studi kasus, dan diverifikasi langsung pada server lokal maupun perangkat Android fisik.
