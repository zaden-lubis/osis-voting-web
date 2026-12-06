-- DATABASE: SISTEM VOTING KETUA OSIS
-- Jalankan/import file ini melalui phpMyAdmin saat menyiapkan aplikasi.
-- Untuk pemilihan nyata, ganti seluruh akun demo dan gunakan kata sandi unik.

CREATE DATABASE IF NOT EXISTS osis_voting CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE osis_voting;

-- 1. Akun login: admin dan siswa. Password disimpan sebagai hash.
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','student') NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Profil siswa dan status apakah sudah memberikan suara.
CREATE TABLE students (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL UNIQUE,
  nis VARCHAR(30) NOT NULL UNIQUE,
  full_name VARCHAR(120) NOT NULL,
  class VARCHAR(50) NOT NULL,
  voting_status ENUM('Belum Memilih','Sudah Memilih') NOT NULL DEFAULT 'Belum Memilih',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_students_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 3. Data kandidat Ketua OSIS yang ditampilkan pada halaman voting.
CREATE TABLE candidates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  number INT UNSIGNED NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  photo VARCHAR(255) NULL,
  vision TEXT NOT NULL,
  mission TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. Catatan suara. UNIQUE(student_id) menjadi lapisan pencegah suara ganda.
CREATE TABLE votes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  student_id INT UNSIGNED NOT NULL UNIQUE,
  candidate_id INT UNSIGNED NOT NULL,
  voted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_votes_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_votes_candidate FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- DATA DEMO UNTUK UJI COBA LOKAL; jangan gunakan untuk pemilihan sungguhan.
INSERT INTO users(username,password,role,full_name,active) VALUES
('admin','$2y$12$QL1hFRDhrmkyKX5FJDtnuuQD2vIgnRu7Yhvs9D12E7buVQNkqNksC','admin','Administrator OSIS',1),
('2026001','$2y$12$UbQd2uAbzViZLwzsqALI0.3NaLYGXD1CmW2j04ItpeBXTrZhOG5H6','student','Andi Pratama',1),
('2026002','$2y$12$UbQd2uAbzViZLwzsqALI0.3NaLYGXD1CmW2j04ItpeBXTrZhOG5H6','student','Budi Santoso',1),
('2026003','$2y$12$UbQd2uAbzViZLwzsqALI0.3NaLYGXD1CmW2j04ItpeBXTrZhOG5H6','student','Citra Lestari',1);

INSERT INTO students(user_id,nis,full_name,class,voting_status) VALUES
(2,'2026001','Andi Pratama','XI RPL 1','Belum Memilih'),
(3,'2026002','Budi Santoso','XI RPL 1','Belum Memilih'),
(4,'2026003','Citra Lestari','XI RPL 2','Belum Memilih');

INSERT INTO candidates(number,name,photo,vision,mission) VALUES
(1,'Raka Saputra',NULL,'Mewujudkan OSIS yang aktif, kreatif, dan dekat dengan seluruh siswa.','1. Membuat kegiatan siswa lebih kreatif. 2. Meningkatkan komunikasi antarkelas. 3. Mendorong budaya sekolah yang positif.'),
(2,'Nadia Putri',NULL,'Membangun OSIS yang responsif, disiplin, dan menjadi ruang bagi ide siswa.','1. Menyediakan ruang aspirasi siswa. 2. Menguatkan program sosial. 3. Membuat kegiatan yang bermanfaat dan inklusif.'),
(3,'Fajar Ramadhan',NULL,'Menciptakan lingkungan sekolah yang kolaboratif, berprestasi, dan menyenangkan.','1. Mendukung pengembangan bakat siswa. 2. Mengadakan program kebersamaan. 3. Mengembangkan kegiatan teknologi dan kreativitas.');
