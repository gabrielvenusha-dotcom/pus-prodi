<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$stats = [
    'Buku' => (int)val('SELECT COUNT(*) FROM books'),
    'Mata kuliah' => (int)val('SELECT COUNT(*) FROM courses'),
    'Referensi' => (int)val('SELECT COUNT(*) FROM course_references'),
];
$latest = all('SELECT id, title, author, category FROM books ORDER BY id DESC LIMIT 6');

page_head('Beranda', 'public', 'home');
?>
<section class="hero">
  <div>
    <h1>Referensi perpustakaan, langsung per mata kuliah.</h1>
    <p>Dosen merekomendasikan buku untuk tiap mata kuliah dan tugas. Mahasiswa mencari, melihat, dan mengajukan peminjamannya dari satu tempat, lengkap dengan tautan ke SPOT.</p>
    <form action="<?= e(url('katalog.php')) ?>" method="get" class="herosearch">
      <input type="search" name="q" placeholder="Cari judul, penulis, atau ISBN…">
      <button class="btn" type="submit">Cari buku</button>
    </form>
  </div>
  <div class="stats">
    <?php foreach ($stats as $l => $n): ?><div><strong><?= $n ?></strong><span><?= e($l) ?></span></div><?php endforeach; ?>
  </div>
</section>

<section>
  <h2>Buku terbaru</h2>
  <div class="cards">
    <?php foreach ($latest as $b): ?>
      <a class="bookcard" href="<?= e(url('buku.php?id=' . $b['id'])) ?>">
        <span class="tag"><?= e($b['category'] ?: 'Umum') ?></span>
        <strong><?= e($b['title']) ?></strong>
        <span class="muted"><?= e($b['author']) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
  <p><a href="<?= e(url('katalog.php')) ?>">Lihat seluruh katalog →</a></p>
</section>
<?php page_foot('public');
