<?php
declare(strict_types=1);
require __DIR__ . '/inc/bootstrap.php';

$_SESSION = [];
session_destroy();
session_start();
flash('ok', 'Kamu sudah keluar.');
redirect('index.php');
