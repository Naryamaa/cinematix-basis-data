<?php
require __DIR__ . '/includes/bootstrap.php';

$date    = $_GET['date'] ?? '';
$movieId = (int) ($_GET['movie'] ?? 0);
if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = '';
}

// Tanggal yang punya jadwal (untuk tombol filter)
$dates = q(
    'SELECT DISTINCT CAST(s.starts_at AS DATE) AS d
     FROM showtimes s JOIN movies m ON m.movie_id = s.movie_id
     WHERE s.starts_at > now_wib() AND m.is_showing = 1
     ORDER BY d LIMIT 14'
)->fetchAll(PDO::FETCH_COLUMN);

$movies = q('SELECT movie_id, title FROM movies WHERE is_showing = 1 ORDER BY title')->fetchAll();

$sql = 'SELECT s.*, m.title, m.rating_age, st.studio_name, st.studio_type, st.capacity, ' . SOLD_SUBQUERY . ' AS sold
        FROM showtimes s
        JOIN movies m   ON m.movie_id = s.movie_id
        JOIN studios st ON st.studio_id = s.studio_id
        WHERE s.starts_at > now_wib() AND m.is_showing = 1';
$params = [];
if ($date !== '') {
    $sql .= ' AND CAST(s.starts_at AS DATE) = CAST(? AS DATE)';
    $params[] = $date;
}
if ($movieId > 0) {
    $sql .= ' AND s.movie_id = ?';
    $params[] = $movieId;
}
$sql .= ' ORDER BY s.starts_at, m.title';
$rows = q($sql, $params)->fetchAll();

$byDate = [];
foreach ($rows as $s) {
    $byDate[substr($s['starts_at'], 0, 10)][] = $s;
}

function filter_link(string $date, int $movieId): string
{
    return 'showtimes.php?' . http_build_query(array_filter(['date' => $date, 'movie' => $movieId ?: null]));
}

$pageTitle = 'Jadwal Tayang';
$activeNav = 'showtimes';
require __DIR__ . '/includes/header.php';
?>
<h1>Jadwal Tayang</h1>

<div class="chips">
  <a class="chip <?= $date === '' ? 'active' : '' ?>" href="<?= e(filter_link('', $movieId)) ?>">Semua tanggal</a>
  <?php foreach ($dates as $d): ?>
    <a class="chip <?= $date === $d ? 'active' : '' ?>" href="<?= e(filter_link($d, $movieId)) ?>">
      <?= $d === date('Y-m-d') ? 'Hari ini' : ($d === date('Y-m-d', strtotime('+1 day')) ? 'Besok' : fmt_date($d)) ?>
    </a>
  <?php endforeach; ?>
</div>

<form class="filters" method="get">
  <?php if ($date !== ''): ?><input type="hidden" name="date" value="<?= e($date) ?>"><?php endif; ?>
  <div class="field">
    <label for="movie">Film</label>
    <select id="movie" name="movie" onchange="this.form.submit()">
      <option value="0">Semua film</option>
      <?php foreach ($movies as $m): ?>
        <option value="<?= (int) $m['movie_id'] ?>" <?= $movieId === (int) $m['movie_id'] ? 'selected' : '' ?>><?= e($m['title']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <noscript><button class="btn">Terapkan</button></noscript>
</form>

<?php if (!$byDate): ?>
  <div class="card empty">
    <p>Tidak ada jadwal yang cocok dengan filter ini.</p>
    <a class="btn" href="showtimes.php">Tampilkan semua jadwal</a>
  </div>
<?php else: ?>
  <?php foreach ($byDate as $d => $list): ?>
    <div class="day-group">
      <h3><?= fmt_date($d) ?></h3>
      <div class="show-list">
        <?php foreach ($list as $s): ?><?= showtime_card($s, true) ?><?php endforeach; ?>
      </div>
    </div>
  <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
