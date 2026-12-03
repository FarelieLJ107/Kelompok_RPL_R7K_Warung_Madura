<?php
/**
 * AkunController (CD-02) untuk menu M6 Kelola Akun Pegawai (SD-19 s.d. SD-22).
 * Menu ini hanya mengelola akun berperan Pegawai (FR-45).
 */
class AkunController extends Controller
{
    private const PANJANG_MIN_PASSWORD = 8;   // FR-42

    private array $kesalahan = [];

    public function getKesalahan(): array
    {
        return $this->kesalahan;
    }

    /** SD-19: daftar akun Pegawai (FR-40). */
    public function getDaftarPegawai(): array
    {
        $this->cekHakAkses('Pemilik');
        return (new Pengguna($this->db))->getByPeran('Pegawai');
    }

    /** Satu akun Pegawai untuk form reset password atau konfirmasi hapus. */
    public function getPegawai(int $idPengguna): ?array
    {
        $this->cekHakAkses('Pemilik');
        return (new Pengguna($this->db))->getPegawaiById($idPengguna);
    }

    /** SD-20: tambah akun; peran otomatis Pegawai (FR-41, FR-42). */
    public function tambahAkun(array $data): bool
    {
        $this->cekHakAkses('Pemilik');
        $data = [
            'nama'     => trim((string) ($data['nama'] ?? '')),
            'username' => strtolower(trim((string) ($data['username'] ?? ''))),
            'password' => (string) ($data['password'] ?? ''),
        ];
        if (!$this->validasiData($data)) {
            return false;
        }
        $hash = $this->hashPassword($data['password']);
        return (new Pengguna($this->db))->simpan($data['nama'], $data['username'], $hash, 'Pegawai');
    }

    /** SD-21: reset password akun Pegawai (FR-43). */
    public function resetPassword(int $idPengguna, string $password): bool
    {
        $this->cekHakAkses('Pemilik');
        $this->kesalahan = [];
        if (!$this->validasiPassword($password)) {
            return false;
        }
        if (!(new Pengguna($this->db))->updatePassword($idPengguna, $this->hashPassword($password))) {
            $this->kesalahan['umum'] = 'Akun Pegawai tidak ditemukan.';
            return false;
        }
        return true;
    }

    /** SD-22: hapus akun Pegawai setelah konfirmasi; transaksinya tetap tersimpan (FR-44). */
    public function hapusAkun(int $idPengguna): bool
    {
        $this->cekHakAkses('Pemilik');
        return (new Pengguna($this->db))->hapus($idPengguna);
    }

    /** FR-42: kolom wajib terisi, username unik dan tanpa spasi, password minimal 8 karakter. */
    private function validasiData(array $data): bool
    {
        $this->kesalahan = [];
        if ($data['nama'] === '') {
            $this->kesalahan['nama'] = 'Wajib diisi.';
        } elseif (mb_strlen($data['nama']) > 100) {
            $this->kesalahan['nama'] = 'Maksimal 100 karakter.';
        }
        if ($data['username'] === '') {
            $this->kesalahan['username'] = 'Wajib diisi.';
        } elseif (!preg_match('/^[a-z0-9._]{3,50}$/', $data['username'])) {
            $this->kesalahan['username'] = 'Gunakan 3–50 huruf kecil, angka, titik, atau garis bawah, tanpa spasi.';
        } elseif (!(new Pengguna($this->db))->cekUsernameUnik($data['username'])) {
            $this->kesalahan['username'] = 'Username sudah digunakan.';
        }
        $this->validasiPassword($data['password']);
        return $this->kesalahan === [];
    }

    private function validasiPassword(string $password): bool
    {
        if (mb_strlen($password) < self::PANJANG_MIN_PASSWORD) {
            $this->kesalahan['password'] = 'Password minimal ' . self::PANJANG_MIN_PASSWORD . ' karakter.';
            return false;
        }
        if (strlen($password) > 72) { // batas bcrypt
            $this->kesalahan['password'] = 'Password maksimal 72 karakter.';
            return false;
        }
        return true;
    }

    private function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT); // NFR-08
    }
}
