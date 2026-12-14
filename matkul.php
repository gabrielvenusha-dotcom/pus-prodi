<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$u = current_user();
$layout = $u ? 'app' : 'public';
$id = (int)($_GET['id'] ?? 0);

if ($id) {
    $c = one('SELECT c.*, u.name AS lecturer FROM courses c LEFT JOIN users u ON u.id = c.lecturer_id WHERE c.id = ?', [$id]);
    if (!$c) { http_response_code(404); page_head('Tidak ditemukan', $layout); echo '<div class="card empty"><h2>Mata kuliah tidak ditemukan</h2></div>'; page_foot($layout); exit; }
    $refs = $u ? all('SELECT r.kind, r.note, b.id AS bid, b.title, b.author, b.stock, d.name AS by_name
                      FROM course_references r JOIN books b ON b.id = r.book_id JOIN users d ON d.id = r.user_id
                      WHERE r.course_id = ? ORDER BY r.kind ASC, b.title ASC', [$id]) : [];
    page_head($c['name'], $layout, $u ? '' : 'matkul');
    ?>
    <div class="pagehead"><a class="btn ghost sm" href="<?= e(url('matkul.php')) ?>">← Semua mata kuliah</a></div>
    <div class="card info">
      <span class="tag"><?= e($c['code']) ?></span>
      <h1><?= e($c['name']) ?></h1>
      <p class="muted">Semester <?= e($c['semester'] ?: '-') ?> · <?= e($c['sks'] ?: '-') ?> SKS · Dosen: <?= e($c['lecturer'] ?: '-') ?></p>
      <?php if ($c['spot_url']): ?><p><a class="btn ghost sm" href="<?= e($c['spot_url']) ?>" target="_blank" rel="noopener">Buka di SPOT ↗</a></p><?php endif; ?>
    </div>
    <h2>Buku referensi</h2>
    <?php if (!$u): ?>
      <div class="card empty"><p>Masuk untuk melihat daftar buku referensi mata kuliah ini.</p><a class="btn" href="<?= e(url('login.php')) ?>">Masuk</a></div>
    <?php elseif (!$refs): ?>
      <div class="card empty"><p>Belum ada buku referensi untuk mata kuliah ini.</p></div>
    <?php else: ?>
      <div class="card tablewrap"><table><thead><tr><th>Buku</th><th>Jenis</th><th>Catatan dosen</th><th>Stok</th></tr></thead><tbody>
        <?php foreach ($refs as $r): ?><tr>
          <td><a href="<?= e(url('buku.php?id=' . $r['bid'])) ?>"><strong><?= e($r['title']) ?></strong></a><br><span class="muted"><?= e($r['author']) ?></span></td>
          <td><?= badge($r['kind']) ?></td><td><?= e($r['note'] ?: '-') ?></td>
          <td><span class="stock <?= $r['stock'] > 0 ? 'in' : 'out' ?>"><?= $r['stock'] > 0 ? (int)$r['stock'] : 'Habis' ?></span></td></tr><?php endforeach; ?>
      </tbody></table></div>
    <?php endif;
    page_foot($layout);
    exit;
}

$courses = all('SELECT c.*, u.name AS lecturer, (SELECT COUNT(*) FROM course_references r WHERE r.course_id = c.id) AS refs
                FROM courses c LEFT JOIN users u ON u.id = c.lecturer_id ORDER BY c.code');
page_head('Mata kuliah', $layout, $u ? '' : 'matkul');
?>
<div class="pagehead"><div><h1>Mata kuliah</h1><p class="sub">Pilih mata kuliah untuk melihat buku referensinya.</p></div></div>
<div class="cards">
  <?php foreach ($courses as $c): ?>
    <a class="bookcard" href="<?= e(url('matkul.php?id=' . $c['id'])) ?>">
      <span class="tag"><?= e($c['code']) ?></span>
      <strong><?= e($c['name']) ?></strong>
      <span class="muted"><?= e($c['lecturer'] ?: 'Dosen belum ditentukan') ?></span>
      <span class="muted"><?= (int)$c['refs'] ?> buku referensi</span>
    </a>
  <?php endforeach; ?>
</div>
<?php page_foot($layout);
