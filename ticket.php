<?php
require __DIR__ . '/includes/bootstrap.php';

$id = (int) ($_GET['id'] ?? 0);
$booking = q(
    'SELECT b.*, c.full_name, c.email,
            s.starts_at, s.price AS showtime_price, m.movie_id, m.title, m.genre, m.duration_min, m.rating_age,
            st.studio_name, st.studio_type
     FROM bookings b
     JOIN customers c ON c.customer_id = b.customer_id
     JOIN showtimes s ON s.showtime_id = b.showtime_id
     JOIN movies m    ON m.movie_id = s.movie_id
     JOIN studios st  ON st.studio_id = s.studio_id
     WHERE b.booking_id = ?',
    [$id]
)->fetch();

// Hanya pemilik tiket (atau admin) yang boleh melihat
$customer = current_customer();
$isOwner = $booking && $customer && (int) $customer['customer_id'] === (int) $booking['customer_id'];
if (!$booking || (!$isOwner && !is_admin())) {
    flash('error', 'Tiket tidak ditemukan. Masuk dengan email pemesan untuk melihat tiketmu.');
    redirect('my-tickets.php');
}

$started   = strtotime($booking['starts_at']) <= time();
$canCancel = $isOwner && !$started && $booking['status'] !== 'Cancelled';

// Batalkan pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    if (!$canCancel) {
        flash('error', 'Pesanan ini tidak bisa dibatalkan.');
    } else {
        q("UPDATE bookings SET status = 'Cancelled' WHERE booking_id = ?", [$id]);
        flash('success', 'Pesanan ' . booking_code($id) . ' berhasil dibatalkan. Kursi sudah dilepas.');
    }
    redirect('ticket.php?id=' . $id);
}

$tickets = q('SELECT seat_code, price FROM tickets WHERE booking_id = ? ORDER BY ticket_id', [$id])->fetchAll();
$total = array_sum(array_column($tickets, 'price'));

$pageTitle = 'E-Ticket ' . booking_code($id);
$activeNav = 'tickets';
require __DIR__ . '/includes/header.php';
?>
<div class="ticket">
  <div class="ticket-head">
    <span><b>CineTix</b> E-Ticket</span>
    <span class="code"><?= booking_code($id) ?></span>
  </div>
  <div class="ticket-body">
    <h2><?= e($booking['title']) ?></h2>
    <div class="muted"><?= e($booking['genre']) ?> · <?= (int) $booking['duration_min'] ?> menit · <?= e($booking['rating_age']) ?></div>

    <div class="ticket-grid">
      <div><div class="label">Tanggal</div><div class="value"><?= fmt_date($booking['starts_at']) ?></div></div>
      <div><div class="label">Jam</div><div class="value"><?= fmt_time($booking['starts_at']) ?> WIB</div></div>
      <div><div class="label">Studio</div><div class="value"><?= e($booking['studio_name']) ?> · <?= e($booking['studio_type']) ?></div></div>
      <div><div class="label">Pemesan</div><div class="value"><?= e($booking['full_name']) ?></div></div>
    </div>

    <div class="label muted small">Kursi (<?= count($tickets) ?>)</div>
    <div class="ticket-seats" style="margin-top:6px">
      <?php foreach ($tickets as $t): ?><span><?= e($t['seat_code']) ?></span><?php endforeach; ?>
    </div>
  </div>
  <div class="ticket-foot">
    <div>
      <div class="muted small">Total dibayar</div>
      <b><?= rupiah($total) ?></b>
    </div>
    <div style="text-align:right">
      <?= status_badge($booking['status']) ?>
      <div class="muted small">Dipesan <?= fmt_datetime($booking['booked_at']) ?></div>
    </div>
  </div>
</div>

<div class="ticket-actions">
  <a class="btn" href="<?= is_admin() && !$isOwner ? 'admin/bookings.php' : 'my-tickets.php' ?>">← Kembali</a>
  <div class="actions">
    <?php if ($booking['status'] !== 'Cancelled'): ?>
      <button type="button" class="btn" onclick="window.print()">Cetak</button>
    <?php endif; ?>
    <?php if ($canCancel): ?>
      <form method="post" data-confirm="Batalkan pesanan ini? Kursi akan dilepas dan tidak bisa dikembalikan.">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="cancel">
        <button class="btn btn-danger">Batalkan Pesanan</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
