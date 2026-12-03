<?php
/**
 * Kelas entitas Pengguna (CD-01) untuk tabel `pengguna`.
 * Atribut: id_pengguna, nama, username, password (hash), peran, dihapus_pada.
 * Akun yang dihapus memakai soft delete (dihapus_pada terisi) sehingga
 * nama pencatat pada riwayat transaksi tetap tersimpan (FR-44).
 */
class Pengguna
{
    private mysqli $db;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    /** SD-01: mengambil akun AKTIF berdasarkan username (akun dihapus tidak dapat login, FR-05). */
    public function getByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id_pengguna, nama, username, password, peran
               FROM pengguna WHERE username = ? AND dihapus_pada IS NULL'
        );
        $stmt->bind_param('s', $username);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    /** SD-19: daftar akun aktif dengan peran tertentu (Pegawai). */
    public function getByPeran(string $peran): array
    {
        $stmt = $this->db->prepare(
            'SELECT id_pengguna, nama, username, peran
               FROM pengguna WHERE peran = ? AND dihapus_pada IS NULL ORDER BY nama'
        );
        $stmt->bind_param('s', $peran);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** Mengambil satu akun aktif berperan Pegawai (dipakai sebelum reset/hapus, FR-45). */
    public function getPegawaiById(int $idPengguna): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT id_pengguna, nama, username, peran FROM pengguna
              WHERE id_pengguna = ? AND peran = 'Pegawai' AND dihapus_pada IS NULL"
        );
        $stmt->bind_param('i', $idPengguna);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    /** SD-20: username harus unik, termasuk terhadap akun yang sudah dihapus (keputusan Tugas 6). */
    public function cekUsernameUnik(string $username): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM pengguna WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_row()[0] === 0;
    }

    /** SD-20: menyimpan akun baru. Password yang diterima sudah berupa hash. */
    public function simpan(string $nama, string $username, string $hash, string $peran): bool
    {
        $stmt = $this->db->prepare('INSERT INTO pengguna (nama, username, password, peran) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssss', $nama, $username, $hash, $peran);
        return $stmt->execute();
    }

    /** SD-21: mengganti hash password akun Pegawai aktif (akun Pemilik tidak dapat direset di sini, FR-45). */
    public function updatePassword(int $idPengguna, string $hash): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE pengguna SET password = ?
              WHERE id_pengguna = ? AND peran = 'Pegawai' AND dihapus_pada IS NULL"
        );
        $stmt->bind_param('si', $hash, $idPengguna);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }

    /** SD-22: soft delete akun Pegawai (SM-04 Aktif → Akun Dihapus). */
    public function hapus(int $idPengguna): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE pengguna SET dihapus_pada = NOW()
              WHERE id_pengguna = ? AND peran = 'Pegawai' AND dihapus_pada IS NULL"
        );
        $stmt->bind_param('i', $idPengguna);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }
}
