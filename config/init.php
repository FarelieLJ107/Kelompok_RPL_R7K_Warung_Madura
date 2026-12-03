<?php
/**
 * File awal (bootstrap) yang di-include oleh setiap halaman.
 * Tugasnya: mengatur zona waktu, sesi login yang aman, pemuatan kelas,
 * dan fungsi bantu. Dengan satu file ini, pengaturan tidak ditulis ulang
 * di setiap halaman (prinsip DRY).
 */

date_default_timezone_set('Asia/Jakarta');          // WIB (SRS 6 d)

// Pesan error PHP tidak ditampilkan ke pengguna (NFR-14), hanya dicatat ke log.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

const NAMA_WARUNG   = 'Warung Madura Berkah Bersama';
const ALAMAT_WARUNG = 'Jl. Nusantara Raya No. 59, Beji, Kota Depok';
const BATAS_SESI_DETIK = 30 * 60;                   // NFR-10: 30 menit tidak aktif

// ---------- Sesi login ----------
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_name('KASIRWARUNG');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,      // cookie sesi tidak dapat dibaca JavaScript
    'samesite' => 'Lax',
]);
session_start();

// NFR-10: sesi berakhir otomatis setelah 30 menit tidak aktif.
if (isset($_SESSION['id_pengguna'])) {
    $terakhirAktif = $_SESSION['terakhir_aktif'] ?? time();
    if (time() - $terakhirAktif > BATAS_SESI_DETIK) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['flash'] = ['jenis' => 'warn', 'pesan' => 'Sesi berakhir karena tidak ada aktivitas selama 30 menit. Silakan login kembali.'];
    } else {
        $_SESSION['terakhir_aktif'] = time();
    }
}

// ---------- Pemuatan kelas ----------
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/helper.php';

spl_autoload_register(function (string $namaKelas): void {
    foreach (['controller', 'entity'] as $folder) {
        $file = dirname(__DIR__) . "/$folder/$namaKelas.php";
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});
