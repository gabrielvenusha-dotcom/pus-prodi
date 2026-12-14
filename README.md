# RefPus Prodi
Sistem Informasi Referensi Perpustakaan Berbasis Mata Kuliah (Tugas Besar Pemrograman Internet).

PHP 8 + MySQL (PDO), tanpa framework dan tanpa library tambahan.

## Cara menjalankan (XAMPP)
1. Salin folder `perpus` ke `C:\xampp\htdocs\`.
2. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka `http://localhost/phpmyadmin` → tab **Import** → pilih `database/schema.sql` → **Go**.
   (Ini membuat database `perpus_matkul`, tabel, dan data contoh.)
4. Cek `inc/config.php`. Bawaan XAMPP (user `root`, tanpa password) sudah cocok.
5. Buka `http://localhost/perpus/`.

## Akun contoh
| Peran | Username | Kata sandi |
|---|---|---|
| Admin | admin | admin123 |
| Dosen | dosen1 / dosen2 | dosen123 |
| Mahasiswa | mhs1 / mhs2 | mhs12345 |

Guest = pengunjung tanpa login. Mahasiswa bisa mendaftar sendiri lewat halaman **Daftar**.

## Peran dan halaman
| Peran | Yang bisa dilakukan |
|---|---|
| Guest | Beranda, katalog, detail buku, daftar mata kuliah |
| Mahasiswa | Dashboard sendiri, lihat referensi per matkul, ajukan/ubah/batalkan peminjaman |
| Dosen | Dashboard matkul yang diampu, CRUD referensi matkul (milik sendiri), peminjaman |
| Admin | CRUD semua data, setujui/tolak peminjaman, kembalikan buku, perpanjang |

## 5 jenis data x 4 fungsi (Tambah, Lihat, Ubah, Hapus) = 20 fungsi CRUD
1. Pengguna
2. Mata Kuliah
3. Koleksi Buku
4. Referensi Matkul (buku yang direkomendasikan dosen untuk sebuah mata kuliah)
5. Peminjaman

Semua ditangani satu mesin CRUD (`modul.php`) yang dikonfigurasi di `inc/entities.php`,
jadi menambah modul baru cukup menambah satu blok konfigurasi.

## API eksternal (nilai tambah)
Open Library: sampul buku di halaman detail (dari ISBN) dan tombol **Isi otomatis** di form tambah buku admin.
Membutuhkan internet. Kalau gagal, tampilan jatuh ke ikon buku dan form diisi manual.

## Struktur
```
index.php katalog.php buku.php matkul.php   halaman publik (guest)
login.php register.php logout.php           autentikasi
dashboard.php                               dashboard berbeda per peran
modul.php                                   mesin CRUD (daftar, tambah, ubah, hapus, aksi)
inc/                                        config, database, sesi, tata letak, definisi modul
assets/                                     style.css, app.js
database/schema.sql                         skema + data contoh
```

## Keamanan yang sudah diterapkan
Kata sandi di-hash (`password_hash`), query memakai prepared statement, semua keluaran di-escape,
token CSRF di setiap form POST, pembatasan akses per peran dan per pemilik data di sisi server.

## Catatan
- Tautan SPOT pada data contoh hanya contoh (`https://spot.upi.edu/`). Ganti lewat menu Mata Kuliah.
- Integrasi ke SPOT hanya berupa tautan, sesuai proposal.
