-- RefPus Prodi: Sistem Informasi Referensi Perpustakaan Berbasis Mata Kuliah
-- Impor file ini lewat phpMyAdmin (tab Import) atau: mysql -u root < database/schema.sql

CREATE DATABASE IF NOT EXISTS perpus_matkul CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE perpus_matkul;

DROP TABLE IF EXISTS loans;
DROP TABLE IF EXISTS course_references;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS books;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  username VARCHAR(30) NOT NULL UNIQUE,
  email VARCHAR(120) NOT NULL UNIQUE,
  role ENUM('admin','dosen','mahasiswa') NOT NULL DEFAULT 'mahasiswa',
  identity VARCHAR(30) NULL,
  password_hash VARCHAR(255) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE books (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  author VARCHAR(150) NOT NULL,
  publisher VARCHAR(120) NULL,
  year SMALLINT NULL,
  isbn VARCHAR(20) NULL UNIQUE,
  category VARCHAR(60) NULL,
  stock INT NOT NULL DEFAULT 1,
  description TEXT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE courses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  semester TINYINT NULL,
  sks TINYINT NULL,
  lecturer_id INT UNSIGNED NULL,
  spot_url VARCHAR(255) NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_courses_lecturer FOREIGN KEY (lecturer_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE course_references (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  course_id INT UNSIGNED NOT NULL,
  book_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  kind VARCHAR(20) NOT NULL DEFAULT 'wajib',
  note TEXT NULL,
  created_at DATETIME NOT NULL,
  UNIQUE (course_id, book_id),
  CONSTRAINT fk_ref_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  CONSTRAINT fk_ref_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
  CONSTRAINT fk_ref_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE loans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  book_id INT UNSIGNED NOT NULL,
  loan_date DATE NULL,
  due_date DATE NOT NULL,
  return_date DATE NULL,
  status ENUM('diajukan','dipinjam','dikembalikan','ditolak') NOT NULL DEFAULT 'diajukan',
  note TEXT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_loans_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_loans_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ===== DATA CONTOH (hapus kalau tidak perlu) =====
-- Akun: admin / admin123, dosen1 / dosen123, dosen2 / dosen123, mhs1 / mhs12345, mhs2 / mhs12345
INSERT INTO users (id,name,username,email,role,identity,password_hash,active,created_at) VALUES
(1,'Admin Prodi','admin','admin@prodi.test','admin','-','$2y$10$wWGFHIKL27LN6/IGeymj.OaRin1L1IsddgwbtC7GE8KZaHgkrmx0e',1,'2026-12-01 08:00:00'),
(2,'Dosen Contoh Satu','dosen1','dosen1@prodi.test','dosen','197001012000','$2y$10$FS4aocIZjJtLPgAOuMprIev3Qf1v/aQVtIhttFZiHQHZg1EsWOzFS',1,'2026-12-01 08:00:00'),
(3,'Dosen Contoh Dua','dosen2','dosen2@prodi.test','dosen','198002022005','$2y$10$FS4aocIZjJtLPgAOuMprIev3Qf1v/aQVtIhttFZiHQHZg1EsWOzFS',1,'2026-12-01 08:00:00'),
(4,'Mahasiswa Contoh Satu','mhs1','mhs1@prodi.test','mahasiswa','2511001','$2y$10$wpMpfRvnEdS6Hzo44Depp.4ISlRW0b/SN31FEGrc0WOu1.vNFpUp.',1,'2026-12-01 08:00:00'),
(5,'Mahasiswa Contoh Dua','mhs2','mhs2@prodi.test','mahasiswa','2511002','$2y$10$wpMpfRvnEdS6Hzo44Depp.4ISlRW0b/SN31FEGrc0WOu1.vNFpUp.',1,'2026-12-01 08:00:00');

INSERT INTO books (id,title,author,publisher,year,isbn,category,stock,description,created_at) VALUES
(1,'Learning PHP, MySQL & JavaScript','Robin Nixon','O''Reilly Media',2018,'9781491978917','Pemrograman',3,'Pengantar membangun web dinamis dengan PHP, MySQL, dan JavaScript.','2026-12-01 08:00:00'),
(2,'Eloquent JavaScript','Marijn Haverbeke','No Starch Press',2018,'9781593279509','Pemrograman',2,'Pengantar JavaScript modern.','2026-12-01 08:00:00'),
(3,'Clean Code','Robert C. Martin','Prentice Hall',2008,'9780132350884','Pemrograman',2,'Panduan menulis kode yang bersih dan mudah dirawat.','2026-12-01 08:00:00'),
(4,'Database System Concepts','Silberschatz, Korth, Sudarshan','McGraw-Hill',2010,'9780078022159','Basis Data',2,'Konsep dasar sistem basis data.','2026-12-01 08:00:00'),
(5,'Computer Networking: A Top-Down Approach','Kurose, Ross','Pearson',2016,'9780133594140','Jaringan',1,'Jaringan komputer dengan pendekatan dari lapisan aplikasi.','2026-12-01 08:00:00'),
(6,'Introduction to Algorithms','Cormen, Leiserson, Rivest, Stein','MIT Press',2009,'9780262033848','Algoritma',2,'Referensi algoritma dan analisisnya.','2026-12-01 08:00:00'),
(7,'Pemrograman Web dengan PHP','Penulis Contoh','Penerbit Contoh',2020,NULL,'Pemrograman',4,'Data contoh buku lokal.','2026-12-01 08:00:00'),
(8,'Dasar-Dasar Pembelajaran Komputer','Penulis Contoh','Penerbit Contoh',2019,NULL,'Pendidikan',2,'Data contoh buku lokal.','2026-12-01 08:00:00');

INSERT INTO courses (id,code,name,semester,sks,lecturer_id,spot_url,created_at) VALUES
(1,'IK101','Pemrograman Internet',5,3,2,'https://spot.upi.edu/','2026-12-01 08:00:00'),
(2,'IK102','Basis Data',3,3,3,'https://spot.upi.edu/','2026-12-01 08:00:00'),
(3,'IK103','Jaringan Komputer',4,3,3,'https://spot.upi.edu/','2026-12-01 08:00:00'),
(4,'IK104','Algoritma dan Pemrograman',1,3,2,'https://spot.upi.edu/','2026-12-01 08:00:00');

INSERT INTO course_references (course_id,book_id,user_id,kind,note,created_at) VALUES
(1,1,2,'wajib','Bab PHP dan MySQL untuk tugas besar.','2026-12-02 09:00:00'),
(1,2,2,'tambahan','Untuk bagian JavaScript.','2026-12-02 09:00:00'),
(2,4,3,'wajib','Bab ERD dan normalisasi.','2026-12-02 09:00:00'),
(3,5,3,'wajib',NULL,'2026-12-02 09:00:00'),
(4,6,2,'tambahan','Referensi lanjutan.','2026-12-02 09:00:00');

INSERT INTO loans (user_id,book_id,loan_date,due_date,return_date,status,note,created_at) VALUES
(4,1,'2026-12-03','2026-12-10',NULL,'dipinjam','Untuk tugas besar','2026-12-03 10:00:00'),
(5,4,NULL,'2026-12-20',NULL,'diajukan',NULL,'2026-12-12 10:00:00');

