# Rekayasa-Perangkat-Lunak
# Sistem Informasi Pemesanan dan Manajemen Jasa Commision Art Berbasis Web
KRYA merupakan aplikasi berbasis web (PHP + MySQL) yang digunakan untuk mengelola pemesanan jasa commission art secara online. Sistem ini menyediakan tiga hak akses pengguna, yaitu Customer, Artist, dan Admin.

Aplikasi dikembangkan untuk mempermudah proses pemesanan jasa, pengelolaan layanan commission art, pembayaran, serta pemantauan progres pesanan.

# Teknologi yang Digunakan:

Backend: PHP
Database: MySQL
Frontend: HTML, CSS, JavaScript
Web Server: Apache (XAMPP)
Database Management: phpMyAdmin

# Cara Instalasi (XAMPP, Windows)

1. Install XAMPP, kemudian jalankan Apache dan MySQL melalui XAMPP Control Panel.
2. Salin atau ekstrak folder project Implementasi ke direktori C:\xampp\htdocs\.
3. Pastikan struktur folder project berada di dalam direktori htdocs.
4. Buka http://localhost/phpmyadmin.
5. Buat database sesuai nama database yang digunakan pada konfigurasi aplikasi.
6. Pilih database tersebut, kemudian klik tab Import.
7. Pilih file database .sql yang tersedia pada folder project, lalu klik Import atau Go.
8. Sesuaikan konfigurasi koneksi database pada file konfigurasi aplikasi jika diperlukan.
9. Buka aplikasi melalui browser dengan alamat: http://localhost/Implementasi/krya customer/
10. Sesuaikan URL dengan lokasi folder dan konfigurasi masing-masing role.

# Hak Akses Pengguna

Customer: Registrasi, login, melihat jasa commission art, melakukan pemesanan, pembayaran, dan memantau progres pesanan.

Artist: Mengelola profil, mengelola jasa commission art, menerima pesanan, dan memperbarui progres pengerjaan.

Admin: Mengelola data pengguna, artist, jasa, pesanan, transaksi pembayaran, serta laporan.

# Alur Pemakaian Sistem

1. Customer

a. Customer melakukan registrasi akun atau login ke aplikasi.
b. Customer melihat daftar jasa commission art yang tersedia.
c. Customer memilih artist dan jasa yang diinginkan.
d. Customer mengisi detail pesanan sesuai kebutuhan commission art.
e. Customer melakukan pemesanan dan melanjutkan pembayaran melalui QRIS.
f. Customer dapat melihat status pembayaran dan informasi pesanan.
g. Customer memantau progres pengerjaan commission art melalui halaman pesanan.
h. Setelah pengerjaan selesai, customer dapat melihat hasil commission art dan detail pesanan.

2. Artist

a. Artist melakukan login menggunakan akun yang telah terdaftar.
b. Artist mengelola informasi profil.
c. Artist mengelola data jasa commission art, termasuk nama jasa, deskripsi, harga, dan informasi layanan.
d. Artist melihat daftar pesanan yang masuk.
e. Artist melihat detail pesanan dan kebutuhan commission dari customer.
f. Artist memperbarui status dan progres pengerjaan pesanan.
g. Artist menyelesaikan pesanan setelah proses pengerjaan selesai.

3. Admin

a. Admin melakukan login ke halaman dashboard.
b. Admin melihat ringkasan aktivitas sistem.
c. Admin mengelola data customer dan artist.
d. Admin mengelola data jasa commission art.
e. Admin memantau dan mengelola data pesanan.
f. Admin melakukan verifikasi transaksi pembayaran.
g. Admin dapat menangani pembayaran yang gagal dengan mengirimkan QRIS baru sesuai kebutuhan.
h. Admin mengelola laporan jasa commission art dan transaksi.
i. Admin memantau aktivitas pemesanan dan perkembangan transaksi.


