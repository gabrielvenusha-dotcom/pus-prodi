<?php
// Sesuaikan dengan MySQL di komputer kamu (XAMPP bawaan: user root, tanpa password).
return [
    'driver'   => getenv('DB_DRIVER') ?: 'mysql',   // 'mysql' (dipakai sebenarnya) atau 'sqlite' (hanya untuk pengujian)
    'host'     => 'localhost',
    'name'     => 'perpus_matkul',
    'user'     => 'root',
    'pass'     => '',
    'sqlite'   => getenv('DB_SQLITE') ?: __DIR__ . '/../database/test.sqlite',
    'app_name' => 'RefPus Prodi',
];
