<?php
define('IN_ADMIN', true);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$errors  = [];
$editing = null;

if (isset($_GET['edit'])) {
    $editing = q('SELECT * FROM studios WHERE studio_id = ?', [(int) $_GET['edit']])->fetch();
    if (!$editing) {
        flash('error', 'Studio tidak ditemukan.');
        redirect('studios.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['studio_id'] ?? 0);

    if ($action === 'delete') {
        $used = (int) q('SELECT COUNT(*) FROM showtimes WHERE studio_id = ?', [$id])->fetchColumn();
        if ($used > 0) {
            flash('error', "Studio tidak bisa dihapus karena dipakai oleh $used jadwal tayang. Hapus atau pindahkan jadwalnya dulu.");
        } else {
            q('DELETE FROM studios WHERE studio_id = ?', [$id]);
            flash('success', 'Studio berhasil dihapus.');
        }
        redirect('studios.php');
    }

    if ($action === 'save') {
        $data = [
            'studio_name' => trim($_POST['studio_name'] ?? ''),
            'studio_type' => trim($_POST['studio_type'] ?? ''),
            'capacity'    => trim($_POST['capacity'] ?? ''),
        ];

        if ($data['studio_name'] === '' || mb_strlen($data['studio_name']) > 50) $errors[] = 'Nama studio wajib diisi (maks. 50 karakter).';
        if ($data['studio_type'] === '' || mb_strlen($data['studio_type']) > 20) $errors[] = 'Tipe studio wajib diisi (maks. 20 karakter).';
        if (!ctype_digit($data['capacity']) || $data['capacity'] < 1 || $data['capacity'] > 300) $errors[] = 'Kapasitas harus angka 1–300.';

        if (!$errors) {
            $dup = q('SELECT COUNT(*) FROM studios WHERE studio_name = ? AND studio_id <> ?', [$data['studio_name'], $id])->fetchColumn();
            if ($dup) $errors[] = 'Nama studio "' . $data['studio_name'] . '" sudah dipakai.';
        }

        // Kapasitas tidak boleh dikecilkan jika ada kursi terjual (jadwal mendatang) yang jadi hilang dari denah
        if (!$errors && $id > 0) {
            $validSeats = array_flip(seat_codes((int) $data['capacity']));
            $soldSeats = q(
                "SELECT DISTINCT t.seat_code FROM tickets t
                 JOIN bookings b  ON b.booking_id = t.booking_id
                 JOIN showtimes s ON s.showtime_id = b.showtime_id
                 WHERE s.studio_id = ? AND s.starts_at > now_wib() AND b.status <> 'Cancelled'",
                [$id]
            )->fetchAll(PDO::FETCH_COLUMN);
            $lost = array_filter($soldSeats, fn($code) => !isset($validSeats[$code]));
            if ($lost) {
                usort($lost, 'strnatcmp');
                $errors[] = 'Kapasitas terlalu kecil: kursi ' . implode(', ', $lost) . ' sudah dipesan untuk jadwal mendatang di studio ini.';
            }
        }

        if (!$errors) {
            if ($id > 0) {
                q('UPDATE studios SET studio_name = ?, studio_type = ?, capacity = ? WHERE studio_id = ?', [...array_values($data), $id]);
                flash('success', 'Studio "' . $data['studio_name'] . '" berhasil diperbarui.');
            } else {
                q('INSERT INTO studios (studio_name, studio_type, capacity) VALUES (?, ?, ?)', array_values($data));
                flash('success', 'Studio "' . $data['studio_name'] . '" berhasil ditambahkan.');
            }
            redirect('studios.php');
        }

        $GLOBALS['old'] = $_POST;
        if ($id > 0) {
            $editing = q('SELECT * FROM studios WHERE studio_id = ?', [$id])->fetch() ?: null;
        }
    }
}

$studios = q(
    'SELECT st.*,
            (SELECT COUNT(*) FROM showtimes s WHERE s.studio_id = st.studio_id) AS showtime_count,
            (SELECT COUNT(*) FROM showtimes s WHERE s.studio_id = st.studio_id AND s.starts_at > now_wib()) AS upcoming_count
     FROM studios st ORDER BY st.studio_name'
)->fetchAll();

$pageTitle = 'Kelola Studio';
$activeNav = 'studios';
require __DIR__ . '/../includes/header.php';
?>
<h1>Kelola Studio</h1>

<div class="admin-split">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Nama</th><th>Tipe</th><th class="num">Kapasitas</th><th>Denah</th><th class="num">Jadwal mendatang</th><th></th></tr></thead>
      <tbody>
      <?php if (!$studios): ?><tr><td colspan="6" class="empty">Belum ada studio.</td></tr><?php endif; ?>
      <?php foreach ($studios as $s):
          $layout = seat_layout((int) $s['capacity']);
          $rowNames = array_keys($layout); ?>
        <tr>
          <td><b><?= e($s['studio_name']) ?></b></td>
          <td><?= e($s['studio_type']) ?></td>
          <td class="num"><?= (int) $s['capacity'] ?> kursi</td>
          <td class="muted small"><?= count($layout) ?> baris (<?= e(reset($rowNames) . '–' . end($rowNames)) ?>) × <?= count(reset($layout)) ?></td>
          <td class="num"><?= (int) $s['upcoming_count'] ?></td>
          <td>
            <div class="actions">
              <a class="btn btn-sm" href="?edit=<?= (int) $s['studio_id'] ?>">Edit</a>
              <form method="post" data-confirm="Hapus &quot;<?= e($s['studio_name']) ?>&quot;?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="studio_id" value="<?= (int) $s['studio_id'] ?>">
                <button class="btn btn-sm btn-danger">Hapus</button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="card">
    <h2><?= $editing ? 'Edit Studio' : 'Tambah Studio' ?></h2>
    <?php if ($errors): ?>
      <div class="alert alert-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" data-once>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="studio_id" value="<?= (int) ($editing['studio_id'] ?? 0) ?>">
      <div class="form-grid">
        <div class="field full">
          <label for="studio_name">Nama studio <span class="req">*</span></label>
          <input type="text" id="studio_name" name="studio_name" maxlength="50" required value="<?= e(old('studio_name', $editing['studio_name'] ?? '')) ?>" placeholder="Studio 5">
        </div>
        <div class="field">
          <label for="studio_type">Tipe <span class="req">*</span></label>
          <input type="text" id="studio_type" name="studio_type" maxlength="20" required list="type-list" value="<?= e(old('studio_type', $editing['studio_type'] ?? 'Regular')) ?>">
          <datalist id="type-list"><option>Regular</option><option>Premiere</option><option>IMAX</option></datalist>
        </div>
        <div class="field">
          <label for="capacity">Kapasitas <span class="req">*</span></label>
          <input type="number" id="capacity" name="capacity" min="1" max="300" required value="<?= e(old('capacity', $editing['capacity'] ?? '48')) ?>">
        </div>
        <div class="field full hint">Denah kursi dibuat otomatis dari kapasitas (contoh: 48 kursi = baris A–F, 8 kursi per baris).</div>
      </div>
      <div class="actions" style="margin-top:16px">
        <button type="submit" class="btn btn-primary"><?= $editing ? 'Simpan Perubahan' : 'Tambah Studio' ?></button>
        <?php if ($editing): ?><a class="btn" href="studios.php">Batal</a><?php endif; ?>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
