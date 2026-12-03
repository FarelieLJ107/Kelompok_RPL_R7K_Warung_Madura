<?php
/**
 * M2 Kasir (wireframe WF-03, KasirUI + assets/js/kasir.js) — UC-04 s.d. UC-06, SD-04 s.d. SD-06.
 * Dapat dibuka Pemilik dan Pegawai.
 *  - GET  kasir.php                 : menampilkan halaman Kasir
 *  - GET  kasir.php?aksi=cari&q=... : hasil pencarian produk (JSON) untuk kasir.js (SD-05)
 *  - POST kasir.php                 : menyimpan transaksi (SD-04), lalu membuka struk
 */
require __DIR__ . '/config/init.php';

$produkController = new ProdukController();
$transaksiController = new TransaksiController();

// ---- SD-05: pencarian produk tanpa memuat ulang halaman ----
if (($_GET['aksi'] ?? '') === 'cari') {
    $hasil = $produkController->cariProduk((string) ($_GET['q'] ?? ''));
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_map(fn($p) => [
        'id_produk'   => (int) $p['id_produk'],
        'kode_produk' => $p['kode_produk'],
        'nama_produk' => $p['nama_produk'],
        'satuan'      => $p['satuan'],
        'harga_jual'  => (int) $p['harga_jual'],
        'stok'        => (int) $p['stok'],
        'status_stok' => $p['status_stok'],
    ], $hasil), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    exit;
}

// ---- SD-04: simpan transaksi ----
$pesanGagal = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cekCsrf()) {
        $pesanGagal = 'Sesi formulir sudah tidak berlaku. Muat ulang halaman lalu coba lagi.';
    } else {
        // Menyusun daftar belanja [id_produk => jumlah]; produk yang sama digabung.
        $daftarBelanja = [];
        $daftarId = (array) ($_POST['item_id'] ?? []);
        $daftarJumlah = (array) ($_POST['item_jumlah'] ?? []);
        foreach ($daftarId as $i => $id) {
            $idProduk = ambilBilanganBulat($id);
            $jumlah = ambilBilanganBulat($daftarJumlah[$i] ?? '');
            if ($idProduk === null || $jumlah === null) {
                $daftarBelanja = ['tidak_valid' => 0];
                break;
            }
            $daftarBelanja[$idProduk] = ($daftarBelanja[$idProduk] ?? 0) + $jumlah;
        }
        $idTransaksi = $transaksiController->simpanTransaksi($daftarBelanja, $_POST['uang_dibayar'] ?? '');
        if ($idTransaksi > 0) {
            redirect('struk.php?id=' . $idTransaksi . '&baru=1');
        }
        $pesanGagal = $transaksiController->getKesalahan();
    }
} else {
    $produkController->cariProduk(''); // memastikan pengguna sudah login dan berhak membuka Kasir
}

$judulHalaman = 'Kasir';
$subJudul = 'Catat transaksi penjualan tunai';
$menuAktif = 'kasir';
$skrip = 'kasir.js';
require __DIR__ . '/views/header.php';
?>
<?php if ($pesanGagal): ?>
  <div class="alert bad" role="alert" data-gagal="1">⚠ <?= e($pesanGagal) ?> Transaksi belum disimpan.</div>
<?php endif; ?>
<div class="kasir">
  <div class="panel">
    <h2>1. Cari produk</h2>
    <div class="field"><label for="kCari">Kode atau nama produk</label>
      <input type="search" id="kCari" placeholder="Ketik kode (BRG004) atau nama (gula)" autocomplete="off" autofocus></div>
    <div class="alert bad hidden" id="kPesan" role="alert"></div>
    <div class="hasil" id="kHasil"><div class="empty">Hasil pencarian tampil di sini.</div></div>
  </div>

  <form class="panel" id="fTransaksi" method="post" action="kasir.php" novalidate>
    <?= inputCsrf() ?>
    <div class="panel-head"><h2>2. Daftar belanja</h2><span class="muted small" id="kJumlahItem">0 item</span></div>
    <div class="tbl-wrap"><table>
      <thead><tr><th>Produk</th><th class="num">Harga</th><th class="num">Jumlah</th><th class="num">Subtotal</th><th></th></tr></thead>
      <tbody id="kDaftar"></tbody>
    </table></div>
    <div class="total-box">
      <div class="total-row"><span>Total belanja</span><span class="big" id="kTotal">Rp0</span></div>
      <div class="field"><label for="kBayar">3. Uang dibayar (tunai)</label>
        <input type="number" id="kBayar" name="uang_dibayar" min="0" step="1" inputmode="numeric">
        <span class="err hidden" id="kBayarErr">Uang yang dibayar kurang dari total belanja.</span></div>
      <div class="total-row"><span>Kembalian</span><span class="kem" id="kKembalian">—</span></div>
    </div>
    <div id="kInputItem"></div>
    <button class="btn lg" type="submit" id="kSimpan" disabled>Simpan Transaksi</button>
    <span class="muted small">Tombol aktif jika daftar belanja terisi dan uang dibayar ≥ total. Transaksi yang sudah disimpan tidak dapat diubah.</span>
  </form>
</div>
<?php require __DIR__ . '/views/footer.php'; ?>
