<?php
define('IN_ADMIN', true);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$sales = q(
    "SELECT COUNT(t.ticket_id) AS tickets, COALESCE(SUM(t.price), 0) AS revenue
     FROM tickets t JOIN bookings b ON b.booking_id = t.booking_id
     WHERE b.status = 'Confirmed'"
)->fetch();

$statusCounts = array_fill_keys(BOOKING_STATUSES, 0);
foreach (q('SELECT status, COUNT(*) AS n FROM bookings GROUP BY status')->fetchAll() as $r) {
    $statusCounts[$r['status']] = (int) $r['n'];
}
$totalBookings = array_sum($statusCounts);

$customerCount = (int) q('SELECT COUNT(*) FROM customers')->fetchColumn();
$showingCount  = (int) q('SELECT COUNT(*) FROM movies WHERE is_showing = 1')->fetchColumn();
$upcomingCount = (int) q('SELECT COUNT(*) FROM showtimes WHERE starts_at > now_wib()')->fetchColumn();

$topMovies = q(
    "SELECT m.title, COUNT(t.ticket_id) AS qty, SUM(t.price) AS revenue
     FROM tickets t
     JOIN bookings b  ON b.booking_id = t.booking_id
     JOIN showtimes s ON s.showtime_id = b.showtime_id
     JOIN movies m    ON m.movie_id = s.movie_id
     WHERE b.status = 'Confirmed'
     GROUP BY m.movie_id, m.title
     ORDER BY qty DESC, revenue DESC
     LIMIT 5"
)->fetchAll();
$maxQty = max(1, ...array_map(fn($r) => (int) $r['qty'], $topMovies ?: [['qty' => 1]]));

$daily = [];
for ($i = 6; $i >= 0; $i--) {
    $daily[date('Y-m-d', strtotime("-$i day"))] = ['qty' => 0, 'revenue' => 0];
}
$rows = q(
    "SELECT CAST(b.booked_at AS DATE) AS d, COUNT(t.ticket_id) AS qty, SUM(t.price) AS revenue
     FROM bookings b JOIN tickets t ON t.booking_id = b.booking_id
     WHERE b.status = 'Confirmed' AND b.booked_at >= CAST(now_wib() AS DATE) - 6
     GROUP BY CAST(b.booked_at AS DATE)"
)->fetchAll();
foreach ($rows as $r) {
    if (isset($daily[$r['d']])) {
        $daily[$r['d']] = ['qty' => (int) $r['qty'], 'revenue' => (float) $r['revenue']];
    }
}
$maxDaily = max(1, ...array_column($daily, 'qty'));

$recent = q(
    "SELECT b.booking_id, b.booked_at, b.status, c.full_name, m.title, COUNT(t.ticket_id) AS qty
     FROM bookings b
     JOIN customers c ON c.customer_id = b.customer_id
     JOIN showtimes s ON s.showtime_id = b.showtime_id
     JOIN movies m    ON m.movie_id = s.movie_id
     LEFT JOIN tickets t ON t.booking_id = b.booking_id
     GROUP BY b.booking_id, b.booked_at, b.status, c.full_name, m.title
     ORDER BY b.booked_at DESC LIMIT 6"
)->fetchAll();

$pageTitle = 'Dasbor';
$activeNav = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<h1>Dasbor</h1>

<div class="stats">
  <div class="stat"><div class="label">Pendapatan</div><div class="value"><?= rupiah($sales['revenue']) ?></div><div class="sub">dari pemesanan terkonfirmasi</div></div>
  <div class="stat"><div class="label">Tiket terjual</div><div class="value"><?= (int) $sales['tickets'] ?></div><div class="sub">kursi</div></div>
  <div class="stat"><div class="label">Total pemesanan</div><div class="value"><?= $totalBookings ?></div>
    <div class="sub"><?= $statusCounts['Confirmed'] ?> terkonfirmasi · <?= $statusCounts['Pending'] ?> menunggu · <?= $statusCounts['Cancelled'] ?> batal</div></div>
  <div class="stat"><div class="label">Pelanggan</div><div class="value"><?= $customerCount ?></div><div class="sub">terdaftar</div></div>
  <div class="stat"><div class="label">Film tayang</div><div class="value"><?= $showingCount ?></div><div class="sub"><?= $upcomingCount ?> jadwal akan datang</div></div>
</div>

<div class="grid-2">
  <div class="card">
    <h2>Film Terlaris</h2>
    <?php if (!$topMovies): ?>
      <p class="muted">Belum ada tiket terjual.</p>
    <?php else: foreach ($topMovies as $r): ?>
      <div class="bar-row">
        <span class="name" title="<?= e($r['title']) ?>"><?= e($r['title']) ?></span>
        <span class="bar"><span style="width:<?= round($r['qty'] / $maxQty * 100) ?>%"></span></span>
        <span class="right"><?= (int) $r['qty'] ?> tiket</span>
      </div>
    <?php endforeach; endif; ?>
  </div>

  <div class="card">
    <h2>Tiket Terjual 7 Hari Terakhir</h2>
    <?php foreach ($daily as $d => $r): ?>
      <div class="bar-row">
        <span class="name"><?= fmt_date($d) ?></span>
        <span class="bar"><span style="width:<?= round($r['qty'] / $maxDaily * 100) ?>%"></span></span>
        <span class="right"><?= $r['qty'] ?> tiket</span>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<div class="section-head" style="margin-top:24px">
  <h2>Pemesanan Terbaru</h2>
  <a href="pemesanan.php">Lihat semua →</a>
</div>
<div class="table-wrap">
  <table>
    <thead><tr><th>Kode</th><th>Pelanggan</th><th>Film</th><th class="num">Tiket</th><th>Waktu pesan</th><th>Status</th></tr></thead>
    <tbody>
    <?php if (!$recent): ?>
      <tr><td colspan="6" class="empty">Belum ada pemesanan.</td></tr>
    <?php endif; ?>
    <?php foreach ($recent as $b): ?>
      <tr>
        <td><a href="../e-tiket.php?id=<?= (int) $b['booking_id'] ?>"><?= booking_code((int) $b['booking_id']) ?></a></td>
        <td><?= e($b['full_name']) ?></td>
        <td><?= e($b['title']) ?></td>
        <td class="num"><?= (int) $b['qty'] ?></td>
        <td class="nowrap"><?= fmt_datetime($b['booked_at']) ?></td>
        <td><?= status_badge($b['status']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
