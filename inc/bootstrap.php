<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
date_default_timezone_set('Asia/Jakarta');

// ---------- Konfigurasi & URL dasar ----------
function cfg(string $k = null) {
    static $c = null;
    $c ??= require __DIR__ . '/config.php';
    return $k === null ? $c : $c[$k];
}
(function () {
    $root = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
    $doc  = rtrim(str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    define('BASE', ($doc !== '' && str_starts_with($root, $doc)) ? rtrim(substr($root, strlen($doc)), '/') : '');
})();
function url(string $p = ''): string { return BASE . '/' . ltrim($p, '/'); }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function redirect(string $p): never { header('Location: ' . (str_starts_with($p, '/') ? $p : url($p))); exit; }

// ---------- Database ----------
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $c = cfg();
    try {
        if ($c['driver'] === 'sqlite') {
            $pdo = new PDO('sqlite:' . $c['sqlite']);
            $pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $pdo = new PDO("mysql:host={$c['host']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass']);
        }
    } catch (PDOException $ex) {
        http_response_code(500);
        exit('<h3>Tidak bisa terhubung ke database.</h3><p>Pastikan MySQL menyala, <code>database/schema.sql</code> sudah diimpor, dan <code>inc/config.php</code> benar.</p>');
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function one(string $sql, array $p = []): ?array { $r = q($sql, $p)->fetch(); return $r ?: null; }
function all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }

// ---------- Sesi, peran, CSRF, flash ----------
function current_user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $id = $_SESSION['uid'] ?? null;
    if (!$id) return $u = null;
    $r = one('SELECT id,name,username,email,role,identity,active FROM users WHERE id = ?', [$id]);
    if (!$r || !$r['active']) { unset($_SESSION['uid']); return $u = null; }
    return $u = $r;
}
function require_login(): array {
    $u = current_user();
    if (!$u) {
        flash('err', 'Silakan masuk terlebih dahulu.');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    return $u;
}
function csrf_token(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(16)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function csrf_verify(): void {
    $tok = (string)($_SESSION['csrf'] ?? '');
    if ($tok === '' || !hash_equals($tok, (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(419);
        exit('Sesi formulir kedaluwarsa. Kembali dan muat ulang halaman.');
    }
}
function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function take_flashes(): array { $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f; }
function forbid(): never { http_response_code(403); page_head('Akses ditolak', current_user() ? 'app' : 'public'); echo '<div class="card empty"><h2>Akses ditolak</h2><p>Peran kamu tidak punya izin untuk halaman ini.</p><a class="btn" href="' . e(url(current_user() ? 'dashboard.php' : 'index.php')) . '">Kembali</a></div>'; page_foot(current_user() ? 'app' : 'public'); exit; }

// ---------- Format ----------
function fmt_date($d): string {
    if (!$d) return '-';
    $m = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime((string)$d);
    return $t ? date('j', $t) . ' ' . $m[(int)date('n', $t)] . ' ' . date('Y', $t) : '-';
}
function badge(string $v): string {
    $map = ['diajukan' => 'warn', 'dipinjam' => 'info', 'dikembalikan' => 'ok', 'ditolak' => 'bad', 'disetujui' => 'ok',
            'admin' => 'bad', 'dosen' => 'info', 'mahasiswa' => 'ok', 'wajib' => 'info', 'tambahan' => 'muted'];
    return '<span class="badge b-' . ($map[$v] ?? 'muted') . '">' . e(ucfirst($v)) . '</span>';
}
function paginate(int $total, int $per, int $page): array {
    $pages = max(1, (int)ceil($total / $per));
    $page = min(max(1, $page), $pages);
    return [$page, $pages, ($page - 1) * $per];
}
function pager(int $page, int $pages, array $params = []): string {
    if ($pages <= 1) return '';
    $out = '<nav class="pager">';
    for ($i = 1; $i <= $pages; $i++) {
        $q = http_build_query(array_merge($params, ['p' => $i]));
        $out .= $i === $page ? "<span class=\"cur\">$i</span>" : '<a href="?' . e($q) . "\">$i</a>";
    }
    return $out . '</nav>';
}

require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/entities.php';
