<?php
require __DIR__ . '/includes/bootstrap.php';

unset($_SESSION['customer_id']);

$next = (string) ($_GET['kembali'] ?? 'tiket-saya.php');
if (!preg_match('/^[a-z\-]+\.php(\?[^\s]*)?$/i', $next)) {
    $next = 'tiket-saya.php';
}
flash('info', 'Kamu sudah keluar.');
redirect($next);
