<?php
require __DIR__ . '/includes/bootstrap.php';

unset($_SESSION['customer_id']);

// Hanya izinkan redirect ke halaman di situs ini
$next = (string) ($_GET['next'] ?? 'my-tickets.php');
if (!preg_match('/^[a-z\-]+\.php(\?[^\s]*)?$/i', $next)) {
    $next = 'my-tickets.php';
}
flash('info', 'Kamu sudah keluar.');
redirect($next);
