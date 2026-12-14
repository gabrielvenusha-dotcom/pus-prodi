<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

if (current_user()) redirect('dashboard.php');
$err = []; $v = ['name' => '', 'username' => '', 'email' => '', 'identity' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    foreach ($v as $k => $_) $v[$k] = trim((string)($_POST[$k] ?? ''));
    $pass = (string)($_POST['password'] ?? '');
    if ($v['name'] === '' || mb_strlen($v['name']) > 100) $err['name'] = 'Nama wajib diisi (maks. 100 karakter).';
    if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $v['username'])) $err['username'] = 'Username 3-30 karakter: huruf, angka, titik, garis bawah.';
    elseif (val('SELECT COUNT(*) FROM users WHERE username = ?', [$v['username']])) $err['username'] = 'Username sudah dipakai.';
    if (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err['email'] = 'Format email tidak valid.';
    elseif (val('SELECT COUNT(*) FROM users WHERE email = ?', [$v['email']])) $err['email'] = 'Email sudah terdaftar.';
    if ($v['identity'] === '' || mb_strlen($v['identity']) > 30) $err['identity'] = 'NIM wajib diisi.';
    if (mb_strlen($pass) < 6) $err['password'] = 'Kata sandi minimal 6 karakter.';
    elseif ($pass !== (string)($_POST['password2'] ?? '')) $err['password'] = 'Konfirmasi kata sandi tidak sama.';
    if (!$err) {
        q('INSERT INTO users (name,username,email,role,identity,password_hash,active,created_at) VALUES (?,?,?,?,?,?,1,?)',
          [$v['name'], $v['username'], $v['email'], 'mahasiswa', $v['identity'], password_hash($pass, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
        flash('ok', 'Pendaftaran berhasil. Silakan masuk.');
        redirect('login.php');
    }
}
page_head('Daftar', 'public');
$fields = ['name' => ['Nama lengkap', 'text'], 'identity' => ['NIM', 'text'], 'username' => ['Username', 'text'], 'email' => ['Email', 'email']];
?>
<div class="authbox card">
  <h1>Daftar akun mahasiswa</h1>
  <p class="sub">Akun dosen dibuatkan oleh admin prodi.</p>
  <form method="post" class="form" novalidate>
    <?= csrf_field() ?>
    <?php foreach ($fields as $n => [$l, $t]): ?>
      <div class="field <?= isset($err[$n]) ? 'has-err' : '' ?>"><label for="<?= $n ?>"><?= $l ?></label>
        <input id="<?= $n ?>" name="<?= $n ?>" type="<?= $t ?>" value="<?= e($v[$n]) ?>" required>
        <?php if (isset($err[$n])): ?><small class="err"><?= e($err[$n]) ?></small><?php endif; ?></div>
    <?php endforeach; ?>
    <div class="field <?= isset($err['password']) ? 'has-err' : '' ?>"><label for="password">Kata sandi</label><input id="password" name="password" type="password" required>
      <?php if (isset($err['password'])): ?><small class="err"><?= e($err['password']) ?></small><?php endif; ?></div>
    <div class="field"><label for="password2">Ulangi kata sandi</label><input id="password2" name="password2" type="password" required></div>
    <button class="btn block" type="submit">Daftar</button>
  </form>
  <p class="sub center">Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Masuk</a></p>
</div>
<?php page_foot('public');
