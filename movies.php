<?php
require __DIR__ . '/includes/bootstrap.php';

$show   = ($_GET['show'] ?? 'now') === 'all' ? 'all' : 'now';
$search = trim($_GET['q'] ?? '');

$sql = "SELECT m.*,
               (SELECT COUNT(*) FROM showtimes s WHERE s.movie_id = m.movie_id AND s.starts_at > now_wib()) AS upcoming
        FROM movies m WHERE 1 = 1";
$params = [];
if ($show === 'now') {
    $sql .= ' AND m.is_showing = 1';
}
if ($search !== '') {
    $sql .= ' AND (m.title ILIKE ? OR m.genre ILIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$sql .= ' ORDER BY m.is_showing DESC, m.release_date DESC';
$movies = q($sql, $params)->fetchAll();

$pageTitle = 'Film';
$activeNav = 'movies';
require __DIR__ . '/includes/header.php';
?>
<div class="section-head">
  <h1>Daftar Film</h1>
</div>

<form class="filters" method="get">
  <div class="chips" style="margin:0">
    <a class="chip <?= $show === 'now' ? 'active' : '' ?>" href="?show=now&q=<?= urlencode($search) ?>">Sedang tayang</a>
    <a class="chip <?= $show === 'all' ? 'active' : '' ?>" href="?show=all&q=<?= urlencode($search) ?>">Semua film</a>
  </div>
  <input type="hidden" name="show" value="<?= e($show) ?>">
  <div class="field" style="flex:1;max-width:320px">
    <input type="search" name="q" value="<?= e($search) ?>" placeholder="Cari judul atau genre…" aria-label="Cari film">
  </div>
  <button class="btn">Cari</button>
  <?php if ($search !== ''): ?><a class="btn" href="?show=<?= e($show) ?>">Reset</a><?php endif; ?>
</form>

<?php if (!$movies): ?>
  <div class="card empty">
    <p>Tidak ada film yang cocok<?= $search !== '' ? ' dengan "' . e($search) . '"' : '' ?>.</p>
    <a class="btn" href="movies.php?show=all">Lihat semua film</a>
  </div>
<?php else: ?>
  <div class="movie-grid">
    <?php foreach ($movies as $m): ?>
      <article class="movie-card <?= $m['is_showing'] ? '' : 'dimmed' ?>">
        <a href="movie.php?id=<?= (int) $m['movie_id'] ?>"><?= poster_html($m) ?></a>
        <h3><?= e($m['title']) ?></h3>
        <p class="meta">
          <?= e($m['genre']) ?> · <?= (int) $m['duration_min'] ?> min<br>
          <?= $m['is_showing'] ? ($m['upcoming'] > 0 ? (int) $m['upcoming'] . ' jadwal tersedia' : 'Belum ada jadwal') : 'Tidak sedang tayang' ?>
        </p>
        <?php if ($m['is_showing'] && $m['upcoming'] > 0): ?>
          <a class="btn btn-primary btn-block" href="movie.php?id=<?= (int) $m['movie_id'] ?>#jadwal">Book Ticket</a>
        <?php else: ?>
          <a class="btn btn-block" href="movie.php?id=<?= (int) $m['movie_id'] ?>">Lihat Detail</a>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
