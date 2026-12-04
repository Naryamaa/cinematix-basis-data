<?php
require __DIR__ . '/includes/bootstrap.php';

$isPost   = $_SERVER['REQUEST_METHOD'] === 'POST';
$input    = $isPost ? $_POST : $_GET;
$showtime = find_showtime((int) ($input['showtime_id'] ?? 0));

if (!$showtime) {
    flash('error', 'Jadwal tidak ditemukan.');
    redirect('showtimes.php');
}

$seatsUrl = 'seats.php?showtime_id=' . (int) $showtime['showtime_id'];

if (strtotime($showtime['starts_at']) <= time() || !$showtime['is_showing']) {
    flash('error', 'Jadwal ini sudah lewat atau tidak tersedia lagi.');
    redirect('movie.php?id=' . (int) $showtime['movie_id']);
}

// --- Validasi kursi yang dipilih ---
$seats = array_values(array_unique(array_map('strval', (array) ($input['seats'] ?? []))));
usort($seats, 'strnatcmp');
$validCodes = array_flip(seat_codes((int) $showtime['capacity']));

if (!$seats) {
    flash('error', 'Pilih minimal satu kursi terlebih dahulu.');
    redirect($seatsUrl);
}
if (count($seats) > MAX_SEATS_PER_BOOKING) {
    flash('error', 'Maksimal ' . MAX_SEATS_PER_BOOKING . ' kursi per pemesanan.');
    redirect($seatsUrl);
}
foreach ($seats as $code) {
    if (!isset($validCodes[$code])) {
        flash('error', 'Kursi "' . $code . '" tidak ada di studio ini.');
        redirect($seatsUrl);
    }
}
$alreadyTaken = array_values(array_intersect($seats, taken_seats((int) $showtime['showtime_id'])));
if ($alreadyTaken) {
    flash('error', 'Kursi ' . implode(', ', $alreadyTaken) . ' baru saja dipesan orang lain. Silakan pilih kursi lain.');
    $keep = array_diff($seats, $alreadyTaken);
    redirect($seatsUrl . ($keep ? '&' . http_build_query(['seats' => array_values($keep)]) : ''));
}

$customer = current_customer();
$total    = count($seats) * (float) $showtime['price'];
$errors   = [];

// --- Konfirmasi pemesanan ---
if ($isPost) {
    $GLOBALS['old'] = $_POST;

    if (!$customer) {
        $name  = trim($_POST['full_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $city  = trim($_POST['city'] ?? '');

        if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Nama lengkap wajib diisi (maks. 100 karakter).';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) $errors[] = 'Masukkan alamat email yang valid.';
        if ($phone !== '' && !preg_match('/^[0-9+\-\s]{6,25}$/', $phone)) $errors[] = 'Nomor HP hanya boleh berisi angka, spasi, + atau - (6–25 karakter).';
        if ($city === '' || mb_strlen($city) > 50) $errors[] = 'Kota wajib diisi (maks. 50 karakter).';
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            // Kunci baris jadwal agar dua orang tidak bisa memesan kursi yang sama bersamaan
            q('SELECT showtime_id FROM showtimes WHERE showtime_id = ? FOR UPDATE', [$showtime['showtime_id']]);

            $conflict = array_values(array_intersect($seats, taken_seats((int) $showtime['showtime_id'])));
            if ($conflict) {
                $pdo->rollBack();
                flash('error', 'Kursi ' . implode(', ', $conflict) . ' baru saja dipesan orang lain. Silakan pilih kursi lain.');
                redirect($seatsUrl);
            }

            // Pelanggan: pakai yang sudah login, atau cari berdasarkan email, atau buat baru
            if ($customer) {
                $customerId = (int) $customer['customer_id'];
            } else {
                $existing = q('SELECT customer_id FROM customers WHERE email = ?', [$email])->fetchColumn();
                if ($existing) {
                    $customerId = (int) $existing;
                } else {
                    $customerId = (int) q(
                        'INSERT INTO customers (full_name, email, phone, city, member_since)
                         VALUES (?, ?, ?, ?, now_wib()) RETURNING customer_id',
                        [$name, $email, $phone !== '' ? $phone : null, $city]
                    )->fetchColumn();
                }
            }

            $bookingId = (int) q(
                "INSERT INTO bookings (customer_id, showtime_id, booked_at, status)
                 VALUES (?, ?, now_wib(), 'Confirmed') RETURNING booking_id",
                [$customerId, $showtime['showtime_id']]
            )->fetchColumn();

            $insertTicket = $pdo->prepare('INSERT INTO tickets (booking_id, seat_code, price) VALUES (?, ?, ?)');
            foreach ($seats as $code) {
                $insertTicket->execute([$bookingId, $code, $showtime['price']]);
            }

            $pdo->commit();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $ex;
        }

        $_SESSION['customer_id'] = $customerId;
        flash('success', 'Pemesanan berhasil! Tunjukkan e-ticket ini di pintu studio.');
        redirect('ticket.php?id=' . $bookingId);
    }
}

$pageTitle = 'Checkout';
$activeNav = 'showtimes';
require __DIR__ . '/includes/header.php';
?>
<div class="breadcrumb">
  <a href="movie.php?id=<?= (int) $showtime['movie_id'] ?>"><?= e($showtime['title']) ?></a> /
  <a href="<?= e($seatsUrl . '&' . http_build_query(['seats' => $seats])) ?>">Pilih kursi</a> / Checkout
</div>

<?php if ($errors): ?>
  <div class="alert alert-error">Periksa kembali data berikut:<ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<form method="post" data-once>
  <?= csrf_field() ?>
  <input type="hidden" name="showtime_id" value="<?= (int) $showtime['showtime_id'] ?>">
  <?php foreach ($seats as $code): ?><input type="hidden" name="seats[]" value="<?= e($code) ?>"><?php endforeach; ?>

  <div class="booking-layout">
    <div class="card">
      <h1>Data Pemesan</h1>
      <?php if ($customer): ?>
        <p>Memesan sebagai <b><?= e($customer['full_name']) ?></b> (<?= e($customer['email']) ?>).</p>
        <p class="muted small">Bukan kamu? <a href="logout.php?next=<?= urlencode($seatsUrl . '&' . http_build_query(['seats' => $seats])) ?>">Ganti pemesan</a></p>
      <?php else: ?>
        <p class="muted" style="margin-top:-4px">Jika email sudah pernah dipakai, tiket akan masuk ke akun yang sama.</p>
        <div class="form-grid">
          <div class="field full">
            <label for="full_name">Nama lengkap <span class="req">*</span></label>
            <input type="text" id="full_name" name="full_name" maxlength="100" required value="<?= e(old('full_name')) ?>" autocomplete="name">
          </div>
          <div class="field">
            <label for="email">Email <span class="req">*</span></label>
            <input type="email" id="email" name="email" maxlength="255" required value="<?= e(old('email')) ?>" autocomplete="email">
            <div class="hint">Dipakai untuk melihat tiket di halaman Tiket Saya.</div>
          </div>
          <div class="field">
            <label for="phone">No. HP <span class="muted">(opsional)</span></label>
            <input type="tel" id="phone" name="phone" maxlength="25" value="<?= e(old('phone')) ?>" autocomplete="tel">
          </div>
          <div class="field full">
            <label for="city">Kota <span class="req">*</span></label>
            <input type="text" id="city" name="city" maxlength="50" required value="<?= e(old('city')) ?>" autocomplete="address-level2">
          </div>
        </div>
      <?php endif; ?>
    </div>

    <aside class="card summary">
      <h2>Ringkasan Pesanan</h2>
      <dl>
        <dt>Film</dt><dd><?= e($showtime['title']) ?></dd>
        <dt>Tanggal</dt><dd><?= fmt_date($showtime['starts_at']) ?></dd>
        <dt>Jam</dt><dd><?= fmt_time($showtime['starts_at']) ?></dd>
        <dt>Studio</dt><dd><?= e($showtime['studio_name']) ?> (<?= e($showtime['studio_type']) ?>)</dd>
        <dt>Kursi</dt><dd><?= e(implode(', ', $seats)) ?></dd>
        <dt>Harga</dt><dd><?= count($seats) ?> × <?= rupiah($showtime['price']) ?></dd>
      </dl>
      <div class="total"><span>Total</span><span><?= rupiah($total) ?></span></div>
      <button type="submit" class="btn btn-primary btn-block">Konfirmasi Pesanan</button>
      <a class="btn btn-block" style="margin-top:8px" href="<?= e($seatsUrl . '&' . http_build_query(['seats' => $seats])) ?>">Ubah kursi</a>
    </aside>
  </div>
</form>

<?php require __DIR__ . '/includes/footer.php'; ?>
