<?php
define('IN_ADMIN', true);
require __DIR__ . '/../includes/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
unset($_SESSION['is_admin']);
flash('info', 'Kamu sudah keluar dari panel admin.');
redirect('masuk.php');
