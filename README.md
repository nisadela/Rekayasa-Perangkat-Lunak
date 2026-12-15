# Rekayasa-Perangkat-Lunak
# Sistem Informasi Pemesanan dan Manajemen Jasa Commision Art Berbasis Web

Aplikasi web (PHP + MySQL) untuk memesan komisi karya visual digital dari artist, lengkap dengan pembuatan pesanan, upload file referensi, pelacakan status pesanan, dan pembayaran QRIS (simulasi).

## Cara pasang (XAMPP, Windows)

1. Install XAMPP (PHP 8.0 atau lebih baru), lalu jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
2. Salin folder `Implementasi` ke `C:\xampp\htdocs\`.
3. Buka `http://localhost/phpmyadmin` -> buat database baru bernama `krya_db` -> tab **Import** -> pilih `database/krya_db.sql` -> **Go**.
4. Kalau MySQL kamu punya password, ubah `$password` di `config/koneksi.php`.
5. Buka `http://localhost/Implementasi/krya%20customer/auth/login.php`, lalu login atau daftar akun baru lewat halaman **Daftar**:

| Role | Email | Password |
|------|-------|----------|
| Customer | `anisa@krya.id` | *masuk123* |
| Artist | `anisa@krya.id` | *password123* |
| Admin | `admin@krya.com` | *Admin@KRYA2026* |

> Dua akun di atas sudah ada di `krya_db.sql`. Kalau lupa passwordnya, daftar akun baru (role Customer atau Artist) lewat halaman Daftar. Password minimal 8 karakter.

## Alur pemakaian (Customer)

1. **Daftar / Login** sebagai Customer. Setelah login kamu diarahkan ke beranda customer.
2. Di **Beranda** atau **Katalog**, pilih layanan komisi dari artist (contoh: Ilustrasi Digital).
3. Di **Detail layanan**, lihat harga dan estimasi pengerjaan, lalu pilih lisensi tambahan (opsional):
   - Lisensi dasar (pribadi): termasuk.
   - Lisensi konten: harga komisi + 10%.
   - Lisensi merchandise: harga komisi + 20%.
4. Klik **Pesan Komisi Sekarang**, lalu isi **Nama karakter**, **Deskripsi pesanan**, **Deadline** (opsional), **Catatan** (opsional), dan upload **file referensi** (PNG, JPG, JPEG, PSD, maksimal 25 MB). Total harga dihitung otomatis: harga komisi + lisensi + biaya layanan Rp 5.000.
5. Simpan pesanan. Status awal: **Menunggu Pembayaran** (pending), dan data pembayaran dibuat dengan status pending.
6. Buka **Pesanan Saya**, filter berdasarkan status (Semua, Menunggu, Dikerjakan, Selesai), lalu klik **Lanjutkan Pembayaran** untuk membuka pembayaran QRIS.
7. Pada mode simulasi, pilih **Simulasikan Berhasil** (status menjadi *Menunggu Konfirmasi Artist*) atau **Simulasikan Gagal** (status *Pembayaran Gagal*, bisa diulang). Pilih **Tutup - Bayar nanti** untuk membayar di lain waktu.
8. Klik **Lihat Detail** pada pesanan untuk membuka **Detail pesanan** untuk melihat linimasa status (Menunggu -> Diterima -> Dikerjakan -> Revisi -> Selesai), riwayat perubahan status, dan file referensi yang diunggah.

## Fitur

| Fitur | Keterangan | File |
|-------|------------|------|
| Registrasi dan login | Role Customer atau Artist, password di-hash, pengarahan halaman sesuai role | `auth/register.php`, `auth/login.php`, `auth/logout.php` |
| Beranda dan katalog | Daftar layanan komisi yang berstatus tersedia | `customer/index.php`, `customer/katalog.php` |
| Detail layanan | Harga, estimasi hari, pilihan lisensi | `customer/detail.php` |
| Pemesanan | Form pesanan, validasi, upload referensi, hitung total | `customer/pesan.php` |
| Pesanan saya | Daftar dan filter pesanan, ringkasan jumlah | `customer/pesanan.php` |
| Pembayaran QRIS | Simulasi berhasil / gagal, status pembayaran tersimpan | `customer/buat-pembayaran.php`, `customer/simulasi-pembayaran.php` |
| Detail pesanan | Linimasa status, riwayat status, file referensi | `customer/detail-pesanan.php` |
| Tentang | Informasi tentang KRYA | `customer/tentang.php` |
| Dashboard Artist | Halaman awal artist (masih sederhana) | `artist/index.php` |
| Dashboard Admin | Halaman awal admin (masih sederhana) | `admin/index.php` |

### Catatan implementasi

- **Keamanan:** password memakai `password_hash` (bcrypt), semua query memakai prepared statement, form pemesanan memakai token CSRF, output di-escape dengan `htmlspecialchars` (anti XSS), dan session di-regenerate saat login.
- **Hak akses:** halaman customer hanya bisa dibuka oleh role customer; pesanan hanya bisa diakses oleh pemiliknya (dicek lewat `id_user`).
- **Upload referensi:** ekstensi dibatasi (png, jpg, jpeg, psd), ukuran maksimal 25 MB, gambar diperiksa dengan `getimagesize`, dan nama file diacak. File disimpan di folder `uploads/references/`.
- **Transaksi database:** pembuatan pesanan, riwayat status, dan data pembayaran disimpan dalam satu transaksi (rollback jika ada yang gagal).
- **Pembayaran:** saat ini memakai **simulasi QRIS**. Library Midtrans (`vendor/midtrans`) dan kolom `midtrans_order_id`, `snap_token`, `redirect_url` sudah disiapkan di tabel `payments` untuk integrasi pembayaran sungguhan di tahap berikutnya.

## Status pesanan

| Status di database | Tampil sebagai |
|--------------------|----------------|
| `pending` + pembayaran `pending` | Menunggu Pembayaran |
| `pending` + pembayaran `failed` | Pembayaran Gagal |
| `pending` + pembayaran `paid` | Menunggu Konfirmasi Artist |
| `accepted` | Diterima Artist |
| `in_progress` | Sedang Dikerjakan |
| `revision` | Dalam Revisi |
| `completed` | Selesai |
| `cancelled` / `rejected` | Dibatalkan / Ditolak |

## Pengaturan

`config/koneksi.php`: host, username, password, dan nama database (bawaan: `localhost`, `root`, kosong, `krya_db`).

## Struktur file

```text
krya/
├── index.php
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── customer/
│   ├── index.php              beranda customer
│   ├── katalog.php            daftar layanan
│   ├── detail.php             detail layanan + pilihan lisensi
│   ├── pesan.php              form pemesanan + simpan pesanan
│   ├── pesanan.php            daftar pesanan + filter + bayar QRIS
│   ├── detail-pesanan.php     linimasa dan riwayat status
│   ├── buat-pembayaran.php    validasi lalu arahkan ke pembayaran
│   ├── simulasi-pembayaran.php simulasi berhasil / gagal
│   └── tentang.php
├── artist/index.php           dashboard artist
├── admin/index.php            dashboard admin
├── config/koneksi.php         koneksi database
├── database/krya_db.sql       struktur tabel + data awal
├── assets/                    css, gambar, js
├── uploads/references/        file referensi dari customer
└── vendor/                    library Midtrans (composer)
```

Tabel database: `users`, `customers`, `artists`, `admins`, `commission_services`, `portfolios`, `orders`, `order_references`, `order_status_history`, `payments`, `reviews`.

## Kalau ada masalah

- **"Koneksi database gagal"**: pastikan MySQL sudah Start di XAMPP, database `krya_db` sudah di-import, dan `config/koneksi.php` sesuai dengan password MySQL kamu.
- **"Cannot modify header information - headers already sent"**: ada baris kosong atau spasi sebelum tag `<?php` di file yang bersangkutan. Hapus baris kosong itu, atau aktifkan `output_buffering` di `php.ini`.
- **Gambar referensi gagal diunggah**: cek ukuran file (maksimal 25 MB) dan naikkan `upload_max_filesize` serta `post_max_size` di `php.ini` jika perlu, lalu restart Apache.
- **Halaman kosong / error**: buka `C:\xampp\apache\logs\error.log`.
- **Gambar layanan tidak muncul**: pastikan folder `assets/images/works/` ikut tersalin.
