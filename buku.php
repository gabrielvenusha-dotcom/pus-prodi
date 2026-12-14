<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$b = one('SELECT * FROM books WHERE id = ?', [(int)($_GET['id'] ?? 0)]);
if (!$b) { http_response_code(404); page_head('Buku tidak ditemukan'); echo '<div class="card empty"><h2>Buku tidak ditemukan</h2><a class="btn" href="' . e(url('katalog.php')) . '">Ke katalog</a></div>'; page_foot(); exit; }
$u = current_user();
$layout = $u ? 'app' : 'public';
$refs = all('SELECT r.kind, r.note, c.id AS cid, c.code, c.name FROM course_references r JOIN courses c ON c.id = r.course_id WHERE r.book_id = ? ORDER BY c.code', [$b['id']]);

page_head($b['title'], $layout, $u ? '' : 'katalog');
?>
<div class="pagehead"><a class="btn ghost sm" href="<?= e(url('katalog.php')) ?>">← Katalog</a></div>
<div class="detail">
  <div class="cover">
    <?php if ($b['isbn']): ?><img src="https://covers.openlibrary.org/b/isbn/<?= e(preg_replace('/[^0-9Xx]/', '', $b['isbn'])) ?>-M.jpg?default=false" alt="Sampul <?= e($b['title']) ?>" onerror="this.parentNode.classList.add('nocover');this.remove()"><?php endif; ?>
    <span class="ph"><?= icon('book') ?></span>
  </div>
  <div class="card info">
    <span class="tag"><?= e($b['category'] ?: 'Umum') ?></span>
    <h1><?= e($b['title']) ?></h1>
    <p class="muted"><?= e($b['author']) ?></p>
    <dl>
      <dt>Penerbit</dt><dd><?= e($b['publisher'] ?: '-') ?></dd>
      <dt>Tahun</dt><dd><?= e($b['year'] ?: '-') ?></dd>
      <dt>ISBN</dt><dd><?= e($b['isbn'] ?: '-') ?></dd>
      <dt>Stok</dt><dd><span class="stock <?= $b['stock'] > 0 ? 'in' : 'out' ?>"><?= $b['stock'] > 0 ? (int)$b['stock'] . ' tersedia' : 'Habis' ?></span></dd>
    </dl>
    <?php if ($b['description']): ?><p><?= nl2br(e($b['description'])) ?></p><?php endif; ?>
    <div class="actions">
      <?php if ($u && in_array($u['role'], ['dosen', 'mahasiswa', 'admin'], true) && $b['stock'] > 0): ?>
        <a class="btn" href="<?= e(url('modul.php?e=loans&a=new&book_id=' . $b['id'])) ?>">Ajukan peminjaman</a>
      <?php elseif (!$u): ?>
        <a class="btn" href="<?= e(url('login.php')) ?>">Masuk untuk meminjam</a>
      <?php endif; ?>
    </div>
  </div>
</div>
<h2>Dipakai di mata kuliah</h2>
<?php if (!$u): ?>
  <div class="card empty"><p>Masuk untuk melihat mata kuliah yang memakai buku ini.</p></div>
<?php elseif (!$refs): ?>
  <div class="card empty"><p>Belum ada dosen yang menjadikan buku ini referensi.</p></div>
<?php else: ?>
  <div class="card tablewrap"><table><thead><tr><th>Mata kuliah</th><th>Jenis</th><th>Catatan</th></tr></thead><tbody>
    <?php foreach ($refs as $r): ?><tr>
      <td><a href="<?= e(url('matkul.php?id=' . $r['cid'])) ?>"><?= e($r['code'] . ' · ' . $r['name']) ?></a></td>
      <td><?= badge($r['kind']) ?></td><td><?= e($r['note'] ?: '-') ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
<?php page_foot($layout);
