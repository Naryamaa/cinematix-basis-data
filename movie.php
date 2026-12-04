<?php
require __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$movie = q('SELECT * FROM movies WHERE movie_id = ?', [$id])->fetch();
if (!$movie) {
    flash('error', 'Film tidak ditemukan.');
    redirect('movies.php');
}

// Jadwal tayang yang akan datang untuk film ini
$showtimes = [];
if ($movie['is_showing']) {
    $showtimes = q(
        'SELECT s.*, st.studio_name, st.studio_type, st.capacity, ' . SOLD_SUBQUERY . ' AS sold
         FROM showtimes s
         JOIN studios st ON st.studio_id = s.studio_id
         WHERE s.movie_id = ? AND s.starts_at > now_wib()
         ORDER BY s.starts_at',
        [$id]
    )->fetchAll();
}
$byDate = [];
foreach ($showtimes as $s) {
    $byDate[substr($s['starts_at'], 0, 10)][] = $s;
}

$pageTitle = $movie['title'];
$activeNav = 'movies';
require __DIR__ . '/includes/header.php';
?>
<div class="breadcrumb"><a href="index.php">Beranda</a> / <a href="movies.php">Film</a> / <?= e($movie['title']) ?></div>

<div class="detail">
  <?= poster_html($movie) ?>
  <div>
    <p class="eyebrow"><?= $movie['is_showing'] ? 'Sedang tayang' : 'Tidak sedang tayang' ?></p>
    <h1><?= e($movie['title']) ?></h1>

    <div class="facts">
      <div class="fact"><div class="label">Genre</div><div class="value"><?= e($movie['genre']) ?></div></div>
      <div class="fact"><div class="label">Durasi</div><div class="value"><?= (int) $movie['duration_min'] ?> menit</div></div>
      <div class="fact"><div class="label">Rating usia</div><div class="value"><?= e($movie['rating_age']) ?></div></div>
      <div class="fact"><div class="label">Rilis</div><div class="value"><?= fmt_date($movie['release_date'], false) ?></div></div>
    </div>

    <h2 id="jadwal">Jadwal Tayang</h2>
    <?php if (!$movie['is_showing']): ?>
      <div class="card empty"><p>Film ini sedang tidak tayang.</p><a class="btn" href="index.php">Lihat film yang sedang tayang</a></div>
    <?php elseif (!$byDate): ?>
      <div class="card empty"><p>Belum ada jadwal tayang untuk film ini.</p><a class="btn" href="showtimes.php">Lihat semua jadwal</a></div>
    <?php else: ?>
      <?php foreach ($byDate as $date => $list): ?>
        <div class="day-group">
          <h3><?= fmt_date($date) ?></h3>
          <div class="show-list">
            <?php foreach ($list as $s): ?><?= showtime_card($s) ?><?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
