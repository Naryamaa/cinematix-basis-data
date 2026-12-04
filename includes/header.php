<?php
$pageTitle = $pageTitle ?? 'CineTix';
$activeNav = $activeNav ?? '';
$flashes = take_flashes();
current_customer();
session_save();
$nav = IN_ADMIN
    ? [
        'dashboard' => ['index.php', 'Dasbor'],
        'movies'    => ['film.php', 'Film'],
        'studios'   => ['studio.php', 'Studio'],
        'showtimes' => ['jadwal.php', 'Jadwal'],
        'customers' => ['pelanggan.php', 'Pelanggan'],
        'bookings'  => ['pemesanan.php', 'Pemesanan'],
    ]
    : [
        'movies'    => ['film.php', 'Film'],
        'showtimes' => ['jadwal.php', 'Jadwal'],
        'tickets'   => ['tiket-saya.php', 'Tiket Saya'],
    ];
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> · CineTix<?= IN_ADMIN ? ' Admin' : '' ?></title>
  <link rel="stylesheet" href="<?= url('assets/style.css') ?>">
</head>
<body class="<?= IN_ADMIN ? 'is-admin' : '' ?>">
<header class="topbar">
  <div class="container topbar-inner">
    <a class="brand" href="<?= IN_ADMIN ? 'index.php' : url('index.php') ?>">
      <span class="brand-icon">🎬</span><span>CineTix<span class="dot">.</span></span>
      <?php if (IN_ADMIN): ?><span class="brand-tag">Admin</span><?php endif; ?>
    </a>
    <nav class="nav">
      <?php if (IN_ADMIN && !is_admin()): ?>
        <a href="<?= url('index.php') ?>">← Kembali ke situs</a>
      <?php else: ?>
        <?php foreach ($nav as $key => [$href, $label]): ?>
          <a href="<?= e($href) ?>" class="<?= $activeNav === $key ? 'active' : '' ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
        <?php if (IN_ADMIN): ?>
          <a href="<?= url('index.php') ?>" target="_blank">Lihat situs ↗</a>
          <form method="post" action="keluar.php" class="inline"><?= csrf_field() ?><button class="link-btn">Keluar</button></form>
        <?php elseif (current_customer()): ?>
          <span class="nav-user" title="<?= e(current_customer()['email']) ?>">👤 <?= e(strtok(current_customer()['full_name'], ' ')) ?></span>
        <?php endif; ?>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container page">
<?php foreach ($flashes as $f): ?>
  <div class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></div>
<?php endforeach; ?>
