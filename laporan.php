<?php
/**
 * M5 Laporan (wireframe WF-07, LaporanUI) — UC-17, UC-18, SD-17, SD-18, FR-34 s.d. FR-39. Khusus Pemilik.
 * Nilai awal periode adalah hari berjalan (FR-34).
 */
require __DIR__ . '/config/init.php';

$controller = new LaporanController();
$hariIni = date('Y-m-d');
$tglAwal = (string) ($_GET['tgl_awal'] ?? $hariIni);
$tglAkhir = (string) ($_GET['tgl_akhir'] ?? $hariIni);

$laporan = $controller->getLaporan($tglAwal, $tglAkhir);
$pesanGagal = '';
if ($laporan === null) {                          // FR-35: periode ditolak, tampilkan laporan hari ini
    $pesanGagal = $controller->getKesalahan();
    $laporan = $controller->getLaporan($hariIni, $hariIni);
}
$ringkasan = $laporan['ringkasan'];

$judulHalaman = 'Laporan';
$subJudul = 'Laporan penjualan dan ringkasan usaha';
$menuAktif = 'laporan';
require __DIR__ . '/views/header.php';
?>
<div class="panel">
  <form class="filter no-print" method="get" action="laporan.php">
    <div class="field"><label for="tgl_awal">Tanggal awal</label><input type="date" id="tgl_awal" name="tgl_awal" value="<?= e($tglAwal) ?>" required class="<?= $pesanGagal ? 'invalid' : '' ?>"></div>
    <div class="field"><label for="tgl_akhir">Tanggal akhir</label><input type="date" id="tgl_akhir" name="tgl_akhir" value="<?= e($tglAkhir) ?>" required class="<?= $pesanGagal ? 'invalid' : '' ?>"></div>
    <button class="btn" type="submit">Tampilkan</button>
    <button class="btn sec" type="button" onclick="window.print()">Cetak</button>
  </form>
  <?php if ($pesanGagal): ?><div class="alert bad" role="alert">⚠ <?= e($pesanGagal) ?> Laporan hari ini yang ditampilkan.</div><?php endif; ?>
  <div class="muted">Periode: <b><?= e(formatTanggal($laporan['periode']['awal'], false)) ?></b> s.d. <b><?= e(formatTanggal($laporan['periode']['akhir'], false)) ?></b></div>
</div>

<div class="kpis">
  <div class="kpi"><span class="lbl">Total pendapatan</span><span class="val"><?= rupiah($ringkasan['total_pendapatan']) ?></span></div>
  <div class="kpi"><span class="lbl">Jumlah transaksi</span><span class="val"><?= $ringkasan['jumlah_transaksi'] ?></span></div>
  <div class="kpi"><span class="lbl">Unit produk terjual</span><span class="val"><?= $ringkasan['unit_terjual'] ?></span></div>
</div>

<div class="grid2">
  <div class="panel">
    <h2>Rincian penjualan per produk</h2>
    <div class="tbl-wrap"><table>
      <thead><tr><th>#</th><th>Produk</th><th class="num">Unit</th><th class="num">Total</th></tr></thead>
      <tbody>
      <?php foreach ($laporan['perProduk'] as $i => $p): ?>
        <tr><td class="muted"><?= $i + 1 ?></td><td><?= e($p['nama_produk']) ?><?php if ($i < 3): ?> <span class="badge ok">Terlaris</span><?php endif; ?></td>
          <td class="num"><?= (int) $p['unit_terjual'] ?></td><td class="num"><?= rupiah((int) $p['total_penjualan']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$laporan['perProduk']): ?><tr><td colspan="4"><div class="empty">Belum ada data penjualan pada periode ini.</div></td></tr><?php endif; ?>
      </tbody>
    </table></div>
    <span class="muted small">Diurutkan dari unit terjual terbanyak (produk terlaris).</span>
  </div>
  <div class="panel">
    <h2>Stok menipis dan habis</h2>
    <div class="tbl-wrap"><table>
      <thead><tr><th>Produk</th><th class="num">Stok</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($laporan['stokMenipis'] as $p): ?>
        <tr><td><?= e($p['nama_produk']) ?></td><td class="num"><?= (int) $p['stok'] ?></td><td><?= badgeStatusStok($p['status_stok']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$laporan['stokMenipis']): ?><tr><td colspan="3"><div class="empty">Semua stok produk masih aman.</div></td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
</div>
<?php require __DIR__ . '/views/footer.php'; ?>
