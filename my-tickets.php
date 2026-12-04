<?php
require __DIR__ . '/includes/bootstrap.php';

// "Masuk" dengan email (tabel customers tidak punya kolom password)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $id = q('SELECT customer_id FROM customers WHERE email = ?', [$email])->fetchColumn();
    if ($id) {
        $_SESSION['customer_id'] = (int) $id;
        redirect('my-tickets.php');
    }
    flash('error', 'Email tidak ditemukan. Pastikan email sama dengan yang dipakai saat memesan.');
    redirect('my-tickets.php');
}

$customer = current_customer();
$bookings = [];
if ($customer) {
    $bookings = q(
        "SELECT b.booking_id, b.booked_at, b.status,
                s.starts_at, m.movie_id, m.title, m.genre, m.rating_age, st.studio_name,
                COUNT(t.ticket_id) AS qty, COALESCE(SUM(t.price), 0) AS total,
                STRING_AGG(t.seat_code, ', ' ORDER BY t.ticket_id) AS seats
         FROM bookings b
         JOIN showtimes s ON s.showtime_id = b.showtime_id
         JOIN movies m    ON m.movie_id = s.movie_id
         JOIN studios st  ON st.studio_id = s.studio_id
         LEFT JOIN tickets t ON t.booking_id = b.booking_id
         WHERE b.customer_id = ?
         GROUP BY b.booking_id, b.booked_at, b.status, s.starts_at, m.movie_id, m.title, m.genre, m.rating_age, st.studio_name
         ORDER BY s.starts_at DESC",
        [$customer['customer_id']]
    )->fetchAll();
}

$upcoming = array_reverse(array_filter($bookings, fn($b) => strtotime($b['starts_at']) > time())); // terdekat dulu
$past     = array_filter($bookings, fn($b) => strtotime($b['starts_at']) <= time());

$pageTitle = 'Tiket Saya';
$activeNav = 'tickets';
require __DIR__ . '/includes/header.php';

function booking_rows(array $list): void
{
    foreach ($list as $b): ?>
      <div class="booking-item">
        <?= poster_html($b, 'sm') ?>
        <div class="info">
          <h3><?= e($b['title']) ?></h3>
          <div class="muted small"><?= fmt_datetime($b['starts_at']) ?> · <?= e($b['studio_name']) ?></div>
          <div class="small">Kursi: <b><?= e($b['seats'] ?: '-') ?></b> · <?= (int) $b['qty'] ?> tiket · <?= rupiah($b['total']) ?></div>
        </div>
        <div class="side">
          <?= status_badge($b['status']) ?>
          <a class="btn btn-sm" href="ticket.php?id=<?= (int) $b['booking_id'] ?>">Lihat e-ticket</a>
        </div>
      </div>
    <?php endforeach;
}
?>
<?php if (!$customer): ?>
  <div class="card login-box">
    <h1>Tiket Saya</h1>
    <p class="muted">Masukkan email yang kamu pakai saat memesan untuk melihat e-ticket dan riwayat pemesanan.</p>
    <form method="post">
      <?= csrf_field() ?>
      <div class="field" style="margin-bottom:12px">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" required autocomplete="email" placeholder="nama@email.com">
      </div>
      <button class="btn btn-primary btn-block">Lihat Tiket</button>
    </form>
    <p class="muted small" style="margin-bottom:0">Belum pernah memesan? <a href="index.php">Pilih film dulu</a>.</p>
  </div>
<?php else: ?>
  <div class="section-head">
    <div>
      <h1 style="margin:0">Tiket Saya</h1>
      <span class="muted small"><?= e($customer['full_name']) ?> · <?= e($customer['email']) ?></span>
    </div>
    <a class="btn btn-sm" href="logout.php">Keluar</a>
  </div>

  <?php if (!$bookings): ?>
    <div class="card empty"><p>Kamu belum punya pemesanan.</p><a class="btn btn-primary" href="index.php">Cari film</a></div>
  <?php else: ?>
    <h2>Akan Datang</h2>
    <?php if ($upcoming): ?>
      <div class="booking-list"><?php booking_rows($upcoming); ?></div>
    <?php else: ?>
      <div class="card empty"><p>Tidak ada tiket untuk jadwal yang akan datang.</p></div>
    <?php endif; ?>

    <?php if ($past): ?>
      <h2 style="margin-top:28px">Riwayat</h2>
      <div class="booking-list"><?php booking_rows($past); ?></div>
    <?php endif; ?>
  <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
