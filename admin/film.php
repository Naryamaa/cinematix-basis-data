<?php
define('IN_ADMIN', true);
require __DIR__ . '/../includes/bootstrap.php';
require_admin();

$errors  = [];
$editing = null;

if (isset($_GET['ubah'])) {
    $editing = q('SELECT * FROM movies WHERE movie_id = ?', [(int) $_GET['ubah']])->fetch();
    if (!$editing) {
        flash('error', 'Film tidak ditemukan.');
        redirect('film.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id     = (int) ($_POST['movie_id'] ?? 0);

    if ($action === 'delete') {
        $used = (int) q('SELECT COUNT(*) FROM showtimes WHERE movie_id = ?', [$id])->fetchColumn();
        if ($used > 0) {
            flash('error', "Film tidak bisa dihapus karena sudah punya $used jadwal tayang. Hapus jadwalnya dulu, atau hilangkan centang \"Sedang tayang\" supaya tidak muncul di situs.");
        } else {
            q('DELETE FROM movies WHERE movie_id = ?', [$id]);
            flash('success', 'Film berhasil dihapus.');
        }
        redirect('film.php');
    }

    if ($action === 'save') {
        $data = [
            'title'        => trim($_POST['title'] ?? ''),
            'genre'        => trim($_POST['genre'] ?? ''),
            'duration_min' => trim($_POST['duration_min'] ?? ''),
            'rating_age'   => trim($_POST['rating_age'] ?? ''),
            'release_date' => trim($_POST['release_date'] ?? ''),
            'is_showing'   => isset($_POST['is_showing']) ? 1 : 0,
        ];

        if ($data['title'] === '' || mb_strlen($data['title']) > 200) $errors[] = 'Judul wajib diisi (maks. 200 karakter).';
        if ($data['genre'] === '' || mb_strlen($data['genre']) > 30) $errors[] = 'Genre wajib diisi (maks. 30 karakter).';
        if (!ctype_digit($data['duration_min']) || $data['duration_min'] < 1 || $data['duration_min'] > 600) $errors[] = 'Durasi harus angka 1–600 menit.';
        if ($data['rating_age'] === '' || mb_strlen($data['rating_age']) > 5) $errors[] = 'Rating usia wajib diisi (maks. 5 karakter), contoh: SU, 13+, 17+.';
        $d = DateTime::createFromFormat('Y-m-d', $data['release_date']);
        if (!$d || $d->format('Y-m-d') !== $data['release_date']) $errors[] = 'Tanggal rilis tidak valid.';

        if (!$errors) {
            if ($id > 0) {
                q('UPDATE movies SET title = ?, genre = ?, duration_min = ?, rating_age = ?, release_date = ?, is_showing = ? WHERE movie_id = ?',
                  [...array_values($data), $id]);
                flash('success', 'Film "' . $data['title'] . '" berhasil diperbarui.');
            } else {
                q('INSERT INTO movies (title, genre, duration_min, rating_age, release_date, is_showing) VALUES (?, ?, ?, ?, ?, ?)',
                  array_values($data));
                flash('success', 'Film "' . $data['title'] . '" berhasil ditambahkan.');
            }
            redirect('film.php');
        }

        $GLOBALS['old'] = $_POST;
        if ($id > 0) {
            $editing = q('SELECT * FROM movies WHERE movie_id = ?', [$id])->fetch() ?: null;
        }
    }
}

$movies = q(
    'SELECT m.*, (SELECT COUNT(*) FROM showtimes s WHERE s.movie_id = m.movie_id) AS showtime_count
     FROM movies m ORDER BY m.is_showing DESC, m.title'
)->fetchAll();

$isShowingChecked = $_SERVER['REQUEST_METHOD'] === 'POST'
    ? isset($_POST['is_showing'])
    : ($editing ? (bool) $editing['is_showing'] : true);

$pageTitle = 'Kelola Film';
$activeNav = 'movies';
require __DIR__ . '/../includes/header.php';
?>
<h1>Kelola Film</h1>

<div class="admin-split">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Judul</th><th>Genre</th><th class="num">Durasi</th><th>Rating</th><th>Rilis</th><th>Status</th><th class="num">Jadwal</th><th></th></tr></thead>
      <tbody>
      <?php if (!$movies): ?><tr><td colspan="8" class="empty">Belum ada film. Tambahkan lewat form di samping.</td></tr><?php endif; ?>
      <?php foreach ($movies as $m): ?>
        <tr>
          <td><b><?= e($m['title']) ?></b></td>
          <td><?= e($m['genre']) ?></td>
          <td class="num"><?= (int) $m['duration_min'] ?> menit</td>
          <td><?= e($m['rating_age']) ?></td>
          <td class="nowrap"><?= fmt_date($m['release_date'], false) ?></td>
          <td><?= $m['is_showing'] ? '<span class="badge badge-ok">Tayang</span>' : '<span class="badge badge-muted">Tidak tayang</span>' ?></td>
          <td class="num"><?= (int) $m['showtime_count'] ?></td>
          <td>
            <div class="actions">
              <a class="btn btn-sm" href="?ubah=<?= (int) $m['movie_id'] ?>">Ubah</a>
              <form method="post" data-confirm="Hapus film &quot;<?= e($m['title']) ?>&quot;? Tindakan ini tidak bisa dibatalkan.">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="movie_id" value="<?= (int) $m['movie_id'] ?>">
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
    <h2><?= $editing ? 'Ubah Film' : 'Tambah Film' ?></h2>
    <?php if ($errors): ?>
      <div class="alert alert-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post" data-once>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="movie_id" value="<?= (int) ($editing['movie_id'] ?? 0) ?>">
      <div class="form-grid">
        <div class="field full">
          <label for="title">Judul <span class="req">*</span></label>
          <input type="text" id="title" name="title" maxlength="200" required value="<?= e(old('title', $editing['title'] ?? '')) ?>">
        </div>
        <div class="field">
          <label for="genre">Genre <span class="req">*</span></label>
          <input type="text" id="genre" name="genre" maxlength="30" required list="genre-list" value="<?= e(old('genre', $editing['genre'] ?? '')) ?>">
          <datalist id="genre-list"><option>Aksi</option><option>Animasi</option><option>Drama</option><option>Fiksi Ilmiah</option><option>Horor</option><option>Komedi</option><option>Petualangan</option><option>Romansa</option><option>Thriller</option></datalist>
        </div>
        <div class="field">
          <label for="duration_min">Durasi (menit) <span class="req">*</span></label>
          <input type="number" id="duration_min" name="duration_min" min="1" max="600" required value="<?= e(old('duration_min', $editing['duration_min'] ?? '')) ?>">
        </div>
        <div class="field">
          <label for="rating_age">Rating usia <span class="req">*</span></label>
          <input type="text" id="rating_age" name="rating_age" maxlength="5" required list="rating-list" value="<?= e(old('rating_age', $editing['rating_age'] ?? '')) ?>">
          <datalist id="rating-list"><option>SU</option><option>13+</option><option>17+</option><option>21+</option></datalist>
        </div>
        <div class="field">
          <label for="release_date">Tanggal rilis <span class="req">*</span></label>
          <input type="date" id="release_date" name="release_date" required value="<?= e(old('release_date', $editing['release_date'] ?? '')) ?>">
        </div>
        <div class="field full">
          <label class="check"><input type="checkbox" name="is_showing" value="1" <?= $isShowingChecked ? 'checked' : '' ?>> Sedang tayang (tampil di situs)</label>
        </div>
      </div>
      <div class="actions" style="margin-top:16px">
        <button type="submit" class="btn btn-primary"><?= $editing ? 'Simpan Perubahan' : 'Tambah Film' ?></button>
        <?php if ($editing): ?><a class="btn" href="film.php">Batal</a><?php endif; ?>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
