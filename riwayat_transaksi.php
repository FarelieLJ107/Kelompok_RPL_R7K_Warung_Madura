<?php
/**
 * M3 Riwayat Transaksi (wireframe WF-05, RiwayatTransaksiUI) — UC-09, UC-10, SD-09, SD-10.
 * FR-22 daftar terbaru di atas, FR-23 filter tanggal, FR-25 Pemilik semua / Pegawai miliknya.
 */
require __DIR__ . '/config/init.php';

$controller = new TransaksiController();
$dari = (string) ($_GET['dari'] ?? '');
$sampai = (string) ($_GET['sampai'] ?? '');
$pakaiFilter = $dari !== '' || $sampai !== '';
$pesanGagal = '';

if ($pakaiFilter) {
    $daftar = $controller->filterTransaksi($dari, $sampai);   // SD-10
    if ($daftar === null) {
        $pesanGagal = $controller->getKesalahan();
        $daftar = [];
    }
} else {
    $daftar = $controller->getRiwayat();                      // SD-09
}
$pemilik = ($_SESSION['peran'] ?? '') === 'Pemilik';

$judulHalaman = 'Riwayat Transaksi';
$subJudul = $pemilik ? 'Seluruh transaksi yang sudah tersimpan' : 'Transaksi yang dicatat dengan akun Anda';
$menuAktif = 'riwayat';
require __DIR__ . '/views/header.php';
?>
<div class="panel">
  <form class="filter" method="get" action="riwayat_transaksi.php">
    <div class="field"><label for="dari">Dari tanggal</label><input type="date" id="dari" name="dari" value="<?= e($dari) ?>" required class="<?= $pesanGagal ? 'invalid' : '' ?>"></div>
    <div class="field"><label for="sampai">Sampai tanggal</label><input type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>" required class="<?= $pesanGagal ? 'invalid' : '' ?>"></div>
    <button class="btn" type="submit">Tampilkan</button>
    <?php if ($pakaiFilter): ?><a class="btn sec" href="riwayat_transaksi.php">Semua</a><?php endif; ?>
  </form>
  <?php if ($pesanGagal): ?><div class="alert bad" role="alert">⚠ <?= e($pesanGagal) ?></div><?php endif; ?>
  <div class="tbl-wrap"><table>
    <thead><tr><th>No. Transaksi</th><th>Tanggal &amp; Waktu</th><?php if ($pemilik): ?><th>Pencatat</th><?php endif; ?><th class="num">Total</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($daftar as $t): ?>
      <tr><td><?= e($t['no_transaksi']) ?></td><td><?= e(formatTanggal($t['waktu_transaksi'])) ?></td>
        <?php if ($pemilik): ?><td><?= e($t['nama_pencatat']) ?></td><?php endif; ?>
        <td class="num"><?= rupiah((int) $t['total_belanja']) ?></td>
        <td class="right"><a class="btn sec sm" href="struk.php?id=<?= (int) $t['id_transaksi'] ?>">Detail</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$daftar && !$pesanGagal): ?>
      <tr><td colspan="5"><div class="empty"><?= $pakaiFilter ? 'Tidak ada transaksi pada periode ini.' : 'Belum ada transaksi.' ?></div></td></tr>
    <?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php require __DIR__ . '/views/footer.php'; ?>
