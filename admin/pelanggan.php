<?php
define('IN_ADMIN', true);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$search = trim($_GET['cari'] ?? '');

$sql = "SELECT c.*,
               COUNT(DISTINCT b.booking_id) AS booking_count,
               COALESCE(SUM(CASE WHEN b.status = 'Confirmed' THEN t.price END), 0) AS total_spent
        FROM customers c
        LEFT JOIN bookings b ON b.customer_id = c.customer_id
        LEFT JOIN tickets t  ON t.booking_id = b.booking_id";
$params = [];
if ($search !== '') {
    $sql .= ' WHERE c.full_name ILIKE ? OR c.email ILIKE ? OR c.city ILIKE ?';
    $params = ["%$search%", "%$search%", "%$search%"];
}
$sql .= ' GROUP BY c.customer_id, c.full_name, c.email, c.phone, c.city, c.member_since
          ORDER BY c.member_since DESC';
$customers = q($sql, $params)->fetchAll();

$pageTitle = 'Pelanggan';
$activeNav = 'customers';
require __DIR__ . '/../includes/header.php';
?>
<div class="section-head">
  <h1 style="margin:0">Daftar Pelanggan</h1>
  <span class="muted"><?= count($customers) ?> pelanggan</span>
</div>

<form class="filters" method="get">
  <div class="field" style="flex:1;max-width:360px">
    <input type="search" name="cari" value="<?= e($search) ?>" placeholder="Cari nama, email, atau kota…" aria-label="Cari pelanggan">
  </div>
  <button class="btn">Cari</button>
  <?php if ($search !== ''): ?><a class="btn" href="pelanggan.php">Hapus pencarian</a><?php endif; ?>
</form>

<div class="table-wrap">
  <table>
    <thead><tr><th>Nama</th><th>Email</th><th>No. HP</th><th>Kota</th><th>Terdaftar sejak</th><th class="num">Pemesanan</th><th class="num">Total belanja</th><th></th></tr></thead>
    <tbody>
    <?php if (!$customers): ?><tr><td colspan="8" class="empty">Tidak ada pelanggan<?= $search !== '' ? ' yang cocok' : '' ?>.</td></tr><?php endif; ?>
    <?php foreach ($customers as $c): ?>
      <tr>
        <td><b><?= e($c['full_name']) ?></b></td>
        <td><?= e($c['email']) ?></td>
        <td><?= $c['phone'] !== null ? e($c['phone']) : '<span class="muted">–</span>' ?></td>
        <td><?= e($c['city']) ?></td>
        <td class="nowrap"><?= fmt_date($c['member_since'], false) ?></td>
        <td class="num"><?= (int) $c['booking_count'] ?></td>
        <td class="num"><?= rupiah($c['total_spent']) ?></td>
        <td><?php if ($c['booking_count'] > 0): ?><a class="btn btn-sm" href="pemesanan.php?cari=<?= urlencode($c['email']) ?>">Lihat pemesanan</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
