<?php
/**
 * Kelas induk abstrak seluruh controller (CD-02 Tugas 6).
 * Pemeriksaan sesi, hak akses, dan validasi periode ditulis sekali di sini
 * lalu diwarisi oleh enam controller turunan (prinsip DRY).
 */
abstract class Controller
{
    protected mysqli $db;

    public function __construct()
    {
        $this->db = getKoneksi();
    }

    /**
     * Memastikan pengguna sudah login dan perannya termasuk peran yang diizinkan.
     * - Belum login → diarahkan ke halaman Login (FR-08).
     * - Peran tidak berhak → halaman Akses Ditolak, HTTP 403 (FR-07, NFR-09).
     *
     * @param string|array $peran 'Pemilik', 'Pegawai', atau daftar peran yang diizinkan
     */
    protected function cekHakAkses($peran): bool
    {
        if (!isset($_SESSION['id_pengguna'])) {
            redirect('login.php');
        }
        $peranDiizinkan = (array) $peran;
        if (!in_array($this->getPeranSesi(), $peranDiizinkan, true)) {
            http_response_code(403);
            $judulHalaman = 'Akses Ditolak';
            require dirname(__DIR__) . '/views/akses_ditolak.php';
            exit;
        }
        return true;
    }

    /** Membaca peran pengguna dari sesi login. */
    protected function getPeranSesi(): string
    {
        return $_SESSION['peran'] ?? '';
    }

    /** Membaca id pengguna dari sesi login (pencatat transaksi dan filter Pegawai). */
    protected function getIdPenggunaSesi(): int
    {
        return (int) ($_SESSION['id_pengguna'] ?? 0);
    }

    /** Tanggal awal harus valid dan tidak melebihi tanggal akhir (FR-35, SD-10, SD-18). */
    protected function validasiPeriode(string $tglAwal, string $tglAkhir): bool
    {
        return tanggalValid($tglAwal) && tanggalValid($tglAkhir) && $tglAwal <= $tglAkhir;
    }
}
