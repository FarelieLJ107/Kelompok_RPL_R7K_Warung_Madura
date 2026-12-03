<?php
/**
 * TransaksiController (CD-02) untuk menu M2 Kasir dan M3 Riwayat Transaksi.
 * simpanTransaksi() mengikuti urutan pesan Sequence Diagram SD-04 Tugas 4.
 */
class TransaksiController extends Controller
{
    private const MAKS_NILAI = 4294967295; // batas INT UNSIGNED MySQL

    private string $kesalahan = '';

    public function getKesalahan(): string
    {
        return $this->kesalahan;
    }

    /**
     * SD-04 pesan "simpanTransaksi(daftarBelanja, uangDibayar)".
     * Total, subtotal, dan kembalian dihitung ulang di server dari harga di database,
     * sehingga nilai yang dikirim browser tidak dipercaya begitu saja (NFR-13).
     *
     * @param array $daftarBelanja [id_produk => jumlah]
     * @return int id_transaksi baru, atau 0 jika gagal (pesan di getKesalahan()).
     */
    public function simpanTransaksi(array $daftarBelanja, $uangDibayar): int
    {
        // Pesan ke diri sendiri: cekHakAkses (Kasir untuk Pemilik dan Pegawai)
        $this->cekHakAkses(['Pemilik', 'Pegawai']);

        // Pesan ke diri sendiri: validasiTransaksi(daftarBelanja, uangDibayar) — FR-13, FR-18
        $uangDibayar = ambilBilanganBulat($uangDibayar);
        if (!$this->validasiTransaksi($daftarBelanja, $uangDibayar)) {
            return 0;
        }

        $produk = new Produk($this->db);
        $transaksi = new Transaksi($this->db);
        $this->db->begin_transaction();   // NFR-04: tersimpan seluruhnya atau dibatalkan seluruhnya
        try {
            // Pesan: cekStok(daftarBelanja) ke entitas Produk — NFR-05
            $dataProduk = $produk->cekStok($daftarBelanja);

            $daftarItem = [];
            $totalBelanja = 0;
            foreach ($daftarBelanja as $idProduk => $jumlah) {
                if (!isset($dataProduk[$idProduk])) {
                    return $this->batalkanPenyimpanan('Ada produk yang sudah tidak tersedia. Muat ulang halaman Kasir.');
                }
                $p = $dataProduk[$idProduk];
                if ($jumlah > (int) $p['stok']) {          // FR-16, NFR-25
                    return $this->batalkanPenyimpanan("Stok {$p['nama_produk']} tidak cukup. Sisa stok: {$p['stok']} {$p['satuan']}.");
                }
                $subtotal = (int) $p['harga_jual'] * $jumlah;  // FR-15
                $daftarItem[] = ['id_produk' => $idProduk, 'harga_jual' => (int) $p['harga_jual'], 'jumlah' => $jumlah, 'subtotal' => $subtotal];
                $totalBelanja += $subtotal;
            }
            if ($uangDibayar < $totalBelanja) {             // FR-18, NFR-24
                return $this->batalkanPenyimpanan('Uang yang dibayar kurang dari total belanja.');
            }

            $waktu = date('Y-m-d H:i:s');
            // Pesan: simpan(dataTransaksi) ke entitas Transaksi — FR-19
            $idTransaksi = $transaksi->simpan([
                'no_transaksi'    => $transaksi->buatNomorTransaksi(date('Y-m-d')),
                'id_pengguna'     => $this->getIdPenggunaSesi(),
                'waktu_transaksi' => $waktu,
                'total_belanja'   => $totalBelanja,
                'uang_dibayar'    => $uangDibayar,
                'kembalian'       => $uangDibayar - $totalBelanja, // FR-17
            ]);

            // Pesan: simpan(idTransaksi, daftarItem) ke entitas DetailTransaksi
            (new DetailTransaksi($this->db))->simpan($idTransaksi, $daftarItem);

            // Pesan: kurangiStok(idProduk, jumlah) untuk setiap item — FR-20
            foreach ($daftarItem as $item) {
                if (!$produk->kurangiStok($item['id_produk'], $item['jumlah'])) {
                    return $this->batalkanPenyimpanan('Stok berubah saat transaksi disimpan. Periksa kembali daftar belanja.');
                }
            }

            $this->db->commit();
            return $idTransaksi;
        } catch (mysqli_sql_exception $e) {
            error_log('Simpan transaksi gagal: ' . $e->getMessage());
            return $this->batalkanPenyimpanan('Transaksi gagal disimpan. Silakan coba lagi.');
        }
    }

    /** SD-07: data struk (FR-21, FR-24). Mengembalikan null jika tidak ada atau bukan haknya. */
    public function getStruk(int $idTransaksi): ?array
    {
        $this->cekHakAkses(['Pemilik', 'Pegawai']);
        $dataTransaksi = (new Transaksi($this->db))->getById($idTransaksi);
        if ($dataTransaksi === null || !$this->cekAksesTransaksi($dataTransaksi)) {
            return null;
        }
        $dataTransaksi['items'] = (new DetailTransaksi($this->db))->getByTransaksi($idTransaksi);
        return $dataTransaksi;
    }

    /** SD-11: detail transaksi dari riwayat; isinya sama dengan struk (FR-24). */
    public function getDetail(int $idTransaksi): ?array
    {
        return $this->getStruk($idTransaksi);
    }

    /** SD-09: riwayat sesuai peran — Pemilik semua, Pegawai miliknya (FR-22, FR-25). */
    public function getRiwayat(): array
    {
        $this->cekHakAkses(['Pemilik', 'Pegawai']);
        $transaksi = new Transaksi($this->db);
        return $this->getPeranSesi() === 'Pemilik'
            ? $transaksi->getSemua()
            : $transaksi->getByPengguna($this->getIdPenggunaSesi());
    }

    /** SD-10: penyaringan riwayat berdasarkan rentang tanggal (FR-23). Null jika periode tidak valid. */
    public function filterTransaksi(string $tglAwal, string $tglAkhir): ?array
    {
        $this->cekHakAkses(['Pemilik', 'Pegawai']);
        if (!$this->validasiPeriode($tglAwal, $tglAkhir)) {
            $this->kesalahan = 'Tanggal awal tidak boleh melebihi tanggal akhir.';
            return null;
        }
        $idPengguna = $this->getPeranSesi() === 'Pemilik' ? null : $this->getIdPenggunaSesi();
        return (new Transaksi($this->db))->getByPeriode($tglAwal, $tglAkhir, $idPengguna);
    }

    /** Memeriksa daftar belanja tidak kosong, jumlah bilangan bulat >= 1, dan uang dibayar valid. */
    private function validasiTransaksi(array $daftarBelanja, ?int $uangDibayar): bool
    {
        if ($daftarBelanja === []) {
            $this->kesalahan = 'Daftar belanja masih kosong.';
            return false;
        }
        foreach ($daftarBelanja as $idProduk => $jumlah) {
            if (!is_int($idProduk) || $idProduk < 1 || !is_int($jumlah) || $jumlah < 1 || $jumlah > self::MAKS_NILAI) {
                $this->kesalahan = 'Jumlah setiap barang harus bilangan bulat minimal 1.';
                return false;
            }
        }
        if ($uangDibayar === null || $uangDibayar < 0 || $uangDibayar > self::MAKS_NILAI) {
            $this->kesalahan = 'Uang yang dibayar tidak valid.';
            return false;
        }
        return true;
    }

    /** Membatalkan seluruh perubahan database (rollback) lalu menyimpan pesan penyebabnya. */
    private function batalkanPenyimpanan(string $pesan): int
    {
        $this->db->rollback();
        $this->kesalahan = $pesan;
        return 0;
    }

    /** Pegawai hanya boleh membuka transaksi yang dicatat dengan akunnya (FR-25). */
    private function cekAksesTransaksi(array $dataTransaksi): bool
    {
        return $this->getPeranSesi() === 'Pemilik'
            || (int) $dataTransaksi['id_pengguna'] === $this->getIdPenggunaSesi();
    }
}
