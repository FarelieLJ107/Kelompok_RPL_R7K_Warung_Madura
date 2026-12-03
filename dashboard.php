<?php
/**
 * M1 Dashboard (wireframe WF-02, DashboardUI) — UC-03, SD-03, FR-09 s.d. FR-11. Khusus Pemilik.
 */
require __DIR__ . '/config/init.php';

$data = (new DashboardController())->getDataDashboard();   // memeriksa hak akses Pemilik
$ringkasan = $data['ringkasan'];
$terlaris = $data['terlaris'];
$stokMenipis = $data['stokMenipis'];
$jumlahHabis = count(array_filter($stokMenipis, fn($p) => $p['status_stok'] === 'Habis'));
$unitTertinggi = $terlaris ? max(array_column($terlaris, 'unit_terjual')) : 1;

$judulHalaman = 'Dashboard';
$subJudul = 'Ringkasan usaha hari ini, ' . formatTanggal(date('Y-m-d'), false);
$menuAktif = 'dashboard';
require __DIR__ . '/views/header.php';
?>
<div class="kpis">
  <div class="kpi"><span class="lbl">Total penjualan hari ini</span><span class="val"><?= rupiah($ringkasan['total_penjualan']) ?></span>
    <span class="note"><?= $ringkasan['jumlah_transaksi'] ? e(formatTanggal(date('Y-m-d'), false)) : 'Belum ada data penjualan' ?></span></div>
  <div class="kpi"><span class="lbl">Jumlah transaksi hari ini</span><span class="val"><?= $ringkasan['jumlah_transaksi'] ?></span>
    <span class="note"><?php if ($ringkasan['transaksi_terakhir']): ?>Terakhir pukul <?= e(date('H.i', strtotime($ringkasan['transaksi_terakhir']['waktu_transaksi']))) ?> oleh <?= e($ringkasan['transaksi_terakhir']['nama_pencatat']) ?><?php else: ?>Belum ada data penjualan<?php endif; ?></span></div>
  <div class="kpi"><span class="lbl">Produk perlu dibeli</span><span class="val warn-text"><?= count($stokMenipis) ?></span>
    <span class="note"><?= $jumlahHabis ?> habis · <?= count($stokMenipis) - $jumlahHabis ?> menipis</span></div>
</div>

<div class="grid2">
  <div class="panel">
    <div class="panel-head"><h2>Produk terlaris bulan ini</h2><span class="muted small">maks. 5, berdasarkan unit terjual</span></div>
    <?php if ($terlaris): ?>
      <?php foreach ($terlaris as $i => $p): ?>
        <div class="rank"><span class="n"><?= $i + 1 ?></span><span><?= e($p['nama_produk']) ?></span><b><?= (int) $p['unit_terjual'] ?> <?= e($p['satuan']) ?></b>
          <div class="bar"><i style="width:<?= round($p['unit_terjual'] / $unitTertinggi * 100) ?>%"></i></div></div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="empty">Belum ada data penjualan bulan ini.</div>
    <?php endif; ?>
  </div>
  <div class="panel">
    <div class="panel-head"><h2>Stok menipis dan habis</h2><a href="produk_stok.php" class="btn sec sm">Buka Produk &amp; Stok</a></div>
    <div class="tbl-wrap"><table>
      <thead><tr><th>Produk</th><th class="num">Stok</th><th class="num">Min.</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($stokMenipis as $p): ?>
        <tr><td><?= e($p['nama_produk']) ?></td><td class="num"><?= (int) $p['stok'] ?></td><td class="num"><?= (int) $p['stok_minimum'] ?></td><td><?= badgeStatusStok($p['status_stok']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$stokMenipis): ?><tr><td colspan="4"><div class="empty">Semua stok produk masih aman.</div></td></tr><?php endif; ?>
      </tbody>
    </table></div>
  </div>
</div>
<?php require __DIR__ . '/views/footer.php'; ?>
