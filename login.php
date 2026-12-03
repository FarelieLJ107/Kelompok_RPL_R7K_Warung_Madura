<?php
/**
 * Halaman Login (wireframe WF-01, LoginUI) — UC-01, SD-01.
 * FR-01 verifikasi, FR-02 pesan gagal umum, FR-03 halaman awal sesuai peran, FR-05 akun dihapus ditolak.
 */
require __DIR__ . '/config/init.php';

// Pengguna yang sudah login langsung diarahkan ke halaman awalnya.
if (isset($_SESSION['id_pengguna'])) {
    redirect(AuthController::halamanAwal($_SESSION['peran']));
}

$gagal = false;
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = (string) ($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    if (!cekCsrf()) {
        setFlash('bad', 'Sesi formulir sudah tidak berlaku. Silakan coba lagi.');
        redirect('login.php');
    }
    $auth = new AuthController();
    if ($auth->login($username, $password)) {
        redirect(AuthController::halamanAwal($_SESSION['peran']));
    }
    $gagal = true;
}
$flash = ambilFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login — <?= e(NAMA_WARUNG) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-wrap">
  <form class="login-card" method="post" action="login.php" novalidate>
    <?= inputCsrf() ?>
    <div class="brand"><div class="brand-mark">MB</div><div><b><?= e(NAMA_WARUNG) ?></b><small>Aplikasi Kasir dan Manajemen Stok</small></div></div>
    <div><h1 class="h-login">Masuk ke Akun</h1><span class="muted small">Gunakan akun yang dibuat oleh Pemilik.</span></div>
    <?php if ($flash): ?><div class="alert <?= e($flash['jenis']) ?>" role="status"><?= $flash['jenis'] === 'ok' ? '✓' : '⚠' ?> <?= e($flash['pesan']) ?></div><?php endif; ?>
    <?php if ($gagal): ?><div class="alert bad" role="alert">⚠ Username atau password salah.</div><?php endif; ?>
    <div class="field"><label for="username">Username</label>
      <input type="text" id="username" name="username" autocomplete="username" required maxlength="50" value="<?= e($username) ?>" autofocus></div>
    <div class="field"><label for="password">Password</label>
      <input type="password" id="password" name="password" autocomplete="current-password" required maxlength="72"></div>
    <button class="btn lg" type="submit">Masuk</button>
    <span class="muted small">Lupa password? Minta Pemilik untuk mereset password akun Anda.</span>
  </form>
</div>
</body>
</html>
