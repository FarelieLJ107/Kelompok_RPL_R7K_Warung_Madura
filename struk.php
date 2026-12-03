<?php
/**
 * Tampilan struk (wireframe WF-04, StrukUI) — UC-07, UC-08, UC-11, SD-07, SD-08, SD-11.
 * FR-21 isi struk, FR-24 tampil ulang dari riwayat, FR-25 Pegawai hanya struk miliknya.
 */
require __DIR__ . '/config/init.php';

$controller = new TransaksiController();
$idTransaksi = ambilBilanganBulat($_GET['id'] ?? '') ?? 0;
$struk = $controller->getStruk($idTransaksi);
$baru = isset($_GET['baru']);

$judulHalaman = $baru ? 'Struk Transaksi' : 'Detail Transaksi';
$subJudul = $baru ? 'Transaksi berhasil disimpan' : 'Transaksi tersimpan tidak dapat diubah atau dihapus';
$menuAktif = $baru ? 'kasir' : 'riwayat';
$kelasBody = 'cetak-struk';
require __DIR__ . '/views/header.php';
?>
<?php if ($struk === null): ?>
  <div class="panel"><div class="empty">Transaksi tidak ditemukan atau tidak dapat dibuka dengan akun ini.</div>
    <a class="btn sec" href="riwayat_transaksi.php">Kembali ke Riwayat Transaksi</a></div>
<?php else: ?>
  <?php if ($baru): ?><div class="alert ok no-print" role="status">✓ Transaksi berhasil disimpan. Stok produk sudah dikurangi.</div><?php endif; ?>
  <div class="panel struk-wrap">
    <div class="struk" id="struk">
      <div class="c"><b><?= e(strtoupper(NAMA_WARUNG)) ?></b><br><?= e(ALAMAT_WARUNG) ?></div><hr>
      <div class="r"><span>No</span><span><?= e($struk['no_transaksi']) ?></span></div>
      <div class="r"><span>Tanggal</span><span><?= e(formatTanggal($struk['waktu_transaksi'])) ?> WIB</span></div>
      <div class="r"><span>Kasir</span><span><?= e($struk['nama_pencatat']) ?></span></div><hr>
      <?php foreach ($struk['items'] as $item): ?>
        <div><?= e($item['nama_produk']) ?></div>
        <div class="r"><span><?= (int) $item['jumlah'] ?> x <?= rupiah((int) $item['harga_jual']) ?></span><span><?= rupiah((int) $item['subtotal']) ?></span></div>
      <?php endforeach; ?><hr>
      <div class="r"><b>TOTAL</b><b><?= rupiah((int) $struk['total_belanja']) ?></b></div>
      <div class="r"><span>Tunai</span><span><?= rupiah((int) $struk['uang_dibayar']) ?></span></div>
      <div class="r"><span>Kembalian</span><span><?= rupiah((int) $struk['kembalian']) ?></span></div><hr>
      <div class="c">Terima kasih atas kunjungan Anda</div>
    </div>
    <div class="foot no-print">
      <button type="button" class="btn sec" onclick="window.print()">Cetak Struk</button>
      <?php if ($baru): ?>
        <a class="btn" href="kasir.php">Transaksi Baru</a>
      <?php else: ?>
        <a class="btn" href="riwayat_transaksi.php">Kembali ke Riwayat</a>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/views/footer.php'; ?>
