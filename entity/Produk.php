<?php
/**
 * Kelas entitas Produk (CD-01) untuk tabel `produk`.
 * Atribut: id_produk, kode_produk, nama_produk, satuan, harga_jual, stok,
 * stok_minimum, dihapus_pada, dan atribut turunan /status_stok (tidak disimpan).
 * Produk yang dihapus memakai soft delete agar riwayat dan laporan tetap utuh (FR-31).
 */
class Produk
{
    private mysqli $db;

    private const KOLOM = 'id_produk, kode_produk, nama_produk, satuan, harga_jual, stok, stok_minimum';

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    /** SD-12: semua produk yang belum dihapus. */
    public function getSemua(): array
    {
        $hasil = $this->db->query('SELECT ' . self::KOLOM . ' FROM produk WHERE dihapus_pada IS NULL ORDER BY kode_produk');
        return $hasil->fetch_all(MYSQLI_ASSOC);
    }

    /** SD-14: satu produk untuk form ubah / tambah stok. */
    public function getById(int $idProduk): ?array
    {
        $stmt = $this->db->prepare('SELECT ' . self::KOLOM . ' FROM produk WHERE id_produk = ? AND dihapus_pada IS NULL');
        $stmt->bind_param('i', $idProduk);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    /** SD-05: pencarian berdasarkan kode atau nama produk (FR-12, FR-32). */
    public function cariByKodeAtauNama(string $kataKunci): array
    {
        $pola = '%' . $kataKunci . '%';
        $stmt = $this->db->prepare(
            'SELECT ' . self::KOLOM . ' FROM produk
              WHERE dihapus_pada IS NULL AND (kode_produk LIKE ? OR nama_produk LIKE ?)
              ORDER BY nama_produk LIMIT 50'
        );
        $stmt->bind_param('ss', $pola, $pola);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * SD-13, SD-14: memeriksa kode belum dipakai produk lain.
     * $idProduk bernilai null saat tambah; saat ubah, produk itu sendiri dikecualikan.
     */
    public function cekKodeUnik(string $kode, ?int $idProduk): bool
    {
        $idKecuali = $idProduk ?? 0;
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM produk WHERE kode_produk = ? AND id_produk <> ?');
        $stmt->bind_param('si', $kode, $idKecuali);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_row()[0] === 0;
    }

    /** SD-13: menyimpan produk baru. */
    public function simpan(array $data): bool
    {
        $stmt = $this->db->prepare(
            'INSERT INTO produk (kode_produk, nama_produk, satuan, harga_jual, stok, stok_minimum) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('sssiii', $data['kode_produk'], $data['nama_produk'], $data['satuan'],
            $data['harga_jual'], $data['stok'], $data['stok_minimum']);
        return $stmt->execute();
    }

    /** SD-14: memperbarui data produk, termasuk koreksi stok (FR-29). */
    public function update(int $idProduk, array $data): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE produk SET kode_produk = ?, nama_produk = ?, satuan = ?, harga_jual = ?, stok = ?, stok_minimum = ?
              WHERE id_produk = ? AND dihapus_pada IS NULL'
        );
        $stmt->bind_param('sssiiii', $data['kode_produk'], $data['nama_produk'], $data['satuan'],
            $data['harga_jual'], $data['stok'], $data['stok_minimum'], $idProduk);
        $stmt->execute();
        return $stmt->errno === 0;
    }

    /** SD-15: soft delete produk (SM-03 Terdaftar → Produk Dihapus). */
    public function hapus(int $idProduk): bool
    {
        $stmt = $this->db->prepare('UPDATE produk SET dihapus_pada = NOW() WHERE id_produk = ? AND dihapus_pada IS NULL');
        $stmt->bind_param('i', $idProduk);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }

    /** SD-16: menambah stok saat barang masuk (FR-30). */
    public function tambahStok(int $idProduk, int $jumlah): bool
    {
        $stmt = $this->db->prepare('UPDATE produk SET stok = stok + ? WHERE id_produk = ? AND dihapus_pada IS NULL');
        $stmt->bind_param('ii', $jumlah, $idProduk);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }

    /**
     * SD-04: memeriksa ulang stok setiap item sebelum transaksi disimpan (NFR-05).
     * Baris produk dikunci (FOR UPDATE) sampai transaksi database selesai, sehingga
     * dua kasir yang menjual produk sama secara bersamaan tidak membuat stok negatif.
     *
     * @param array $daftarBelanja [id_produk => jumlah]
     * @return array [id_produk => data produk] untuk produk yang ditemukan dan belum dihapus
     */
    public function cekStok(array $daftarBelanja): array
    {
        $stmt = $this->db->prepare('SELECT ' . self::KOLOM . ' FROM produk WHERE id_produk = ? AND dihapus_pada IS NULL FOR UPDATE');
        $hasil = [];
        foreach (array_keys($daftarBelanja) as $idProduk) {
            $stmt->bind_param('i', $idProduk);
            $stmt->execute();
            $baris = $stmt->get_result()->fetch_assoc();
            if ($baris) {
                $hasil[(int) $baris['id_produk']] = $baris;
            }
        }
        return $hasil;
    }

    /** SD-04: mengurangi stok saat transaksi tersimpan (FR-20); gagal jika stok tidak cukup (NFR-25). */
    public function kurangiStok(int $idProduk, int $jumlah): bool
    {
        $stmt = $this->db->prepare('UPDATE produk SET stok = stok - ? WHERE id_produk = ? AND stok >= ?');
        $stmt->bind_param('iii', $jumlah, $idProduk, $jumlah);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }

    /** SD-03, SD-17: produk dengan stok <= stok minimum, termasuk yang habis (FR-11, FR-39). */
    public function getStokMenipis(): array
    {
        $hasil = $this->db->query(
            'SELECT ' . self::KOLOM . ' FROM produk
              WHERE dihapus_pada IS NULL AND stok <= stok_minimum ORDER BY stok, nama_produk'
        );
        return $hasil->fetch_all(MYSQLI_ASSOC);
    }
}
