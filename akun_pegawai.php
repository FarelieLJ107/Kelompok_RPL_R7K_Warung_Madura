<?php
/**
 * M6 Kelola Akun Pegawai (wireframe WF-08, AkunPegawaiUI) — UC-19 s.d. UC-22, SD-19 s.d. SD-22.
 * Khusus Pemilik; hanya mengelola akun berperan Pegawai (FR-45).
 * Aksi: ?aksi=tambah | reset&id= | hapus&id=
 */
require __DIR__ . '/config/init.php';

$controller = new AkunController();
$aksi = (string) ($_GET['aksi'] ?? '');
$idPengguna = ambilBilanganBulat($_GET['id'] ?? '') ?? 0;
$kesalahan = [];
$input = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!cekCsrf()) {
        setFlash('bad', 'Sesi formulir sudah tidak berlaku. Silakan ulangi.');
        redirect('akun_pegawai.php');
    }
    $input = $_POST;
    $berhasil = false;
    $pesan = '';
    switch ($aksi) {
        case 'tambah':
            $berhasil = $controller->tambahAkun($input);                                  // SD-20
            $pesan = 'Akun Pegawai berhasil ditambahkan.';
            break;
        case 'reset':
            $berhasil = $controller->resetPassword($idPengguna, (string) ($input['password'] ?? '')); // SD-21
            $pesan = 'Password berhasil direset. Sampaikan password baru langsung kepada Pegawai.';
            break;
        case 'hapus':
            $berhasil = $controller->hapusAkun($idPengguna);                              // SD-22
            if (!$berhasil) {
                setFlash('bad', 'Akun Pegawai tidak ditemukan.');
                redirect('akun_pegawai.php');
            }
            $pesan = 'Akun Pegawai berhasil dihapus.';
            break;
    }
    if ($berhasil) {
        setFlash('ok', $pesan);
        redirect('akun_pegawai.php');
    }
    $kesalahan = $controller->getKesalahan();
}

$daftarPegawai = $controller->getDaftarPegawai();                                          // SD-19
$pegawaiDipilih = in_array($aksi, ['reset', 'hapus'], true) ? $controller->getPegawai($idPengguna) : null;
if (in_array($aksi, ['reset', 'hapus'], true) && $pegawaiDipilih === null) {
    setFlash('bad', 'Akun Pegawai tidak ditemukan.');   // termasuk upaya membuka akun Pemilik (FR-45)
    redirect('akun_pegawai.php');
}

function kolomAkun(string $nama, string $label, array $nilai, array $kesalahan, string $tipe = 'text', string $petunjuk = ''): string
{
    $salah = $kesalahan[$nama] ?? '';
    $isi = $tipe === 'password' ? '' : e($nilai[$nama] ?? '');   // password tidak pernah ditampilkan ulang
    return '<div class="field"><label for="a_' . $nama . '">' . e($label) . '</label>'
        . '<input type="' . $tipe . '" id="a_' . $nama . '" name="' . $nama . '" value="' . $isi . '"'
        . ($tipe === 'password' ? ' autocomplete="new-password"' : '') . ' class="' . ($salah ? 'invalid' : '') . '">'
        . ($salah ? '<span class="err">' . e($salah) . '</span>' : ($petunjuk ? '<span class="hint">' . e($petunjuk) . '</span>' : ''))
        . '</div>';
}

$judulHalaman = 'Kelola Akun Pegawai';
$subJudul = 'Akun untuk Pegawai warung';
$menuAktif = 'akun';
require __DIR__ . '/views/header.php';
?>
<?php if ($aksi === 'tambah'): ?>
  <form class="panel form-panel" method="post" action="akun_pegawai.php?aksi=tambah" novalidate>
    <?= inputCsrf() ?>
    <h2>Tambah Akun Pegawai</h2>
    <?php if ($kesalahan): ?><div class="alert bad" role="alert">⚠ Data belum dapat disimpan. Periksa kolom yang ditandai.</div><?php endif; ?>
    <?= kolomAkun('nama', 'Nama *', $input, $kesalahan) ?>
    <?= kolomAkun('username', 'Username *', $input, $kesalahan, 'text', 'Huruf kecil, angka, titik, atau garis bawah, tanpa spasi.') ?>
    <?= kolomAkun('password', 'Password *', $input, $kesalahan, 'password', 'Minimal 8 karakter.') ?>
    <span class="muted small">Peran akun otomatis ditetapkan sebagai Pegawai.</span>
    <div class="foot"><a class="btn sec" href="akun_pegawai.php">Batal</a><button class="btn" type="submit">Simpan</button></div>
  </form>
<?php elseif ($aksi === 'reset'): ?>
  <form class="panel form-panel" method="post" action="akun_pegawai.php?aksi=reset&id=<?= $idPengguna ?>" novalidate>
    <?= inputCsrf() ?>
    <h2>Reset Password</h2>
    <?php if (!empty($kesalahan['umum'])): ?><div class="alert bad" role="alert">⚠ <?= e($kesalahan['umum']) ?></div><?php endif; ?>
    <p>Tetapkan password baru untuk <b><?= e($pegawaiDipilih['nama']) ?></b> (<?= e($pegawaiDipilih['username']) ?>).</p>
    <?= kolomAkun('password', 'Password baru *', $input, $kesalahan, 'password', 'Minimal 8 karakter. Sampaikan password baru langsung kepada Pegawai.') ?>
    <div class="foot"><a class="btn sec" href="akun_pegawai.php">Batal</a><button class="btn" type="submit">Simpan</button></div>
  </form>
<?php elseif ($aksi === 'hapus'): ?>
  <form class="panel form-panel" method="post" action="akun_pegawai.php?aksi=hapus&id=<?= $idPengguna ?>">
    <?= inputCsrf() ?>
    <h2>Hapus akun Pegawai?</h2>
    <p>Akun <b><?= e($pegawaiDipilih['nama']) ?></b> (<?= e($pegawaiDipilih['username']) ?>) tidak dapat dipakai untuk login lagi.
      Transaksi yang pernah dicatat akun ini tetap tersimpan beserta nama pencatatnya.</p>
    <div class="foot"><a class="btn sec" href="akun_pegawai.php">Batal</a><button class="btn danger" type="submit">Ya, Hapus</button></div>
  </form>
<?php endif; ?>

<div class="panel">
  <div class="panel-head"><span class="muted">Akun Pemilik tidak dikelola di menu ini.</span>
    <a class="btn" href="akun_pegawai.php?aksi=tambah">+ Tambah Akun Pegawai</a></div>
  <div class="tbl-wrap"><table>
    <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th class="num">Aksi</th></tr></thead>
    <tbody>
    <?php foreach ($daftarPegawai as $u): ?>
      <tr><td><?= e($u['nama']) ?></td><td><?= e($u['username']) ?></td><td><?= e($u['peran']) ?></td>
        <td><div class="acts">
          <a class="btn sec sm" href="akun_pegawai.php?aksi=reset&id=<?= (int) $u['id_pengguna'] ?>">Reset Password</a>
          <a class="btn ghost-danger sm" href="akun_pegawai.php?aksi=hapus&id=<?= (int) $u['id_pengguna'] ?>">Hapus</a>
        </div></td></tr>
    <?php endforeach; ?>
    <?php if (!$daftarPegawai): ?><tr><td colspan="4"><div class="empty">Belum ada akun Pegawai.</div></td></tr><?php endif; ?>
    </tbody>
  </table></div>
</div>
<?php require __DIR__ . '/views/footer.php'; ?>
