KRYA ADMIN PORTAL  -  Sistem Manajemen Komisi Karya Visual Digital Indonesia
Teknologi: Web Browser, PHP, MySQL, Apache/XAMPP, HTML, CSS, JavaScript

=== CARA PASANG (XAMPP) ===
1. Salin folder "krya admin" ke  C:\xampp\htdocs\
2. Buka XAMPP Control Panel -> Start "Apache" dan "MySQL".
3. Pasang database (pilih salah satu):
   a. Otomatis : buka  http://localhost/krya%20admin/setup.php
   b. Manual   : buka http://localhost/phpmyadmin -> Import -> pilih  database/krya_admin.sql -> Go
4. Buka  http://localhost/krya%20admin/   lalu login.

=== AKUN ADMIN ===
Username : admin          (atau email: admin@krya.com)
Password : Admin@KRYA2026

Kode registrasi untuk tombol "Daftar sekarang": KRYA-2026  (ubah di includes/config.php)

=== CATATAN ===
- Jika MySQL kamu memakai password, ubah DB_USER / DB_PASS di includes/config.php.
- Tombol "Lanjutkan dengan Google" berjalan dalam MODE SIMULASI (login dengan email admin yang terdaftar),
  karena OAuth Google asli butuh Client ID dari Google Cloud Console.
- "Lupa Kata Sandi": XAMPP tidak punya server email, jadi tautan reset ditampilkan langsung di halaman.
- Cetak/unduh laporan: tombol "Unduh Laporan" (Laporan Transaksi / Laporan Artis) dan "Cetak PDF" (Detail Artis)
  membuka halaman laporan dengan pilihan Cetak, Download PDF, dan Download Excel (CSV).
- Uji status pembayaran otomatis (simulasi Payment Gateway), ganti REF dengan referensi yang berstatus Menunggu:
  http://localhost/krya%20admin/api/qris_webhook.php?secret=krya-webhook-2026&ref=REF&status=berhasil
- Tanggal "periode default" mengikuti transaksi terbaru di database (data contoh: November 2026).

=== STRUKTUR ===
assets/      css, js, font, ikon (semua lokal, tidak perlu internet)
includes/    config, koneksi DB, helper, header/footer
api/         endpoint AJAX (simpan/hapus pengguna, QRIS, password, pengaturan, dll.)
database/    krya_admin.sql (struktur + data contoh)
uploads/     foto profil admin
