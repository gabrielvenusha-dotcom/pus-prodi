<?php
declare(strict_types=1);

function icon(string $n): string {
    $p = [
        'home'   => '<path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
        'users'  => '<circle cx="9" cy="8" r="4"/><path d="M2 21v-1a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6v1"/><path d="M17 4a4 4 0 0 1 0 8M22 21v-1a6 6 0 0 0-4-5.6"/>',
        'book'   => '<path d="M4 4h12a4 4 0 0 1 4 4v13H8a4 4 0 0 1-4-4z"/><path d="M4 17a4 4 0 0 1 4-4h12"/>',
        'course' => '<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/>',
        'tag'    => '<path d="M3 12V3h9l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'link'   => '<path d="M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1"/><path d="M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1"/>',
        'swap'   => '<path d="M7 4L3 8l4 4M3 8h14M17 20l4-4-4-4M21 16H7"/>',
        'inbox'  => '<path d="M3 13l3-8h12l3 8v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1z"/><path d="M3 13h5l1 3h6l1-3h5"/>',
        'bell'   => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8"/><path d="M10 21a2 2 0 0 0 4 0"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="M21 21l-4-4"/>',
        'logout' => '<path d="M9 21H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h4M16 17l5-5-5-5M21 12H9"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
    ];
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

function page_head(string $title, string $layout = 'public', string $active = ''): void {
    $u = current_user();
    $app = cfg('app_name');
    ?><!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | <?= e($app) ?></title>
<link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
</head>
<body class="<?= $layout === 'app' ? 'is-app' : 'is-public' ?>">
<?php if ($layout === 'app' && $u): ?>
<input type="checkbox" id="navtoggle" class="navtoggle">
<aside class="side">
  <a class="brand" href="<?= e(url('dashboard.php')) ?>"><span class="logo"><?= icon('book') ?></span><?= e($app) ?></a>
  <nav>
    <a href="<?= e(url('dashboard.php')) ?>" class="<?= $active === 'dashboard' ? 'on' : '' ?>"><?= icon('home') ?>Dashboard</a>
    <?php foreach (entities() as $k => $E): if (empty($E['perms'][$u['role']])) continue; ?>
      <a href="<?= e(url('modul.php?e=' . $k)) ?>" class="<?= $active === $k ? 'on' : '' ?>"><?= icon($E['icon']) ?><?= e($E['title']) ?></a>
    <?php endforeach; ?>
    <hr>
    <a href="<?= e(url('katalog.php')) ?>"><?= icon('search') ?>Katalog buku</a>
    <a href="<?= e(url('matkul.php')) ?>"><?= icon('course') ?>Referensi per matkul</a>
  </nav>
</aside>
<div class="main">
  <header class="top">
    <label for="navtoggle" class="burger" aria-label="Menu">☰</label>
    <div class="grow"></div>
    <div class="me"><strong><?= e($u['name']) ?></strong><?= badge($u['role']) ?></div>
    <a class="btn ghost sm" href="<?= e(url('logout.php')) ?>"><?= icon('logout') ?>Keluar</a>
  </header>
  <main class="content">
<?php else: ?>
<header class="pub">
  <div class="wrap">
    <a class="brand" href="<?= e(url('index.php')) ?>"><span class="logo"><?= icon('book') ?></span><?= e($app) ?></a>
    <nav>
      <a href="<?= e(url('index.php')) ?>" class="<?= $active === 'home' ? 'on' : '' ?>">Beranda</a>
      <a href="<?= e(url('katalog.php')) ?>" class="<?= $active === 'katalog' ? 'on' : '' ?>">Katalog</a>
      <a href="<?= e(url('matkul.php')) ?>" class="<?= $active === 'matkul' ? 'on' : '' ?>">Mata Kuliah</a>
      <?php if ($u): ?>
        <a class="btn sm" href="<?= e(url('dashboard.php')) ?>">Dashboard</a>
      <?php else: ?>
        <a class="btn ghost sm" href="<?= e(url('login.php')) ?>">Masuk</a>
        <a class="btn sm" href="<?= e(url('register.php')) ?>">Daftar</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="wrap content">
<?php endif;
    foreach (take_flashes() as [$t, $m]) {
        echo '<div class="alert a-' . e($t) . '">' . e($m) . '</div>';
    }
}

function page_foot(string $layout = 'public'): void {
    if ($layout === 'app') {
        echo '</main></div>';
    } else {
        echo '</main><footer class="pubfoot"><div class="wrap">' . e(cfg('app_name')) . ' &middot; Sistem informasi referensi perpustakaan berbasis mata kuliah</div></footer>';
    }
    echo '<script src="' . e(url('assets/app.js')) . '"></script></body></html>';
}
