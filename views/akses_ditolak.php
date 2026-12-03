<?php
/**
 * Halaman Akses Ditolak (wireframe WF-09), dipanggil oleh Controller::cekHakAkses()
 * ketika peran pengguna tidak berhak membuka halaman (FR-07).
 */
$menuAktif = '';
$subJudul = '';
require __DIR__ . '/header.php';
$halamanAwal = AuthController::halamanAwal($_SESSION['peran'] ?? '');
?>
<div class="panel denied">
  <div class="ic">!</div>
  <h2>Akses ditolak</h2>
  <p class="muted">Halaman ini tidak dapat dibuka dengan peran <?= e($_SESSION['peran'] ?? '') ?>.
    <?php if (($_SESSION['peran'] ?? '') === 'Pegawai'): ?>Akun Pegawai dapat menggunakan menu Kasir dan Riwayat Transaksi.<?php endif; ?></p>
  <a class="btn" href="<?= e($halamanAwal) ?>">Kembali ke <?= $halamanAwal === 'kasir.php' ? 'Kasir' : 'Dashboard' ?></a>
</div>
<?php require __DIR__ . '/footer.php'; ?>
