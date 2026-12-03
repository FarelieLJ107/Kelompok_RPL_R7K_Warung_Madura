<?php
/**
 * ProdukController (CD-02) untuk menu M4 Produk & Stok dan pencarian di M2 Kasir.
 * Urutan pesan mengikuti SD-05 dan SD-12 s.d. SD-16 Tugas 4.
 */
class ProdukController extends Controller
{
    /** Pesan kesalahan per kolom dari validasi terakhir, untuk ditampilkan di form. */
    private array $kesalahan = [];

    private const MAKS_NILAI = 4294967295; // batas INT UNSIGNED MySQL

    public function getKesalahan(): array
    {
        return $this->kesalahan;
    }

    /** SD-05: pencarian produk di Kasir (Pemilik dan Pegawai), FR-12. */
    public function cariProduk(string $kataKunci): array
    {
        $this->cekHakAkses(['Pemilik', 'Pegawai']);
        $kataKunci = trim($kataKunci);
        if ($kataKunci === '') {
            return [];
        }
        return self::tandaiStatus((new Produk($this->db))->cariByKodeAtauNama($kataKunci));
    }

    /** SD-12: tabel produk beserta status stok (FR-26); dengan kata kunci untuk pencarian di M4 (FR-32). */
    public function getDaftarProduk(string $kataKunci = ''): array
    {
        $this->cekHakAkses('Pemilik');
        $produk = new Produk($this->db);
        $daftar = trim($kataKunci) === '' ? $produk->getSemua() : $produk->cariByKodeAtauNama(trim($kataKunci));
        return self::tandaiStatus($daftar);
    }

    /** SD-14: data satu produk untuk form ubah atau tambah stok. */
    public function getProduk(int $idProduk): ?array
    {
        $this->cekHakAkses('Pemilik');
        $data = (new Produk($this->db))->getById($idProduk);
        return $data ? self::tandaiStatus([$data])[0] : null;
    }

    /** SD-13: tambah produk (FR-27, FR-28). */
    public function tambahProduk(array $data): bool
    {
        $this->cekHakAkses('Pemilik');
        $data = $this->bersihkanData($data);
        if (!$this->validasiData($data, null)) {
            return false;
        }
        return (new Produk($this->db))->simpan($data);
    }

    /** SD-14: ubah produk, termasuk koreksi stok (FR-29). */
    public function ubahProduk(int $idProduk, array $data): bool
    {
        $this->cekHakAkses('Pemilik');
        if ((new Produk($this->db))->getById($idProduk) === null) {
            $this->kesalahan['umum'] = 'Produk tidak ditemukan.';
            return false;
        }
        $data = $this->bersihkanData($data);
        if (!$this->validasiData($data, $idProduk)) {
            return false;
        }
        return (new Produk($this->db))->update($idProduk, $data);
    }

    /** SD-15: hapus produk setelah konfirmasi (FR-31, NFR-06). */
    public function hapusProduk(int $idProduk): bool
    {
        $this->cekHakAkses('Pemilik');
        return (new Produk($this->db))->hapus($idProduk);
    }

    /** SD-16: tambah stok barang masuk (FR-30). */
    public function tambahStok(int $idProduk, $jumlah): bool
    {
        $this->cekHakAkses('Pemilik');
        $jumlah = ambilBilanganBulat($jumlah);
        if (!$this->validasiJumlah($jumlah)) {
            return false;
        }
        if (!(new Produk($this->db))->tambahStok($idProduk, $jumlah)) {
            $this->kesalahan['umum'] = 'Produk tidak ditemukan.';
            return false;
        }
        return true;
    }

    /** Menambahkan atribut turunan status_stok pada setiap baris produk. */
    public static function tandaiStatus(array $daftarProduk): array
    {
        foreach ($daftarProduk as $i => $produk) {
            $daftarProduk[$i]['status_stok'] = self::tentukanStatusStok($produk);
        }
        return $daftarProduk;
    }

    /** Atribut turunan /status_stok (FR-33, SM-03): Habis, Menipis, atau Tersedia. */
    private static function tentukanStatusStok(array $produk): string
    {
        if ((int) $produk['stok'] === 0) {
            return 'Habis';
        }
        return (int) $produk['stok'] <= (int) $produk['stok_minimum'] ? 'Menipis' : 'Tersedia';
    }

    /** Merapikan input form sebelum divalidasi. */
    private function bersihkanData(array $data): array
    {
        return [
            'kode_produk'  => strtoupper(trim((string) ($data['kode_produk'] ?? ''))),
            'nama_produk'  => trim((string) ($data['nama_produk'] ?? '')),
            'satuan'       => trim((string) ($data['satuan'] ?? '')),
            'harga_jual'   => ambilBilanganBulat($data['harga_jual'] ?? ''),
            'stok'         => ambilBilanganBulat($data['stok'] ?? ''),
            'stok_minimum' => ambilBilanganBulat($data['stok_minimum'] ?? ''),
        ];
    }

    /** FR-28: kolom wajib terisi, kode unik, harga > 0, stok dan stok minimum bilangan bulat >= 0. */
    private function validasiData(array $data, ?int $idProduk): bool
    {
        $this->kesalahan = [];
        $panjangMaks = ['kode_produk' => 20, 'nama_produk' => 100, 'satuan' => 20];
        foreach ($panjangMaks as $kolom => $maks) {
            if ($data[$kolom] === '') {
                $this->kesalahan[$kolom] = 'Wajib diisi.';
            } elseif (mb_strlen($data[$kolom]) > $maks) {
                $this->kesalahan[$kolom] = "Maksimal $maks karakter.";
            }
        }
        if ($data['harga_jual'] === null || $data['harga_jual'] <= 0 || $data['harga_jual'] > self::MAKS_NILAI) {
            $this->kesalahan['harga_jual'] = 'Harga jual harus bilangan bulat lebih dari 0.';
        }
        foreach (['stok' => 'Stok', 'stok_minimum' => 'Stok minimum'] as $kolom => $label) {
            if ($data[$kolom] === null || $data[$kolom] < 0 || $data[$kolom] > self::MAKS_NILAI) {
                $this->kesalahan[$kolom] = "$label harus bilangan bulat minimal 0.";
            }
        }
        if (!isset($this->kesalahan['kode_produk']) && !(new Produk($this->db))->cekKodeUnik($data['kode_produk'], $idProduk)) {
            $this->kesalahan['kode_produk'] = 'Kode produk sudah terdaftar.';
        }
        return $this->kesalahan === [];
    }

    /** FR-30: jumlah barang masuk berupa bilangan bulat minimal 1. */
    private function validasiJumlah(?int $jumlah): bool
    {
        $this->kesalahan = [];
        if ($jumlah === null || $jumlah < 1 || $jumlah > self::MAKS_NILAI) {
            $this->kesalahan['jumlah'] = 'Jumlah minimal 1 (bilangan bulat).';
            return false;
        }
        return true;
    }
}
