<?php
/**
 * Fungsi bantu yang dipakai bersama oleh seluruh halaman (prinsip DRY).
 */

/** Meng-escape teks sebelum ditampilkan di HTML untuk mencegah XSS (NFR-12). */
function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Format Rupiah, contoh 12500 menjadi "Rp12.500" (NFR-15). */
function rupiah(int $nilai): string
{
    return 'Rp' . number_format($nilai, 0, ',', '.');
}

/** Format tanggal DD-MM-YYYY dan waktu 24 jam (SRS 6 d). */
function formatTanggal(string $tanggalWaktu, bool $denganJam = true): string
{
    $waktu = strtotime($tanggalWaktu);
    return date($denganJam ? 'd-m-Y H.i' : 'd-m-Y', $waktu);
}

/** Memeriksa format tanggal YYYY-MM-DD dari input type="date". */
function tanggalValid(?string $tanggal): bool
{
    if (!$tanggal || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        return false;
    }
    [$tahun, $bulan, $hari] = array_map('intval', explode('-', $tanggal));
    return checkdate($bulan, $hari, $tahun);
}

/** Mengambil bilangan bulat dari input; mengembalikan null jika bukan bilangan bulat. */
function ambilBilanganBulat($nilai): ?int
{
    $nilai = trim((string) $nilai);
    return preg_match('/^-?\d+$/', $nilai) ? (int) $nilai : null;
}

/** Pindah ke halaman lain lalu menghentikan proses. */
function redirect(string $alamat): void
{
    header('Location: ' . $alamat);
    exit;
}

/** Menyimpan pesan berhasil/gagal untuk ditampilkan sekali di halaman berikutnya. */
function setFlash(string $jenis, string $pesan): void
{
    $_SESSION['flash'] = ['jenis' => $jenis, 'pesan' => $pesan];
}

function ambilFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/** Token CSRF untuk setiap form POST, agar form tidak dapat dikirim dari situs lain. */
function tokenCsrf(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function inputCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(tokenCsrf()) . '">';
}

function cekCsrf(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

/** Status stok turunan (FR-33): Habis jika 0, Menipis jika <= stok minimum, selain itu Tersedia. */
function badgeStatusStok(string $status, string $keterangan = ''): string
{
    $kelas = ['Tersedia' => 'ok', 'Menipis' => 'warn', 'Habis' => 'bad'][$status] ?? 'ok';
    $simbol = ['Tersedia' => '✓', 'Menipis' => '!', 'Habis' => '✕'][$status] ?? '';
    return '<span class="badge ' . $kelas . '">' . $simbol . ' ' . e(trim($status . ' ' . $keterangan)) . '</span>';
}
