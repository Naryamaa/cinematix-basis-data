<?php
$root = dirname(__DIR__);
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

if (PHP_SAPI === 'cli-server' && str_starts_with($path, '/assets/') && is_file($root . $path)) {
    return false;
}

if ($path === '/admin') {
    header('Location: /admin/', true, 301);
    exit;
}
if ($path === '/') {
    $path = '/index.php';
} elseif ($path === '/admin/') {
    $path = '/admin/index.php';
}

$pages = [
    '/index.php', '/film.php', '/detail-film.php', '/jadwal.php', '/pilih-kursi.php',
    '/konfirmasi.php', '/tiket-saya.php', '/e-tiket.php', '/keluar.php',
    '/admin/index.php', '/admin/masuk.php', '/admin/keluar.php', '/admin/film.php',
    '/admin/studio.php', '/admin/jadwal.php', '/admin/pelanggan.php', '/admin/pemesanan.php',
];

if (!in_array($path, $pages, true)) {
    http_response_code(404);
    echo '<!doctype html><meta charset="utf-8"><body style="font-family:system-ui,sans-serif;padding:40px;text-align:center">'
        . '<h2>Halaman tidak ditemukan</h2><p><a href="/">Kembali ke beranda</a></p></body>';
    exit;
}

require $root . $path;
