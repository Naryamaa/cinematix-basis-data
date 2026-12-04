<?php
require __DIR__ . '/includes/bootstrap.php';

$movies = q(
    "SELECT m.*,
            (SELECT COUNT(*) FROM showtimes s WHERE s.movie_id = m.movie_id AND s.starts_at > now_wib()) AS upcoming
     FROM movies m
     WHERE m.is_showing = 1
     ORDER BY m.release_date DESC"
)->fetchAll();

$pageTitle = 'Beranda';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>
<div class="section-head">
  <h1 style="margin:0">Sedang Tayang</h1>
  <a href="film.php?tampil=semua">Semua film</a>
</div>

<?php if (!$movies): ?>
  <div class="card empty"><p>Belum ada film yang sedang tayang.</p></div>
<?php else: ?>
  <div class="movie-grid">
    <?php foreach ($movies as $m): ?>
      <article class="movie-card">
        <a href="detail-film.php?id=<?= (int) $m['movie_id'] ?>" aria-label="<?= e($m['title']) ?>"><?= poster_html($m) ?></a>
        <h3><?= e($m['title']) ?></h3>
        <p class="meta">
          <?= e($m['genre']) ?> · <?= (int) $m['duration_min'] ?> menit<br>
          <?= $m['upcoming'] > 0 ? (int) $m['upcoming'] . ' jadwal tersedia' : 'Belum ada jadwal' ?>
        </p>
        <?php if ($m['upcoming'] > 0): ?>
          <a class="btn btn-primary btn-block" href="detail-film.php?id=<?= (int) $m['movie_id'] ?>#jadwal">Pesan Tiket</a>
        <?php else: ?>
          <a class="btn btn-block" href="detail-film.php?id=<?= (int) $m['movie_id'] ?>">Lihat Detail</a>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
