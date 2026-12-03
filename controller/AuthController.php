<?php
/**
 * AuthController (CD-02): proses login dan logout.
 * Urutan pesan mengikuti SD-01 (Login) dan SD-02 (Logout) Tugas 4.
 */
class AuthController extends Controller
{
    /**
     * SD-01 pesan "login(username, password)".
     * Mengembalikan true jika berhasil; halaman Login lalu mengarahkan ke halaman awal sesuai peran.
     */
    public function login(string $username, string $password): bool
    {
        // Pesan: getByUsername(username) ke entitas Pengguna (hanya akun aktif, FR-05)
        $pengguna = (new Pengguna($this->db))->getByUsername(trim($username));

        // Pesan ke diri sendiri: verifikasiPassword(password, hash)
        if ($pengguna === null || !$this->verifikasiPassword($password, $pengguna['password'])) {
            return false; // FR-02: pesan gagal tidak menyebut bagian yang salah
        }

        // Pesan ke diri sendiri: buatSesi(idPengguna, peran)
        $this->buatSesi((int) $pengguna['id_pengguna'], $pengguna['peran'], $pengguna['nama']);
        return true;
    }

    /** SD-02 pesan "logout()": mengakhiri sesi dan kembali ke Login (FR-04). */
    public function logout(): void
    {
        $this->hapusSesi();
    }

    /** Halaman awal setelah login: Pemilik ke Dashboard, Pegawai ke Kasir (FR-03). */
    public static function halamanAwal(string $peran): string
    {
        return $peran === 'Pemilik' ? 'dashboard.php' : 'kasir.php';
    }

    private function verifikasiPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash); // NFR-08
    }

    private function buatSesi(int $idPengguna, string $peran, string $nama): void
    {
        session_regenerate_id(true); // mencegah session fixation
        $_SESSION['id_pengguna']    = $idPengguna;
        $_SESSION['peran']          = $peran;
        $_SESSION['nama']           = $nama;
        $_SESSION['terakhir_aktif'] = time();
    }

    private function hapusSesi(): void
    {
        $_SESSION = [];
        $param = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $param['path'], $param['domain'], $param['secure'], $param['httponly']);
        session_destroy();
    }
}
