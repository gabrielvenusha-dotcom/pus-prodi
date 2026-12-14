<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$u = require_login();
$role = $u['role'];
$uid = $u['id'];

function stat_card(string $label, $n, string $href = '', string $hint = ''): string {
    $h = '<div class="stat"><span>' . e($label) . '</span><strong>' . e($n) . '</strong>' . ($hint ? '<small>' . e($hint) . '</small>' : '') . '</div>';
    return $href ? '<a href="' . e(url($href)) . '">' . $h . '</a>' : $h;
}

page_head('Dashboard', 'app', 'dashboard');
echo '<div class="pagehead"><div><h1>Halo, ' . e(explode(' ', $u['name'])[0]) . '</h1><p class="sub">Ringkasan akun ' . e($role) . ' kamu.</p></div></div>';

if ($role === 'admin') {
    echo '<div class="stats4">';
    echo stat_card('Pengguna', val('SELECT COUNT(*) FROM users'), 'modul.php?e=users');
    echo stat_card('Buku', val('SELECT COUNT(*) FROM books'), 'modul.php?e=books');
    echo stat_card('Menunggu persetujuan pinjam', val("SELECT COUNT(*) FROM loans WHERE status='diajukan'"), 'modul.php?e=loans');
    echo stat_card('Pinjaman aktif', val("SELECT COUNT(*) FROM loans WHERE status='dipinjam'"), 'modul.php?e=loans');
    echo '</div>';
    $pend = all("SELECT l.id, u.name, b.title, l.due_date FROM loans l JOIN users u ON u.id=l.user_id JOIN books b ON b.id=l.book_id WHERE l.status='diajukan' ORDER BY l.id DESC LIMIT 5");
    $late = all("SELECT u.name, b.title, l.due_date FROM loans l JOIN users u ON u.id=l.user_id JOIN books b ON b.id=l.book_id WHERE l.status='dipinjam' AND l.due_date < ? ORDER BY l.due_date", [date('Y-m-d')]);
    ?>
    <div class="grid2">
      <section class="card pad"><h2>Pengajuan pinjam terbaru</h2>
        <?php if (!$pend): ?><p class="muted">Tidak ada pengajuan.</p><?php endif; ?>
        <ul class="list"><?php foreach ($pend as $p): ?><li><strong><?= e($p['title']) ?></strong><span class="muted"><?= e($p['name']) ?> · sampai <?= e(fmt_date($p['due_date'])) ?></span></li><?php endforeach; ?></ul>
        <a href="<?= e(url('modul.php?e=loans')) ?>">Kelola peminjaman →</a></section>
      <section class="card pad"><h2>Terlambat dikembalikan</h2>
        <?php if (!$late): ?><p class="muted">Tidak ada keterlambatan.</p><?php endif; ?>
        <ul class="list"><?php foreach ($late as $p): ?><li><strong><?= e($p['title']) ?></strong><span class="muted"><?= e($p['name']) ?> · batas <?= e(fmt_date($p['due_date'])) ?></span></li><?php endforeach; ?></ul></section>
    </div>
    <?php
} elseif ($role === 'dosen') {
    echo '<div class="stats4">';
    echo stat_card('Mata kuliah diampu', val('SELECT COUNT(*) FROM courses WHERE lecturer_id = ?', [$uid]), 'modul.php?e=courses');
    echo stat_card('Referensi saya', val('SELECT COUNT(*) FROM course_references WHERE user_id = ?', [$uid]), 'modul.php?e=course_references');
    echo stat_card('Pinjaman aktif', val("SELECT COUNT(*) FROM loans WHERE user_id = ? AND status='dipinjam'", [$uid]), 'modul.php?e=loans');
    echo '</div>';
    $mine = all('SELECT c.id, c.code, c.name, c.spot_url, (SELECT COUNT(*) FROM course_references r WHERE r.course_id = c.id) AS refs FROM courses c WHERE c.lecturer_id = ? ORDER BY c.code', [$uid]);
    ?>
    <section class="card pad"><h2>Mata kuliah yang kamu ampu</h2>
      <?php if (!$mine): ?><p class="muted">Belum ada mata kuliah yang dikaitkan dengan akun kamu. Minta admin mengaturnya.</p><?php endif; ?>
      <ul class="list"><?php foreach ($mine as $c): ?>
        <li><span><strong><?= e($c['code'] . ' · ' . $c['name']) ?></strong><span class="muted"> · <?= (int)$c['refs'] ?> referensi</span></span>
          <span><a href="<?= e(url('modul.php?e=course_references&a=new&course_id=' . $c['id'])) ?>">+ Tambah referensi</a><?= $c['spot_url'] ? ' · <a href="' . e($c['spot_url']) . '" target="_blank" rel="noopener">SPOT ↗</a>' : '' ?></span></li>
      <?php endforeach; ?></ul></section>
    <?php
} else {
    $act = all("SELECT l.id, b.title, l.due_date, l.status FROM loans l JOIN books b ON b.id=l.book_id WHERE l.user_id = ? AND l.status IN ('diajukan','dipinjam') ORDER BY l.due_date", [$uid]);
    echo '<div class="stats4">';
    echo stat_card('Pinjaman aktif', val("SELECT COUNT(*) FROM loans WHERE user_id = ? AND status='dipinjam'", [$uid]), 'modul.php?e=loans');
    echo stat_card('Menunggu persetujuan', val("SELECT COUNT(*) FROM loans WHERE user_id = ? AND status='diajukan'", [$uid]), 'modul.php?e=loans');
    echo stat_card('Mata kuliah', val('SELECT COUNT(*) FROM courses'), 'matkul.php');
    echo '</div>';
    ?>
    <section class="card pad"><h2>Peminjaman kamu</h2>
      <?php if (!$act): ?><p class="muted">Belum ada peminjaman. <a href="<?= e(url('katalog.php')) ?>">Cari buku di katalog →</a></p><?php endif; ?>
      <ul class="list"><?php foreach ($act as $a): $late = $a['status'] === 'dipinjam' && $a['due_date'] < date('Y-m-d'); ?>
        <li><strong><?= e($a['title']) ?></strong><span><?= badge($a['status']) ?> <span class="<?= $late ? 'late' : 'muted' ?>">batas <?= e(fmt_date($a['due_date'])) ?><?= $late ? ' (terlambat)' : '' ?></span></span></li>
      <?php endforeach; ?></ul></section>
    <?php
}
?>
<?php page_foot('app');
