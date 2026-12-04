<?php
define('IN_ADMIN', true);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

// --- Ubah status pemesanan ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'status') {
    $id        = (int) ($_POST['booking_id'] ?? 0);
    $newStatus = (string) ($_POST['status'] ?? '');

    if (!in_array($newStatus, BOOKING_STATUSES, true)) {
        flash('error', 'Status tidak valid.');
        back('bookings.php');
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $booking = q('SELECT * FROM bookings WHERE booking_id = ? FOR UPDATE', [$id])->fetch();
        if (!$booking) {
            $pdo->rollBack();
            flash('error', 'Pemesanan tidak ditemukan.');
            back('bookings.php');
        }

        // Mengaktifkan lagi booking yang dibatalkan: pastikan kursinya belum dipesan orang lain
        if ($booking['status'] === 'Cancelled' && $newStatus !== 'Cancelled') {
            q('SELECT showtime_id FROM showtimes WHERE showtime_id = ? FOR UPDATE', [$booking['showtime_id']]);
            $mine  = q('SELECT seat_code FROM tickets WHERE booking_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
            $clash = array_values(array_intersect($mine, taken_seats((int) $booking['showtime_id'], $id)));
            if ($clash) {
                $pdo->rollBack();
                flash('error', 'Tidak bisa mengaktifkan ' . booking_code($id) . ': kursi ' . implode(', ', $clash) . ' sudah dipesan pelanggan lain.');
                back('bookings.php');
            }
        }

        q('UPDATE bookings SET status = ? WHERE booking_id = ?', [$newStatus, $id]);
        $pdo->commit();
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $ex;
    }

    flash('success', 'Status ' . booking_code($id) . ' diubah menjadi ' . $newStatus . '.');
    back('bookings.php');
}

// --- Daftar pemesanan ---
$status = $_GET['status'] ?? '';
if (!in_array($status, BOOKING_STATUSES, true)) $status = '';
$search = trim($_GET['q'] ?? '');

$sql = "SELECT b.booking_id, b.booked_at, b.status,
               c.full_name, c.email, m.title, s.starts_at, st.studio_name,
               COUNT(t.ticket_id) AS qty, COALESCE(SUM(t.price), 0) AS total,
               STRING_AGG(t.seat_code, ', ' ORDER BY t.ticket_id) AS seats
        FROM bookings b
        JOIN customers c ON c.customer_id = b.customer_id
        JOIN showtimes s ON s.showtime_id = b.showtime_id
        JOIN movies m    ON m.movie_id = s.movie_id
        JOIN studios st  ON st.studio_id = s.studio_id
        LEFT JOIN tickets t ON t.booking_id = b.booking_id
        WHERE 1 = 1";
$params = [];
if ($status !== '') {
    $sql .= ' AND b.status = ?';
    $params[] = $status;
}
if ($search !== '') {
    $digits = substr(preg_replace('/\D/', '', $search), 0, 9); // batasi agar muat di INTEGER
    $code = (int) $digits;
    if ($code > 2147483647) $code = 0; // di luar batas INTEGER
    $sql .= ' AND (c.full_name ILIKE ? OR c.email ILIKE ? OR m.title ILIKE ? OR b.booking_id = ?)';
    array_push($params, "%$search%", "%$search%", "%$search%", $code);
}
$sql .= ' GROUP BY b.booking_id, b.booked_at, b.status, c.full_name, c.email, m.title, s.starts_at, st.studio_name
          ORDER BY b.booked_at DESC';
$bookings = q($sql, $params)->fetchAll();

$pageTitle = 'Pemesanan';
$activeNav = 'bookings';
require __DIR__ . '/../includes/header.php';
?>
<div class="section-head">
  <h1 style="margin:0">Kelola Pemesanan</h1>
  <span class="muted"><?= count($bookings) ?> pemesanan</span>
</div>

<form class="filters" method="get">
  <div class="field">
    <label for="status">Status</label>
    <select id="status" name="status" onchange="this.form.submit()">
      <option value="">Semua status</option>
      <?php foreach (BOOKING_STATUSES as $st): ?>
        <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= e($st) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field" style="flex:1;max-width:340px">
    <label for="q">Cari</label>
    <input type="search" id="q" name="q" value="<?= e($search) ?>" placeholder="Kode, nama, email, atau judul film…">
  </div>
  <button class="btn">Cari</button>
  <?php if ($search !== '' || $status !== ''): ?><a class="btn" href="bookings.php">Reset</a><?php endif; ?>
</form>

<div class="table-wrap">
  <table>
    <thead><tr><th>Kode</th><th>Pelanggan</th><th>Film & jadwal</th><th>Kursi</th><th class="num">Total</th><th>Status</th><th>Ubah status</th></tr></thead>
    <tbody>
    <?php if (!$bookings): ?><tr><td colspan="7" class="empty">Tidak ada pemesanan yang cocok.</td></tr><?php endif; ?>
    <?php foreach ($bookings as $b): ?>
      <tr>
        <td class="nowrap">
          <a href="../ticket.php?id=<?= (int) $b['booking_id'] ?>"><?= booking_code((int) $b['booking_id']) ?></a>
          <div class="muted small"><?= fmt_date($b['booked_at'], false) ?></div>
        </td>
        <td><?= e($b['full_name']) ?><div class="muted small"><?= e($b['email']) ?></div></td>
        <td><?= e($b['title']) ?><div class="muted small"><?= fmt_datetime($b['starts_at']) ?> · <?= e($b['studio_name']) ?></div></td>
        <td><?= e($b['seats'] ?: '-') ?></td>
        <td class="num"><?= rupiah($b['total']) ?></td>
        <td><?= status_badge($b['status']) ?></td>
        <td>
          <form method="post" class="actions" data-confirm="Ubah status <?= booking_code((int) $b['booking_id']) ?>?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="status">
            <input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
            <select name="status" aria-label="Status baru" style="width:auto;padding:5px 8px">
              <?php foreach (BOOKING_STATUSES as $st): ?>
                <option value="<?= e($st) ?>" <?= $b['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
              <?php endforeach; ?>
            </select>
            <button class="btn btn-sm">Simpan</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
