<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$qs = trim((string)($_GET['q'] ?? ''));
$cat = trim((string)($_GET['cat'] ?? ''));
$where = ' WHERE 1=1'; $par = [];
if ($qs !== '') { $where .= ' AND (b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ? OR b.publisher LIKE ?)'; array_push($par, "%$qs%", "%$qs%", "%$qs%", "%$qs%"); }
if ($cat !== '') { $where .= ' AND b.category = ?'; $par[] = $cat; }
$total = (int)val('SELECT COUNT(*) FROM books b' . $where, $par);
[$page, $pages, $off] = paginate($total, 9, (int)($_GET['p'] ?? 1));
$books = all('SELECT b.* FROM books b' . $where . " ORDER BY b.title ASC LIMIT 9 OFFSET $off", $par);
$cats = array_column(all("SELECT DISTINCT category FROM books WHERE category IS NOT NULL AND category <> '' ORDER BY category"), 'category');

page_head('Katalog buku', current_user() ? 'app' : 'public', current_user() ? '' : 'katalog');
?>
<div class="pagehead"><div><h1>Katalog buku</h1><p class="sub"><?= $total ?> buku ditemukan</p></div></div>
<form class="card search" method="get">
  <input type="search" name="q" value="<?= e($qs) ?>" placeholder="Cari judul, penulis, ISBN…">
  <select name="cat"><option value="">Semua kategori</option>
    <?php foreach ($cats as $c): ?><option value="<?= e($c) ?>" <?= $cat === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
  </select>
  <button class="btn" type="submit">Cari</button>
  <?php if ($qs !== '' || $cat !== ''): ?><a class="btn ghost" href="<?= e(url('katalog.php')) ?>">Reset</a><?php endif; ?>
</form>
<?php if (!$books): ?><div class="card empty"><p>Tidak ada buku yang cocok.</p></div><?php else: ?>
<div class="cards">
  <?php foreach ($books as $b): ?>
    <a class="bookcard" href="<?= e(url('buku.php?id=' . $b['id'])) ?>">
      <span class="tag"><?= e($b['category'] ?: 'Umum') ?></span>
      <strong><?= e($b['title']) ?></strong>
      <span class="muted"><?= e($b['author']) ?><?= $b['year'] ? ' · ' . (int)$b['year'] : '' ?></span>
      <span class="stock <?= $b['stock'] > 0 ? 'in' : 'out' ?>"><?= $b['stock'] > 0 ? 'Tersedia (' . (int)$b['stock'] . ')' : 'Stok habis' ?></span>
    </a>
  <?php endforeach; ?>
</div>
<?= pager($page, $pages, ['q' => $qs, 'cat' => $cat]) ?>
<?php endif; ?>
<?php page_foot(current_user() ? 'app' : 'public');
