<?php
/**
 * Kelas entitas DetailTransaksi (CD-01) untuk tabel `detail_transaksi`.
 * Atribut: id_detail, id_transaksi, id_produk, harga_jual, jumlah, subtotal.
 * Komposisi dari Transaksi: selalu disimpan bersama transaksinya.
 * Join ke produk sengaja tidak menyaring produk terhapus agar nama produk
 * lama tetap tampil di riwayat dan laporan (FR-31).
 */
class DetailTransaksi
{
    private mysqli $db;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    /**
     * SD-04: menyimpan seluruh item transaksi.
     * @param array $daftarItem daftar ['id_produk', 'harga_jual', 'jumlah', 'subtotal']
     */
    public function simpan(int $idTransaksi, array $daftarItem): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO detail_transaksi (id_transaksi, id_produk, harga_jual, jumlah, subtotal) VALUES (?, ?, ?, ?, ?)'
        );
        foreach ($daftarItem as $item) {
            $stmt->bind_param('iiiii', $idTransaksi, $item['id_produk'], $item['harga_jual'], $item['jumlah'], $item['subtotal']);
            $stmt->execute();
        }
        return true;
    }

    /** SD-07, SD-11: daftar item satu transaksi beserta nama produk. */
    public function getByTransaksi(int $idTransaksi): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.id_detail, d.id_produk, p.kode_produk, p.nama_produk, p.satuan, d.harga_jual, d.jumlah, d.subtotal
               FROM detail_transaksi d JOIN produk p ON p.id_produk = d.id_produk
              WHERE d.id_transaksi = ? ORDER BY d.id_detail'
        );
        $stmt->bind_param('i', $idTransaksi);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * SD-03: produk terlaris berdasarkan unit terjual terbanyak (FR-10).
     * @param array $periode ['awal' => 'YYYY-MM-DD', 'akhir' => 'YYYY-MM-DD']
     */
    public function getProdukTerlaris(array $periode, int $batas): array
    {
        return array_slice($this->getPenjualanPerProduk($periode), 0, $batas);
    }

    /** SD-17, SD-18: unit terjual dan total penjualan per produk, urut unit terbanyak (FR-37, FR-38). */
    public function getPenjualanPerProduk(array $periode): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id_produk, p.kode_produk, p.nama_produk, p.satuan,
                    SUM(d.jumlah) AS unit_terjual, SUM(d.subtotal) AS total_penjualan
               FROM detail_transaksi d
               JOIN transaksi t ON t.id_transaksi = d.id_transaksi
               JOIN produk p ON p.id_produk = d.id_produk
              WHERE DATE(t.waktu_transaksi) BETWEEN ? AND ?
              GROUP BY p.id_produk, p.kode_produk, p.nama_produk, p.satuan
              ORDER BY unit_terjual DESC, total_penjualan DESC, p.nama_produk'
        );
        $stmt->bind_param('ss', $periode['awal'], $periode['akhir']);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
