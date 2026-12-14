<?php
declare(strict_types=1);

/**
 * Definisi 8 modul data. Setiap modul otomatis mendapat fungsi
 * Tambah (Create), Lihat (Read), Ubah (Update), Hapus (Delete)
 * sesuai izin tiap peran di kunci 'perms' (c r u d).
 */
function entities(): array {
    static $E = null;
    if ($E !== null) return $E;

    $both  = ['dosen', 'mahasiswa'];
    $today = date('Y-m-d');

    // ---- aksi cepat peminjaman (khusus admin) ----
    $loanSet = function (string $to, array $extra = [], int $stock = 0) {
        return function (PDO $pdo, array $r) use ($to, $extra, $stock) {
            $pdo->beginTransaction();
            if ($stock < 0) {
                $s = $pdo->prepare('SELECT stock FROM books WHERE id = ?');
                $s->execute([$r['book_id']]);
                if ((int)$s->fetchColumn() < 1) { $pdo->rollBack(); return [false, 'Stok buku habis, tidak bisa disetujui.']; }
            }
            if ($stock !== 0) $pdo->prepare('UPDATE books SET stock = stock + ? WHERE id = ?')->execute([$stock, $r['book_id']]);
            $sets = ['status = ?']; $vals = [$to];
            foreach ($extra as $c => $v) { $sets[] = "$c = ?"; $vals[] = $v; }
            $vals[] = $r['id'];
            $pdo->prepare('UPDATE loans SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
            $pdo->commit();
            return [true, 'Status peminjaman diperbarui menjadi ' . $to . '.'];
        };
    };

    $E = [
        'users' => [
            'title' => 'Pengguna', 'singular' => 'pengguna', 'icon' => 'users', 'table' => 'users',
            'sql' => 'SELECT t.* FROM users t',
            'search' => ['t.name', 't.username', 't.email', 't.identity'], 'order' => 't.id DESC',
            'perms' => ['admin' => 'crud'],
            'can_delete' => fn($r, $u) => (int)$r['id'] !== (int)$u['id'],
            'fields' => [
                ['name' => 'name', 'label' => 'Nama lengkap', 'type' => 'text', 'required' => 1, 'max' => 100],
                ['name' => 'username', 'label' => 'Username', 'type' => 'text', 'required' => 1, 'max' => 30, 'unique' => 1, 'pattern' => '/^[A-Za-z0-9_.]{3,30}$/', 'hint' => '3-30 karakter: huruf, angka, titik, garis bawah.'],
                ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => 1, 'unique' => 1, 'max' => 120],
                ['name' => 'role', 'label' => 'Peran', 'type' => 'select', 'required' => 1, 'options' => ['admin' => 'Admin', 'dosen' => 'Dosen', 'mahasiswa' => 'Mahasiswa']],
                ['name' => 'identity', 'label' => 'NIM / NIP', 'type' => 'text', 'max' => 30],
                ['name' => 'password', 'column' => 'password_hash', 'label' => 'Kata sandi', 'type' => 'password', 'min' => 6, 'hint' => 'Minimal 6 karakter. Saat mengubah, kosongkan jika tidak ingin mengganti.'],
                ['name' => 'active', 'label' => 'Status akun', 'type' => 'select', 'required' => 1, 'options' => ['1' => 'Aktif', '0' => 'Nonaktif'], 'default' => '1'],
            ],
            'list' => [['name', 'Nama'], ['username', 'Username'], ['role', 'Peran', 'badge'], ['identity', 'NIM/NIP'], ['active', 'Status', 'active']],
        ],

        'courses' => [
            'title' => 'Mata Kuliah', 'singular' => 'mata kuliah', 'icon' => 'course', 'table' => 'courses',
            'sql' => 'SELECT t.*, u.name AS lecturer_name FROM courses t LEFT JOIN users u ON u.id = t.lecturer_id',
            'search' => ['t.code', 't.name', 'u.name'], 'order' => 't.code ASC',
            'perms' => ['admin' => 'crud', 'dosen' => 'r', 'mahasiswa' => 'r'],
            'fields' => [
                ['name' => 'code', 'label' => 'Kode', 'type' => 'text', 'required' => 1, 'max' => 20, 'unique' => 1],
                ['name' => 'name', 'label' => 'Nama mata kuliah', 'type' => 'text', 'required' => 1, 'max' => 120],
                ['name' => 'semester', 'label' => 'Semester', 'type' => 'number', 'min' => 1, 'maxv' => 14],
                ['name' => 'sks', 'label' => 'SKS', 'type' => 'number', 'min' => 1, 'maxv' => 8],
                ['name' => 'lecturer_id', 'label' => 'Dosen pengampu', 'type' => 'select', 'ref' => ['table' => 'users', 'value' => 'id', 'label' => 'name', 'where' => "role = 'dosen'"]],
                ['name' => 'spot_url', 'label' => 'Tautan SPOT', 'type' => 'url', 'max' => 255, 'hint' => 'Alamat halaman mata kuliah ini di SPOT.'],
            ],
            'list' => [['code', 'Kode'], ['name', 'Mata kuliah'], ['semester', 'Smt'], ['lecturer_name', 'Dosen'], ['spot_url', 'SPOT', 'link']],
        ],

        'books' => [
            'title' => 'Koleksi Buku', 'singular' => 'buku', 'icon' => 'book', 'table' => 'books',
            'sql' => 'SELECT t.* FROM books t',
            'search' => ['t.title', 't.author', 't.isbn', 't.category'], 'order' => 't.id DESC',
            'perms' => ['admin' => 'crud'],
            'fields' => [
                ['name' => 'isbn', 'label' => 'ISBN', 'type' => 'text', 'max' => 20, 'unique' => 1, 'hint' => 'Isi ISBN lalu klik tombol untuk mengisi data otomatis dari Open Library.', 'id' => 'isbn'],
                ['name' => 'title', 'label' => 'Judul', 'type' => 'text', 'required' => 1, 'max' => 200, 'id' => 'title'],
                ['name' => 'author', 'label' => 'Penulis', 'type' => 'text', 'required' => 1, 'max' => 150, 'id' => 'author'],
                ['name' => 'publisher', 'label' => 'Penerbit', 'type' => 'text', 'max' => 120, 'id' => 'publisher'],
                ['name' => 'year', 'label' => 'Tahun terbit', 'type' => 'number', 'min' => 1000, 'maxv' => 2100, 'id' => 'year'],
                ['name' => 'category', 'label' => 'Kategori', 'type' => 'text', 'max' => 60, 'hint' => 'Contoh: Pemrograman, Basis Data, Jaringan.'],
                ['name' => 'stock', 'label' => 'Stok', 'type' => 'number', 'required' => 1, 'min' => 0, 'maxv' => 9999, 'default' => '1'],
                ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea'],
            ],
            'list' => [['title', 'Judul'], ['author', 'Penulis'], ['category', 'Kategori'], ['year', 'Tahun'], ['stock', 'Stok']],
        ],

        'course_references' => [
            'title' => 'Referensi Matkul', 'singular' => 'referensi', 'icon' => 'link', 'table' => 'course_references',
            'sql' => 'SELECT t.*, c.name AS course_name, c.code AS course_code, b.title AS book_title, u.name AS user_name
                      FROM course_references t JOIN courses c ON c.id = t.course_id JOIN books b ON b.id = t.book_id JOIN users u ON u.id = t.user_id',
            'search' => ['c.name', 'c.code', 'b.title', 'u.name'], 'order' => 'c.code ASC, t.id DESC',
            'perms' => ['admin' => 'crud', 'dosen' => 'crud', 'mahasiswa' => 'r'],
            'own' => 'user_id', 'own_roles' => ['dosen'],
            'fields' => [
                ['name' => 'user_id', 'label' => 'Direkomendasikan oleh', 'type' => 'select', 'required' => 1, 'roles' => ['admin'], 'ref' => ['table' => 'users', 'value' => 'id', 'label' => 'name', 'where' => "role = 'dosen'"]],
                ['name' => 'course_id', 'label' => 'Mata kuliah', 'type' => 'select', 'required' => 1, 'ref' => ['table' => 'courses', 'value' => 'id', 'label' => 'name']],
                ['name' => 'book_id', 'label' => 'Buku', 'type' => 'select', 'required' => 1, 'ref' => ['table' => 'books', 'value' => 'id', 'label' => 'title']],
                ['name' => 'kind', 'label' => 'Jenis', 'type' => 'select', 'required' => 1, 'options' => ['wajib' => 'Wajib', 'tambahan' => 'Tambahan'], 'default' => 'wajib'],
                ['name' => 'note', 'label' => 'Catatan (bab/tugas)', 'type' => 'textarea'],
            ],
            'unique_together' => [['course_id', 'book_id'], 'Buku ini sudah menjadi referensi untuk mata kuliah tersebut.'],
            'list' => [['course_name', 'Mata kuliah'], ['book_title', 'Buku'], ['kind', 'Jenis', 'badge'], ['user_name', 'Oleh'], ['note', 'Catatan', 'trunc']],
        ],

        'loans' => [
            'title' => 'Peminjaman', 'singular' => 'peminjaman', 'icon' => 'swap', 'table' => 'loans',
            'sql' => 'SELECT t.*, u.name AS user_name, b.title AS book_title FROM loans t JOIN users u ON u.id = t.user_id JOIN books b ON b.id = t.book_id',
            'search' => ['u.name', 'b.title'], 'order' => 't.id DESC',
            'perms' => ['admin' => 'crud', 'dosen' => 'crud', 'mahasiswa' => 'crud'],
            'own' => 'user_id', 'own_roles' => $both,
            'defaults' => ['status' => 'diajukan'],
            'can_edit' => fn($r, $u) => $r['status'] === 'diajukan',
            'can_delete' => fn($r, $u) => $r['status'] !== 'dipinjam' && ($u['role'] === 'admin' || $r['status'] === 'diajukan'),
            'fields' => [
                ['name' => 'user_id', 'label' => 'Peminjam', 'type' => 'select', 'required' => 1, 'roles' => ['admin'], 'ref' => ['table' => 'users', 'value' => 'id', 'label' => 'name', 'where' => 'active = 1']],
                ['name' => 'book_id', 'label' => 'Buku', 'type' => 'select', 'required' => 1, 'ref' => ['table' => 'books', 'value' => 'id', 'label' => 'title', 'where' => 'stock > 0'], 'hint' => 'Hanya buku yang stoknya tersedia.'],
                ['name' => 'due_date', 'label' => 'Rencana pengembalian', 'type' => 'date', 'required' => 1, 'min_today' => 1, 'default_fn' => fn() => date('Y-m-d', strtotime('+7 days'))],
                ['name' => 'note', 'label' => 'Catatan', 'type' => 'textarea'],
            ],
            'list' => [['book_title', 'Buku'], ['user_name', 'Peminjam'], ['loan_date', 'Dipinjam', 'date'], ['due_date', 'Batas kembali', 'date'], ['status', 'Status', 'badge']],
            'actions' => [
                ['key' => 'approve', 'label' => 'Setujui', 'class' => 'ok', 'roles' => ['admin'], 'when' => fn($r) => $r['status'] === 'diajukan', 'do' => $loanSet('dipinjam', ['loan_date' => $today], -1)],
                ['key' => 'reject', 'label' => 'Tolak', 'class' => 'bad', 'roles' => ['admin'], 'when' => fn($r) => $r['status'] === 'diajukan', 'do' => $loanSet('ditolak')],
                ['key' => 'return', 'label' => 'Kembalikan', 'class' => 'ok', 'roles' => ['admin'], 'when' => fn($r) => $r['status'] === 'dipinjam', 'do' => $loanSet('dikembalikan', ['return_date' => $today], 1)],
                ['key' => 'extend', 'label' => '+7 hari', 'class' => '', 'roles' => ['admin'], 'when' => fn($r) => $r['status'] === 'dipinjam',
                    'do' => function (PDO $pdo, array $r) {
                        $d = date('Y-m-d', strtotime($r['due_date'] . ' +7 days'));
                        $pdo->prepare('UPDATE loans SET due_date = ? WHERE id = ?')->execute([$d, $r['id']]);
                        return [true, 'Batas pengembalian diperpanjang sampai ' . fmt_date($d) . '.'];
                    }],
            ],
        ],

    ];
    return $E;
}
