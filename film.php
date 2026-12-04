<?php
require __DIR__ . '/includes/bootstrap.php';

$show   = ($_GET['tampil'] ?? 'tayang') === 'semua' ? 'semua' : 'tayang';
$search = trim($_GET['cari'] ?? '');

$sql = "SELECT m.*,
               (SELECT COUNT(*) FROM showtimes s WHERE s.movie_id = m.movie_id AND s.starts_at > now_wib()) AS upcoming
        FROM movies m WHERE 1 = 1";
$params = [];
if ($show === 'tayang') {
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
    <a class="chip <?= $show === 'tayang' ? 'active' : '' ?>" href="?tampil=tayang&cari=<?= urlencode($search) ?>">Sedang tayang</a>
    <a class="chip <?= $show === 'semua' ? 'active' : '' ?>" href="?tampil=semua&cari=<?= urlencode($search) ?>">Semua film</a>
  </div>
  <input type="hidden" name="tampil" value="<?= e($show) ?>">
  <div class="field" style="flex:1;max-width:320px">
    <input type="search" name="cari" value="<?= e($search) ?>" placeholder="Cari judul atau genre…" aria-label="Cari film">
  </div>
  <button class="btn">Cari</button>
  <?php if ($search !== ''): ?><a class="btn" href="?tampil=<?= e($show) ?>">Hapus pencarian</a><?php endif; ?>
</form>

<?php if (!$movies): ?>
  <div class="card empty">
    <p>Tidak ada film yang cocok<?= $search !== '' ? ' dengan "' . e($search) . '"' : '' ?>.</p>
    <a class="btn" href="film.php?tampil=semua">Lihat semua film</a>
  </div>
<?php else: ?>
  <div class="movie-grid">
    <?php foreach ($movies as $m): ?>
      <article class="movie-card <?= $m['is_showing'] ? '' : 'dimmed' ?>">
        <a href="detail-film.php?id=<?= (int) $m['movie_id'] ?>"><?= poster_html($m) ?></a>
        <h3><?= e($m['title']) ?></h3>
        <p class="meta">
          <?= e($m['genre']) ?> · <?= (int) $m['duration_min'] ?> menit<br>
          <?= $m['is_showing'] ? ($m['upcoming'] > 0 ? (int) $m['upcoming'] . ' jadwal tersedia' : 'Belum ada jadwal') : 'Tidak sedang tayang' ?>
        </p>
        <?php if ($m['is_showing'] && $m['upcoming'] > 0): ?>
          <a class="btn btn-primary btn-block" href="detail-film.php?id=<?= (int) $m['movie_id'] ?>#jadwal">Pesan Tiket</a>
        <?php else: ?>
          <a class="btn btn-block" href="detail-film.php?id=<?= (int) $m['movie_id'] ?>">Lihat Detail</a>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
