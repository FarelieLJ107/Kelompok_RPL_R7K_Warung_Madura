<?php
/**
 * Kelas entitas Transaksi (CD-01) untuk tabel `transaksi`.
 * Atribut: id_transaksi, no_transaksi, id_pengguna, waktu_transaksi,
 * total_belanja, uang_dibayar, kembalian.
 * Transaksi bersifat permanen: tidak ada method ubah atau hapus (NFR-22).
 */
class Transaksi
{
    private mysqli $db;

    /** Kolom yang ditampilkan di riwayat, ditambah nama pencatat dari tabel pengguna. */
    private const SELECT_DAFTAR = 'SELECT t.id_transaksi, t.no_transaksi, t.id_pengguna, t.waktu_transaksi,
            t.total_belanja, t.uang_dibayar, t.kembalian, p.nama AS nama_pencatat
       FROM transaksi t JOIN pengguna p ON p.id_pengguna = t.id_pengguna';

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    /**
     * Membuat nomor transaksi berikutnya dengan format TRX-YYYYMMDD-NNNN (keputusan Tugas 6).
     * Dipanggil di dalam transaksi database; keunikan dijaga juga oleh UNIQUE KEY.
     */
    public function buatNomorTransaksi(string $tanggal): string
    {
        $awalan = 'TRX-' . str_replace('-', '', $tanggal) . '-';
        $pola = $awalan . '%';
        $stmt = $this->db->prepare('SELECT MAX(no_transaksi) FROM transaksi WHERE no_transaksi LIKE ? FOR UPDATE');
        $stmt->bind_param('s', $pola);
        $stmt->execute();
        $terakhir = $stmt->get_result()->fetch_row()[0];
        $urutan = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;
        return $awalan . str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }

    /** SD-04: menyimpan transaksi dan mengembalikan id_transaksi (FR-19). */
    public function simpan(array $dataTransaksi): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO transaksi (no_transaksi, id_pengguna, waktu_transaksi, total_belanja, uang_dibayar, kembalian)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('sisiii', $dataTransaksi['no_transaksi'], $dataTransaksi['id_pengguna'],
            $dataTransaksi['waktu_transaksi'], $dataTransaksi['total_belanja'],
            $dataTransaksi['uang_dibayar'], $dataTransaksi['kembalian']);
        $stmt->execute();
        return (int) $this->db->insert_id;
    }

    /** SD-07, SD-11: satu transaksi untuk struk atau detail. */
    public function getById(int $idTransaksi): ?array
    {
        $stmt = $this->db->prepare(self::SELECT_DAFTAR . ' WHERE t.id_transaksi = ?');
        $stmt->bind_param('i', $idTransaksi);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    /** SD-09: seluruh transaksi, terbaru di atas (Pemilik, FR-22). */
    public function getSemua(): array
    {
        return $this->db->query(self::SELECT_DAFTAR . ' ORDER BY t.waktu_transaksi DESC, t.id_transaksi DESC')
            ->fetch_all(MYSQLI_ASSOC);
    }

    /** SD-09: transaksi yang dicatat satu akun (Pegawai, FR-25). */
    public function getByPengguna(int $idPengguna): array
    {
        $stmt = $this->db->prepare(self::SELECT_DAFTAR . ' WHERE t.id_pengguna = ? ORDER BY t.waktu_transaksi DESC, t.id_transaksi DESC');
        $stmt->bind_param('i', $idPengguna);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * SD-10: transaksi pada rentang tanggal (FR-23).
     * $idPengguna = null untuk Pemilik (semua transaksi), berisi id untuk Pegawai.
     */
    public function getByPeriode(string $tglAwal, string $tglAkhir, ?int $idPengguna): array
    {
        $sql = self::SELECT_DAFTAR . ' WHERE DATE(t.waktu_transaksi) BETWEEN ? AND ?';
        if ($idPengguna !== null) {
            $sql .= ' AND t.id_pengguna = ?';
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY t.waktu_transaksi DESC, t.id_transaksi DESC');
        if ($idPengguna !== null) {
            $stmt->bind_param('ssi', $tglAwal, $tglAkhir, $idPengguna);
        } else {
            $stmt->bind_param('ss', $tglAwal, $tglAkhir);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** SD-03: total penjualan dan jumlah transaksi hari berjalan, beserta transaksi terakhir (FR-09). */
    public function getRingkasanHariIni(): array
    {
        $baris = $this->db->query(
            'SELECT COALESCE(SUM(total_belanja), 0) AS total_penjualan, COUNT(*) AS jumlah_transaksi
               FROM transaksi WHERE DATE(waktu_transaksi) = CURDATE()'
        )->fetch_assoc();
        $terakhir = $this->db->query(
            self::SELECT_DAFTAR . ' WHERE DATE(t.waktu_transaksi) = CURDATE() ORDER BY t.waktu_transaksi DESC, t.id_transaksi DESC LIMIT 1'
        )->fetch_assoc();
        return [
            'total_penjualan'    => (int) $baris['total_penjualan'],
            'jumlah_transaksi'   => (int) $baris['jumlah_transaksi'],
            'transaksi_terakhir' => $terakhir ?: null,
        ];
    }

    /**
     * SD-17, SD-18: total pendapatan, jumlah transaksi, dan unit terjual pada periode (FR-36).
     * @param array $periode ['awal' => 'YYYY-MM-DD', 'akhir' => 'YYYY-MM-DD']
     */
    public function getRingkasan(array $periode): array
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(t.total_belanja), 0) AS total_pendapatan,
                    COUNT(*) AS jumlah_transaksi,
                    COALESCE(SUM((SELECT SUM(d.jumlah) FROM detail_transaksi d WHERE d.id_transaksi = t.id_transaksi)), 0) AS unit_terjual
               FROM transaksi t WHERE DATE(t.waktu_transaksi) BETWEEN ? AND ?'
        );
        $stmt->bind_param('ss', $periode['awal'], $periode['akhir']);
        $stmt->execute();
        return array_map('intval', $stmt->get_result()->fetch_assoc());
    }
}
