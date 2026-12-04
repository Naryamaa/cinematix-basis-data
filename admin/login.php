<?php
define('IN_ADMIN', true);
require __DIR__ . '/../includes/bootstrap.php';

if (is_admin()) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (hash_equals(ADMIN_PASSWORD, (string) ($_POST['password'] ?? ''))) {
        $_SESSION['is_admin'] = true;
        $_SESSION['csrf'] = bin2hex(random_bytes(16)); // token baru setelah login
        flash('success', 'Selamat datang di panel admin.');
        redirect('index.php');
    }
    $error = 'Password salah.';
}

$pageTitle = 'Masuk Admin';
require __DIR__ . '/../includes/header.php';
?>
<div class="card login-box">
  <h1>Masuk Admin</h1>
  <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="field" style="margin-bottom:12px">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required autofocus>
      <div class="hint">Password diatur di <code>config.php</code> (ADMIN_PASSWORD).</div>
    </div>
    <button class="btn btn-primary btn-block">Masuk</button>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
