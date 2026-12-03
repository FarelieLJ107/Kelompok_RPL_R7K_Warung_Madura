<?php
/**
 * M4 Produk & Stok (wireframe WF-06, ProdukUI) — UC-05, UC-12 s.d. UC-16, SD-05, SD-12 s.d. SD-16.
 * Khusus Pemilik. Aksi: ?aksi=tambah | ubah&id= | stok&id= | hapus&id=
 */
require __DIR__ . '/config/init.php';

$controller = new ProdukController();
$aksi = (string) ($_GET['aksi'] ?? '');
$idProduk = ambilBilanganBulat($_GET['id'] ?? '') ?? 0;
$kataKunci = (string) ($_GET['q'] ?? '');
$kesalahan = [];
$input = [];

// ---- Proses form (POST) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cekCsrf()) {
        setFlash('bad', 'Sesi formulir sudah tidak berlaku. Silakan ulangi.');
        redirect('produk_stok.php');
    }
    $input = $_POST;
    $berhasil = false;
    $pesan = '';
    switch ($aksi) {
        case 'tambah':
            $berhasil = $controller->tambahProduk($input);                  // SD-13
            $pesan = 'Produk berhasil ditambahkan.';
            break;
        case 'ubah':
            $berhasil = $controller->ubahProduk($idProduk, $input);         // SD-14
            $pesan = 'Data produk berhasil diubah.';
            break;
        case 'stok':
            $berhasil = $controller->tambahStok($idProduk, $input['jumlah'] ?? ''); // SD-16
            $pesan = 'Stok berhasil ditambahkan.';
            break;
        case 'hapus':
            $berhasil = $controller->hapusProduk($idProduk);                // SD-15
            $pesan = $berhasil ? 'Produk berhasil dihapus.' : 'Produk tidak ditemukan.';
            if (!$berhasil) {
                setFlash('bad', $pesan);
                redirect('produk_stok.php');
            }
            break;
    }
    if ($berhasil) {
        setFlash('ok', $pesan);
        redirect('produk_stok.php');
    }
    $kesalahan = $controller->getKesalahan();
}

$daftar = $controller->getDaftarProduk($kataKunci);                  // SD-12 / SD-05 (memeriksa hak akses)
$produkDipilih = in_array($aksi, ['ubah', 'stok', 'hapus'], true) ? $controller->getProduk($idProduk) : null;
if (in_array($aksi, ['ubah', 'stok', 'hapus'], true) && $produkDipilih === null) {
    setFlash('bad', 'Produk tidak ditemukan.');
    redirect('produk_stok.php');
}
// Nilai awal form: input terakhir jika gagal, data produk saat ubah, atau kosong saat tambah.
$nilai = $input ?: ($aksi === 'ubah' ? $produkDipilih : []);
$jumlahStatus = array_count_values(array_column($controller->getDaftarProduk(), 'status_stok'));

/** Menampilkan satu kolom form beserta pesan kesalahannya. */
function kolomForm(string $nama, string $label, array $nilai, array $kesalahan, string $tipe = 'text', string $petunjuk = ''): string
{
    $salah = $kesalahan[$nama] ?? '';
    $atributAngka = $tipe === 'number' ? ' min="0" step="1" inputmode="numeric"' : '';
    return '<div class="field"><label for="f_' . $nama . '">' . e($label) . '</label>'
        . '<input type="' . $tipe . '" id="f_' . $nama . '" name="' . $nama . '" value="' . e($nilai[$nama] ?? '') . '"' . $atributAngka
        . ' class="' . ($salah ? 'invalid' : '') . '">'
        . ($salah ? '<span class="err">' . e($salah) . '</span>' : ($petunjuk ? '<span class="hint">' . e($petunjuk) . '</span>' : ''))
        . '</div>';
}

$judulHalaman = 'Produk & Stok';
$subJudul = 'Data barang dan persediaan';
$menuAktif = 'produk';
require __DIR__ . '/views/header.php';
?>
<?php if ($aksi === 'tambah' || $aksi === 'ubah'): ?>
  <form class="panel form-panel" method="post" action="produk_stok.php?aksi=<?= e($aksi) ?><?= $aksi === 'ubah' ? '&id=' . $idProduk : '' ?>" novalidate>
    <?= inputCsrf() ?>
    <h2><?= $aksi === 'tambah' ? 'Tambah Produk' : 'Ubah Produk' ?></h2>
    <?php if ($kesalahan): ?><div class="alert bad" role="alert">⚠ <?= e($kesalahan['umum'] ?? 'Data belum dapat disimpan. Periksa kolom yang ditandai.') ?></div><?php endif; ?>
    <div class="grid2 tight">
      <?= kolomForm('kode_produk', 'Kode produk *', $nilai, $kesalahan, 'text', 'Harus unik, contoh BRG011.') ?>
      <?= kolomForm('nama_produk', 'Nama produk *', $nilai, $kesalahan) ?>
      <?= kolomForm('satuan', 'Satuan *', $nilai, $kesalahan, 'text', 'Contoh: bungkus, botol, kg.') ?>
      <?= kolomForm('harga_jual', 'Harga jual (Rp) *', $nilai, $kesalahan, 'number') ?>
      <?= kolomForm('stok', $aksi === 'tambah' ? 'Stok awal *' : 'Stok (koreksi) *', $nilai, $kesalahan, 'number', 'Bilangan bulat ≥ 0.') ?>
      <?= kolomForm('stok_minimum', 'Stok minimum *', $nilai, $kesalahan, 'number', 'Batas penanda stok menipis.') ?>
    </div>
    <div class="foot"><a class="btn sec" href="produk_stok.php">Batal</a><button class="btn" type="submit">Simpan</button></div>
  </form>
<?php elseif ($aksi === 'stok'): ?>
  <form class="panel form-panel" method="post" action="produk_stok.php?aksi=stok&id=<?= $idProduk ?>" novalidate>
    <?= inputCsrf() ?>
    <h2>Tambah Stok</h2>
    <div class="info-box"><b><?= e($produkDipilih['nama_produk']) ?></b>
      <span class="muted small"><?= e($produkDipilih['kode_produk']) ?> · stok saat ini <?= (int) $produkDipilih['stok'] ?> <?= e($produkDipilih['satuan']) ?> · <?= badgeStatusStok($produkDipilih['status_stok']) ?></span></div>
    <?= kolomForm('jumlah', 'Jumlah barang masuk *', $input, $kesalahan, 'number', 'Bilangan bulat minimal 1.') ?>
    <div class="foot"><a class="btn sec" href="produk_stok.php">Batal</a><button class="btn" type="submit">Simpan</button></div>
  </form>
<?php elseif ($aksi === 'hapus'): ?>
  <form class="panel form-panel" method="post" action="produk_stok.php?aksi=hapus&id=<?= $idProduk ?>">
    <?= inputCsrf() ?>
    <h2>Hapus produk?</h2>
    <p>Produk <b><?= e($produkDipilih['nama_produk']) ?></b> (<?= e($produkDipilih['kode_produk']) ?>) akan dihapus dari daftar produk.
      Transaksi lama yang memuat produk ini tetap tampil di Riwayat Transaksi dan Laporan.</p>
    <div class="foot"><a class="btn sec" href="produk_stok.php">Batal</a><button class="btn danger" type="submit">Ya, Hapus</button></div>
  </form>
<?php endif; ?>

<div class="panel">
  <div class="panel-head">
    <form class="filter" method="get" action="produk_stok.php">
      <div class="field wide"><label for="q">Cari produk</label><input type="search" id="q" name="q" placeholder="Kode atau nama produk" value="<?= e($kataKunci) ?>"></div>
      <button class="btn sec" type="submit">Cari</button>
      <?php if ($kataKunci !== ''): ?><a class="btn sec" href="produk_stok.php">Reset</a><?php endif; ?>
    </form>
    <a class="btn" href="produk_stok.php?aksi=tambah">+ Tambah Produk</a>
  </div>
  <div class="badges">
    <?= badgeStatusStok('Tersedia', (string) ($jumlahStatus['Tersedia'] ?? 0)) ?>
    <?= badgeStatusStok('Menipis', (string) ($jumlahStatus['Menipis'] ?? 0)) ?>
    <?= badgeStatusStok('Habis', (string) ($jumlahStatus['Habis'] ?? 0)) ?>
  </div>
  <div class="tbl-wrap"><table>
    <thead><tr><th>Kode</th><th>Nama Produk</th><th>Satuan</th><th class="num">Harga Jual</th><th class="num">Stok</th><th class="num">Stok Min.</th><th>Status</th><th class="num">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($daftar as $p): ?>
      <tr><td><?= e($p['kode_produk']) ?></td><td><?= e($p['nama_produk']) ?></td><td><?= e($p['satuan']) ?></td>
        <td class="num"><?= rupiah((int) $p['harga_jual']) ?></td><td class="num"><?= (int) $p['stok'] ?></td><td class="num"><?= (int) $p['stok_minimum'] ?></td>
        <td><?= badgeStatusStok($p['status_stok']) ?></td>
        <td><div class="acts">
          <a class="btn sec sm" href="produk_stok.php?aksi=ubah&id=<?= (int) $p['id_produk'] ?>">Ubah</a>
          <a class="btn sec sm" href="produk_stok.php?aksi=stok&id=<?= (int) $p['id_produk'] ?>">+ Stok</a>
          <a class="btn ghost-danger sm" href="produk_stok.php?aksi=hapus&id=<?= (int) $p['id_produk'] ?>">Hapus</a>
        </div></td></tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="8"><div class="empty"><?= $kataKunci !== '' ? 'Produk tidak ditemukan.' : 'Belum ada produk.' ?></div></td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php require __DIR__ . '/views/footer.php'; ?>
