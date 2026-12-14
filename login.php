<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

if (current_user()) redirect('dashboard.php');
$err = '';
$login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $login = trim((string)($_POST['login'] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    $row = one('SELECT * FROM users WHERE username = ? OR email = ?', [$login, $login]);
    if ($row && password_verify($pass, $row['password_hash'])) {
        if (!$row['active']) {
            $err = 'Akun kamu nonaktif. Hubungi admin prodi.';
        } else {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$row['id'];
            flash('ok', 'Selamat datang, ' . $row['name'] . '!');
            $next = (string)($_GET['next'] ?? '');
            redirect(preg_match('#^/[^/\\\\]#', $next) ? $next : 'dashboard.php');
        }
    } else {
        $err = 'Username/email atau kata sandi salah.';
    }
}
page_head('Masuk', 'public');
?>
<div class="authbox card">
  <h1>Masuk</h1>
  <p class="sub">Gunakan akun admin, dosen, atau mahasiswa.</p>
  <?php if ($err): ?><div class="alert a-err"><?= e($err) ?></div><?php endif; ?>
  <form method="post" class="form">
    <?= csrf_field() ?>
    <div class="field"><label for="login">Username atau email</label><input id="login" name="login" value="<?= e($login) ?>" autofocus required></div>
    <div class="field"><label for="password">Kata sandi</label><input id="password" name="password" type="password" required></div>
    <button class="btn block" type="submit">Masuk</button>
  </form>
  <p class="sub center">Belum punya akun? <a href="<?= e(url('register.php')) ?>">Daftar sebagai mahasiswa</a></p>
</div>
<?php page_foot('public');
