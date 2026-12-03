<?php
/**
 * Kerangka halaman (NavigasiUI): menu navigasi sesuai peran, judul, nama pengguna, Logout.
 * Variabel yang disiapkan halaman: $judulHalaman, $subJudul (opsional), $menuAktif (opsional).
 * Menu disaring sesuai peran (FR-06); pemeriksaan hak akses tetap dilakukan di controller.
 */
$daftarMenu = [
    'dashboard' => ['M1', 'Dashboard',           'dashboard.php',         ['Pemilik'],            '<rect x="3" y="3" width="7" height="9"/><rect x="14" y="3" width="7" height="5"/><rect x="14" y="12" width="7" height="9"/><rect x="3" y="16" width="7" height="5"/>'],
    'kasir'     => ['M2', 'Kasir',               'kasir.php',             ['Pemilik', 'Pegawai'], '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M7 20h10M12 16v4M7 8h4M7 12h10"/>'],
    'riwayat'   => ['M3', 'Riwayat Transaksi',   'riwayat_transaksi.php', ['Pemilik', 'Pegawai'], '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>'],
    'produk'    => ['M4', 'Produk & Stok',       'produk_stok.php',       ['Pemilik'],            '<path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/>'],
    'laporan'   => ['M5', 'Laporan',             'laporan.php',           ['Pemilik'],            '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>'],
    'akun'      => ['M6', 'Kelola Akun Pegawai', 'akun_pegawai.php',      ['Pemilik'],            '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-7 7-7s7 3 7 7"/><path d="M19 8v6M16 11h6"/>'],
];
$peranAktif = $_SESSION['peran'] ?? '';
$menuAktif = $menuAktif ?? '';
$flash = ambilFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judulHalaman) ?> — <?= e(NAMA_WARUNG) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= e($kelasBody ?? '') ?>">
<div class="shell">
  <aside class="side">
    <div class="brand"><div class="brand-mark">MB</div><div><b>Warung Madura</b><small>Berkah Bersama</small></div></div>
    <nav class="nav" aria-label="Menu utama">
      <?php foreach ($daftarMenu as $kunci => [$kode, $label, $file, $peranMenu, $ikon]): ?>
        <?php if (in_array($peranAktif, $peranMenu, true)): ?>
          <a href="<?= e($file) ?>" class="<?= $kunci === $menuAktif ? 'on' : '' ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><?= $ikon ?></svg><?= e($label) ?></a>
        <?php endif; ?>
      <?php endforeach; ?>
    </nav>
    <div class="side-foot"><?= e(formatTanggal(date('Y-m-d'), false)) ?><br><?= e(ALAMAT_WARUNG) ?></div>
  </aside>
  <div class="main">
    <header class="top">
      <div><h1><?= e($judulHalaman) ?></h1><?php if (!empty($subJudul)): ?><div class="sub"><?= e($subJudul) ?></div><?php endif; ?></div>
      <div class="who">
        <div class="name"><?= e($_SESSION['nama'] ?? '') ?><small><?= e($peranAktif) ?></small></div>
        <form method="post" action="logout.php"><?= inputCsrf() ?><button class="btn sec sm" type="submit">Logout</button></form>
      </div>
    </header>
    <section class="content">
      <?php if ($flash): ?>
        <div class="alert <?= e($flash['jenis']) ?>" role="status"><?= $flash['jenis'] === 'ok' ? '✓' : '⚠' ?> <?= e($flash['pesan']) ?></div>
      <?php endif; ?>
