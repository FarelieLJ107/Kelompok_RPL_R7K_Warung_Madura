<?php
/**
 * Pengaturan dan pembuatan koneksi database MySQL (mysqli).
 * Artifact "config/database.php" pada Deployment Diagram DD-01 (Tugas 7).
 *
 * Sesuaikan nilai di bawah dengan MySQL pada XAMPP komputer warung.
 * Disarankan memakai user MySQL khusus aplikasi, bukan root.
 */

const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'db_kasir_warung';
const DB_PORT = 3306;

/**
 * Mengembalikan satu koneksi mysqli yang dipakai bersama selama satu request.
 * Jika koneksi gagal, pengguna hanya melihat pesan umum (NFR-14);
 * detail kesalahan dicatat ke log server.
 */
function getKoneksi(): mysqli
{
    static $koneksi = null;
    if ($koneksi instanceof mysqli) {
        return $koneksi;
    }

    // Setiap kesalahan mysqli dilempar sebagai exception agar dapat ditangani.
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $koneksi = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        $koneksi->set_charset('utf8mb4');
        $koneksi->query("SET time_zone = '+07:00'"); // waktu WIB (SRS 6 d)
    } catch (mysqli_sql_exception $e) {
        error_log('Koneksi database gagal: ' . $e->getMessage());
        http_response_code(500);
        exit('Aplikasi belum dapat terhubung ke database. Pastikan MySQL pada XAMPP sudah dijalankan.');
    }
    return $koneksi;
}
