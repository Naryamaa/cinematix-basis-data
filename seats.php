<?php
require __DIR__ . '/includes/bootstrap.php';

$showtime = find_showtime((int) ($_GET['showtime_id'] ?? 0));
if (!$showtime) {
    flash('error', 'Jadwal tidak ditemukan.');
    redirect('showtimes.php');
}
if (strtotime($showtime['starts_at']) <= time() || !$showtime['is_showing']) {
    flash('error', 'Jadwal ini sudah lewat atau tidak tersedia lagi. Silakan pilih jadwal lain.');
    redirect('movie.php?id=' . (int) $showtime['movie_id']);
}

$layout   = seat_layout((int) $showtime['capacity']);
$taken    = array_flip(taken_seats((int) $showtime['showtime_id']));
$selected = array_flip(array_map('strval', (array) ($_GET['seats'] ?? [])));
$left     = (int) $showtime['capacity'] - count($taken);

$pageTitle = 'Pilih Kursi';
$activeNav = 'showtimes';
require __DIR__ . '/includes/header.php';
?>
<div class="breadcrumb">
  <a href="movie.php?id=<?= (int) $showtime['movie_id'] ?>"><?= e($showtime['title']) ?></a> / Pilih kursi
</div>

<form id="seat-form" method="get" action="checkout.php"
      data-max="<?= MAX_SEATS_PER_BOOKING ?>" data-price="<?= (float) $showtime['price'] ?>">
  <input type="hidden" name="showtime_id" value="<?= (int) $showtime['showtime_id'] ?>">

  <div class="booking-layout">
    <div class="card">
      <h1>Pilih Kursi</h1>
      <p class="muted" style="margin-top:-4px"><?= e($showtime['studio_name']) ?> · <?= e($showtime['studio_type']) ?> · <?= $left ?> kursi tersisa</p>

      <?php if ($left <= 0): ?>
        <div class="alert alert-error">Maaf, semua kursi untuk jadwal ini sudah terisi.</div>
      <?php endif; ?>

      <div class="screen">LAYAR</div>
      <div class="seat-map">
        <?php foreach ($layout as $rowLetter => $seats): ?>
          <div class="seat-row">
            <span class="row-label"><?= e($rowLetter) ?></span>
            <?php foreach ($seats as $code):
                $isTaken = isset($taken[$code]); ?>
              <label class="seat <?= $isTaken ? 'taken' : '' ?>" title="<?= e($code) ?><?= $isTaken ? ' (terisi)' : '' ?>">
                <input type="checkbox" name="seats[]" value="<?= e($code) ?>"
                       <?= $isTaken ? 'disabled data-taken="1"' : '' ?>
                       <?= !$isTaken && isset($selected[$code]) ? 'checked' : '' ?>>
                <span><?= e($code) ?></span>
              </label>
            <?php endforeach; ?>
            <span class="row-label"><?= e($rowLetter) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="legend">
        <span><i></i>Tersedia</span>
        <span><i class="sel"></i>Dipilih</span>
        <span><i class="taken"></i>Terisi</span>
      </div>
    </div>

    <aside class="card summary">
      <h2><?= e($showtime['title']) ?></h2>
      <dl>
        <dt>Tanggal</dt><dd><?= fmt_date($showtime['starts_at']) ?></dd>
        <dt>Jam</dt><dd><?= fmt_time($showtime['starts_at']) ?></dd>
        <dt>Studio</dt><dd><?= e($showtime['studio_name']) ?></dd>
        <dt>Harga</dt><dd><?= rupiah($showtime['price']) ?> / kursi</dd>
        <dt>Kursi</dt><dd id="sel-seats">–</dd>
        <dt>Jumlah</dt><dd id="sel-count">0</dd>
      </dl>
      <div class="total"><span>Total</span><span id="sel-total">Rp0</span></div>
      <button type="submit" id="seat-submit" class="btn btn-primary btn-block">Lanjut ke Checkout</button>
      <p id="sel-hint" class="muted small" style="margin:10px 0 0">Klik kursi untuk memilih atau membatalkan.</p>
    </aside>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
