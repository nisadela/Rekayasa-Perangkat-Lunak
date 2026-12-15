CREATE DATABASE IF NOT EXISTS krya CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE krya;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS notifikasi, pesanan, jasa, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) UNIQUE,
  email VARCHAR(120) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('pemesan','kreator') NOT NULL DEFAULT 'kreator',
  bio VARCHAR(300) DEFAULT '',
  foto VARCHAR(255) DEFAULT NULL,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE jasa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  nama VARCHAR(120) NOT NULL,
  deskripsi TEXT,
  harga INT NOT NULL DEFAULT 0,
  durasi INT NOT NULL DEFAULT 3,
  gambar VARCHAR(255) DEFAULT NULL,
  status ENUM('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  jumlah_pesanan INT NOT NULL DEFAULT 0,
  rating DECIMAL(2,1) DEFAULT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kreator_id INT NOT NULL,
  pemesan VARCHAR(100) NOT NULL,
  pemesan_username VARCHAR(50),
  layanan VARCHAR(120) NOT NULL,
  nama_karakter VARCHAR(100),
  deskripsi VARCHAR(255),
  jumlah_referensi INT NOT NULL DEFAULT 1,
  catatan VARCHAR(255),
  status ENUM('Baru','Sedang Dikerjakan','Diterima','Selesai','Ditolak') NOT NULL DEFAULT 'Baru',
  total_harga INT NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (kreator_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE notifikasi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  judul VARCHAR(150) NOT NULL,
  isi VARCHAR(300) NOT NULL,
  tipe ENUM('pesanan','bayar','pesan','selesai','tips') NOT NULL DEFAULT 'tips',
  dibaca TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Data contoh. Password akun demo diatur oleh install.php (password123)
INSERT INTO users (id,nama,username,email,password,role,bio) VALUES
(1,'Anisa Dela','mimin.chibi','anisa@krya.id','-','kreator',
 'Digital artist & illustrator berfokus pada karakter chibi, anime, dan ilustrasi komisi kustom. Terbuka untuk komisi personal maupun komersial.');

INSERT INTO jasa (user_id,nama,deskripsi,harga,durasi,jumlah_pesanan,rating) VALUES
(1,'Haku''s Full Rendered Illustration','Ilustrasi full rendered dengan detail latar dan pencahayaan.',150000,3,24,4.9),
(1,'Half-Body Semi Realism','Ilustrasi setengah badan gaya semi realism.',250000,5,17,4.9),
(1,'Custom Expressive Chibi Emotes & Discord Badges','Paket emote chibi ekspresif untuk Discord/Twitch.',100000,2,9,4.9),
(1,'Akira (he/him)''s Custom One Piece Style Wanted Poster','Poster buronan bergaya One Piece sesuai karaktermu.',600000,7,6,4.9),
(1,'Hohtotar''s Custom Character Design','Desain karakter orisinal lengkap dengan reference sheet.',850000,10,3,NULL),
(1,'Melody''s Bust up Anime Artstyle Illustration + Background','Ilustrasi bust up gaya anime dengan latar belakang.',1200000,14,2,NULL);

INSERT INTO pesanan (kreator_id,pemesan,pemesan_username,layanan,nama_karakter,deskripsi,jumlah_referensi,catatan,status,total_harga,created_at) VALUES
(1,'Dewi Anggraini','dewianggr','Rendered Illustration','Anya Chibi','Chibi pose santai minum boba',2,'Tolong dominan warna pastel','Baru',250000,NOW()),
(1,'Fajar Pratama','fajar_p','Half-Body Semi Realism','Ren (OC Fantasy)','Ilustrasi setengah badan tema dark fantasy',3,'Format PNG transparan resolusi 300dpi','Sedang Dikerjakan',350000,DATE_SUB(NOW(),INTERVAL 1 DAY)),
(1,'Salsa Maharani','salsamhr','Custom Expressive Chibi Emotes & Discord Badges','Kuro & Shiro Emotes','6 emote ekspresi untuk live stream',4,'Deadline jangan lewat dari tgl 22','Sedang Dikerjakan',400000,DATE_SUB(NOW(),INTERVAL 1 MONTH)),
(1,'Bima Ardiansyah','bima_ard','Custom One Piece Style Wanted Poster','Elysia White Mage','Desain sampul novel fantasi kerajaan',2,'Detail ornamen emas di jubah','Diterima',850000,DATE_SUB(NOW(),INTERVAL 2 MONTH)),
(1,'Nadia Putri','nadiaptr','Custom Character Design','Navier Empress','Dress merah, mahkota',2,'Revisi sketsa maksimal 2 kali','Baru',600000,DATE_SUB(NOW(),INTERVAL 3 MONTH)),
(1,'Reza Kurniawan','rezakurnia','Anime Artstyle Illustration + Background','Aoi Cyber Cat','Model karakter VTuber 2D full body',5,'File PSD layer terpisah untuk rigging','Selesai',1200000,DATE_SUB(NOW(),INTERVAL 4 MONTH));

INSERT INTO notifikasi (user_id,judul,isi,tipe,dibaca,created_at) VALUES
(1,'6 Pesanan Masuk Baru Menunggu Ditinjau','Dewi Anggraini, Fajar Pratama, dan 4 klien lainnya telah mengirimkan pesanan komisi baru.','pesanan',0,DATE_SUB(NOW(),INTERVAL 10 MINUTE)),
(1,'Pembayaran Komisi Diterima','Dana komisi Rp 850.000 untuk pesanan ''Cover Novel Digital'' dari Bima Ardiansyah telah berhasil masuk ke saldo kamu.','bayar',1,DATE_SUB(NOW(),INTERVAL 2 HOUR)),
(1,'Pesan Baru dari Klien','Salsa Maharani mengirimkan catatan referensi tambahan untuk Paket Emote & Sticker.','pesan',1,DATE_SUB(NOW(),INTERVAL 5 HOUR)),
(1,'Pesanan Selesai Dikonfirmasi','Reza Kurniawan telah menerima hasil akhir ''Karakter VTuber Siap Rigging'' dan memberikan ulasan bintang 5.','selesai',1,DATE_SUB(NOW(),INTERVAL 1 DAY)),
(1,'Tips Kreator Krya','Tingkatkan daya tarik profil komisi dengan melengkapi portofolio dan deskripsi jasa.','tips',1,DATE_SUB(NOW(),INTERVAL 2 DAY));
