<?php
define('IN_ADMIN', true);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

const CLEANING_MINUTES = 15; // jeda bersih-bersih studio antar jadwal

$errors  = [];
$editing = null;

function load_showtime(int $id): ?array
{
    $row = q(
        "SELECT s.*, (SELECT COUNT(*) FROM bookings b WHERE b.showtime_id = s.showtime_id) AS booking_count,
                (SELECT COUNT(*) FROM bookings b WHERE b.showtime_id = s.showtime_id AND b.status <> 'Cancelled') AS active_bookings
         FROM showtimes s WHERE s.showtime_id = ?",
        [$id]
    )->fetch();
    return $row ?: null;
}

if (isset($_GET['edit'])) {
    $editing = load_showtime((int) $_GET['edit']);
    if (!$editing) {
        flash('error', 'Jadwal tidak ditemukan.');
        redirect('showtimes.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['showtime_id'] ?? 0);

    if ($action === 'delete') {
        $used = (int) q('SELECT COUNT(*) FROM bookings WHERE showtime_id = ?', [$id])->fetchColumn();
        if ($used > 0) {
            flash('error', "Jadwal tidak bisa dihapus karena sudah punya $used pemesanan (termasuk yang dibatalkan). Data pemesanan harus tetap tersimpan.");
        } else {
            q('DELETE FROM showtimes WHERE showtime_id = ?', [$id]);
            flash('success', 'Jadwal berhasil dihapus.');
        }
        redirect('showtimes.php');
    }

    if ($action === 'save') {
        $existing = $id > 0 ? load_showtime($id) : null;
        if ($id > 0 && !$existing) {
            flash('error', 'Jadwal tidak ditemukan.');
            redirect('showtimes.php');
        }

        $movieId  = (int) ($_POST['movie_id'] ?? 0);
        $studioId = (int) ($_POST['studio_id'] ?? 0);
        $startRaw = trim($_POST['starts_at'] ?? '');
        $priceRaw = trim($_POST['price'] ?? '');

        $movie  = q('SELECT * FROM movies WHERE movie_id = ?', [$movieId])->fetch();
        $studio = q('SELECT * FROM studios WHERE studio_id = ?', [$studioId])->fetch();
        $start  = DateTime::createFromFormat('Y-m-d\TH:i', $startRaw);

        if (!$movie) $errors[] = 'Pilih film.';
        if (!$studio) $errors[] = 'Pilih studio.';
        if (!$start) {
            $errors[] = 'Waktu tayang tidak valid.';
        } else {
            $startsAt = $start->format('Y-m-d H:i:00');
            $timeChanged = !$existing || $existing['starts_at'] !== $startsAt;
            if ($timeChanged && $start->getTimestamp() <= time()) {
                $errors[] = 'Waktu tayang harus di masa depan.';
            }
        }
        if (!is_numeric($priceRaw) || $priceRaw < 0 || $priceRaw > 10000000) $errors[] = 'Harga harus angka antara 0 dan 10.000.000.';

        // Jadwal yang sudah punya pemesanan aktif tidak boleh pindah film/studio (kursi pelanggan bisa hilang)
        if ($existing && $existing['active_bookings'] > 0) {
            if ($movieId !== (int) $existing['movie_id']) $errors[] = 'Film tidak bisa diganti karena jadwal ini sudah punya pemesanan.';
            if ($studioId !== (int) $existing['studio_id']) $errors[] = 'Studio tidak bisa diganti karena jadwal ini sudah punya pemesanan.';
        }

        // Cek bentrok dengan jadwal lain di studio yang sama
        if (!$errors) {
            $clash = q(
                'SELECT s.starts_at, m.title, m.duration_min
                 FROM showtimes s JOIN movies m ON m.movie_id = s.movie_id
                 WHERE s.studio_id = ? AND s.showtime_id <> ?
                   AND s.starts_at < CAST(? AS TIMESTAMP) + make_interval(mins => CAST(? AS INTEGER))
                   AND s.starts_at + make_interval(mins => m.duration_min + CAST(? AS INTEGER)) > CAST(? AS TIMESTAMP)
                 ORDER BY s.starts_at LIMIT 1',
                [$studioId, $id, $startsAt, (int) $movie['duration_min'] + CLEANING_MINUTES, CLEANING_MINUTES, $startsAt]
            )->fetch();
            if ($clash) {
                $end = date('H:i', strtotime($clash['starts_at']) + $clash['duration_min'] * 60);
                $errors[] = 'Bentrok dengan "' . $clash['title'] . '" di ' . $studio['studio_name'] . ' pada '
                    . fmt_date($clash['starts_at']) . ' ' . fmt_time($clash['starts_at']) . '–' . $end
                    . ' (perlu jeda ' . CLEANING_MINUTES . ' menit antar jadwal).';
            }
        }

        if (!$errors) {
            $params = [$movieId, $studioId, $startsAt, $priceRaw];
            if ($existing) {
                q('UPDATE showtimes SET movie_id = ?, studio_id = ?, starts_at = ?, price = ? WHERE showtime_id = ?', [...$params, $id]);
                flash('success', 'Jadwal berhasil diperbarui.');
            } else {
                q('INSERT INTO showtimes (movie_id, studio_id, starts_at, price) VALUES (?, ?, ?, ?)', $params);
                flash('success', 'Jadwal "' . $movie['title'] . '" berhasil ditambahkan.');
            }
            redirect('showtimes.php');
        }

        $GLOBALS['old'] = $_POST;
        $editing = $existing;
    }
}

// --- Daftar jadwal ---
$period = $_GET['period'] ?? 'upcoming';
if (!in_array($period, ['upcoming', 'past', 'all'], true)) $period = 'upcoming';
$filterMovie = (int) ($_GET['movie'] ?? 0);

$sql = 'SELECT s.*, m.title, m.is_showing, st.studio_name, st.capacity, ' . SOLD_SUBQUERY . ' AS sold
        FROM showtimes s
        JOIN movies m   ON m.movie_id = s.movie_id
        JOIN studios st ON st.studio_id = s.studio_id WHERE 1 = 1';
$params = [];
if ($period === 'upcoming') $sql .= ' AND s.starts_at > now_wib()';
if ($period === 'past') $sql .= ' AND s.starts_at <= now_wib()';
if ($filterMovie > 0) {
    $sql .= ' AND s.movie_id = ?';
    $params[] = $filterMovie;
}
$sql .= $period === 'past' ? ' ORDER BY s.starts_at DESC' : ' ORDER BY s.starts_at';
$showtimes = q($sql, $params)->fetchAll();

$movies  = q('SELECT movie_id, title, duration_min, is_showing FROM movies ORDER BY is_showing DESC, title')->fetchAll();
$studios = q('SELECT studio_id, studio_name, studio_type, capacity FROM studios ORDER BY studio_name')->fetchAll();

$locked = $editing && $editing['active_bookings'] > 0;
$formMovie  = (int) old('movie_id', $editing['movie_id'] ?? 0);
$formStudio = (int) old('studio_id', $editing['studio_id'] ?? 0);
$formStart  = old('starts_at', $editing ? date('Y-m-d\TH:i', strtotime($editing['starts_at'])) : '');

$pageTitle = 'Kelola Jadwal';
$activeNav = 'showtimes';
require __DIR__ . '/../includes/header.php';
?>
<h1>Kelola Jadwal Tayang</h1>

<div class="admin-split">
  <div>
    <form class="filters" method="get">
      <div class="field">
        <label for="period">Periode</label>
        <select id="period" name="period" onchange="this.form.submit()">
          <option value="upcoming" <?= $period === 'upcoming' ? 'selected' : '' ?>>Akan datang</option>
          <option value="past" <?= $period === 'past' ? 'selected' : '' ?>>Sudah lewat</option>
          <option value="all" <?= $period === 'all' ? 'selected' : '' ?>>Semua</option>
        </select>
      </div>
      <div class="field">
        <label for="fmovie">Film</label>
        <select id="fmovie" name="movie" onchange="this.form.submit()">
          <option value="0">Semua film</option>
          <?php foreach ($movies as $m): ?>
            <option value="<?= (int) $m['movie_id'] ?>" <?= $filterMovie === (int) $m['movie_id'] ? 'selected' : '' ?>><?= e($m['title']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <noscript><button class="btn">Terapkan</button></noscript>
    </form>

    <div class="table-wrap">
      <table>
        <thead><tr><th>Waktu</th><th>Film</th><th>Studio</th><th class="num">Harga</th><th class="num">Terjual</th><th></th></tr></thead>
        <tbody>
        <?php if (!$showtimes): ?><tr><td colspan="6" class="empty">Tidak ada jadwal untuk filter ini.</td></tr><?php endif; ?>
        <?php foreach ($showtimes as $s): ?>
          <tr>
            <td class="nowrap"><?= fmt_date($s['starts_at']) ?><br><b><?= fmt_time($s['starts_at']) ?></b></td>
            <td><?= e($s['title']) ?><?= $s['is_showing'] ? '' : ' <span class="badge badge-muted">tidak tayang</span>' ?></td>
            <td class="nowrap"><?= e($s['studio_name']) ?></td>
            <td class="num"><?= rupiah($s['price']) ?></td>
            <td class="num"><?= (int) $s['sold'] ?>/<?= (int) $s['capacity'] ?></td>
            <td>
              <div class="actions">
                <a class="btn btn-sm" href="?<?= e(http_build_query(['edit' => $s['showtime_id'], 'period' => $period, 'movie' => $filterMovie])) ?>">Edit</a>
                <form method="post" data-confirm="Hapus jadwal ini?">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="showtime_id" value="<?= (int) $s['showtime_id'] ?>">
                  <button class="btn btn-sm btn-danger">Hapus</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h2><?= $editing ? 'Edit Jadwal' : 'Tambah Jadwal' ?></h2>
    <?php if ($errors): ?>
      <div class="alert alert-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <?php if ($locked): ?>
      <div class="alert alert-info">Jadwal ini sudah punya <?= (int) $editing['active_bookings'] ?> pemesanan aktif, jadi film dan studio dikunci. Perubahan harga tidak memengaruhi tiket yang sudah dibeli.</div>
    <?php endif; ?>
    <?php if (!$movies || !$studios): ?>
      <p class="muted">Tambahkan minimal satu <a href="movies.php">film</a> dan satu <a href="studios.php">studio</a> terlebih dahulu.</p>
    <?php else: ?>
    <form method="post" data-once>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="showtime_id" value="<?= (int) ($editing['showtime_id'] ?? 0) ?>">
      <div class="form-grid">
        <div class="field full">
          <label for="movie_id">Film <span class="req">*</span></label>
          <?php if ($locked): ?><input type="hidden" name="movie_id" value="<?= $formMovie ?>"><?php endif; ?>
          <select id="movie_id" name="movie_id" required <?= $locked ? 'disabled' : '' ?>>
            <option value="">— Pilih film —</option>
            <?php foreach ($movies as $m): ?>
              <option value="<?= (int) $m['movie_id'] ?>" <?= $formMovie === (int) $m['movie_id'] ? 'selected' : '' ?>>
                <?= e($m['title']) ?> (<?= (int) $m['duration_min'] ?> mnt)<?= $m['is_showing'] ? '' : ' — tidak tayang' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field full">
          <label for="studio_id">Studio <span class="req">*</span></label>
          <?php if ($locked): ?><input type="hidden" name="studio_id" value="<?= $formStudio ?>"><?php endif; ?>
          <select id="studio_id" name="studio_id" required <?= $locked ? 'disabled' : '' ?>>
            <option value="">— Pilih studio —</option>
            <?php foreach ($studios as $st): ?>
              <option value="<?= (int) $st['studio_id'] ?>" <?= $formStudio === (int) $st['studio_id'] ? 'selected' : '' ?>>
                <?= e($st['studio_name']) ?> · <?= e($st['studio_type']) ?> (<?= (int) $st['capacity'] ?> kursi)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="starts_at">Mulai <span class="req">*</span></label>
          <input type="datetime-local" id="starts_at" name="starts_at" required value="<?= e($formStart) ?>">
        </div>
        <div class="field">
          <label for="price">Harga tiket (Rp) <span class="req">*</span></label>
          <input type="number" id="price" name="price" min="0" max="10000000" step="1" required value="<?= e(old('price', isset($editing['price']) ? (int) $editing['price'] : '')) ?>" placeholder="50000">
        </div>
        <div class="field full hint">Sistem menolak jadwal yang bentrok di studio yang sama (durasi film + jeda <?= CLEANING_MINUTES ?> menit).</div>
      </div>
      <div class="actions" style="margin-top:16px">
        <button type="submit" class="btn btn-primary"><?= $editing ? 'Simpan Perubahan' : 'Tambah Jadwal' ?></button>
        <?php if ($editing): ?><a class="btn" href="showtimes.php">Batal</a><?php endif; ?>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
