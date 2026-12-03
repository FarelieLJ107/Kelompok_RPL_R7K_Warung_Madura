# Aplikasi Kasir dan Manajemen Stok Warung

Aplikasi web untuk mencatat transaksi penjualan, mengelola produk dan stok, serta memantau penjualan
**Warung Madura Berkah Bersama** (Jl. Nusantara Raya No. 59, Beji, Kota Depok).
Dibangun dengan **PHP Native + MySQL** dan dijalankan pada **XAMPP (Apache + MySQL)**, tanpa framework.

Proyek kelompok mata kuliah Rekayasa Perangkat Lunak, Teknik Informatika, Universitas Indraprasta PGRI (2026):
*Pengembangan Aplikasi Kasir dan Manajemen Stok Warung Berbasis Web*.

## Anggota Tim

| Nama | Branch | Modul yang dikerjakan |
|---|---|---|
| Farelie Lanang Jati (ketua) | `main` (setup awal), `feature/dashboard-laporan` | Struktur proyek, konfigurasi, database, entitas; M1 Dashboard, M5 Laporan |
| Naufal Dwi Prakoso | `feature/login-akun`, `docs/wireframe-pengujian` | Login, Logout, hak akses, M6 Kelola Akun Pegawai; wireframe dan hasil pengujian |
| Ahcmad Danar Prasetyo | `feature/kasir-transaksi` | M2 Kasir, Struk, M3 Riwayat Transaksi |
| Anugrah Dwi Rangga | `feature/produk-stok`, `docs/uml-srs` | M4 Produk & Stok; diagram UML dan dokumen SRS |

## Status Modul

| Modul | Status |
|---|---|
| Login dan Kelola Akun Pegawai | Dalam pengerjaan |
| Kasir dan Riwayat Transaksi | Dalam pengerjaan |
| Produk & Stok | Dalam pengerjaan |
| Dashboard dan Laporan | Dalam pengerjaan |

## Fitur dan Hak Akses

| Kode | Menu | Fungsi utama | Pemilik | Pegawai |
|---|---|---|:---:|:---:|
| – | Login | Masuk dengan username dan password; diarahkan ke halaman awal sesuai peran | ✓ | ✓ |
| M1 | Dashboard | Ringkasan penjualan hari ini, 5 produk terlaris bulan ini, stok menipis dan habis | ✓ | – |
| M2 | Kasir | Mencari produk, menyusun daftar belanja, menghitung total dan kembalian, mencetak struk | ✓ | ✓ |
| M3 | Riwayat Transaksi | Melihat transaksi dan detailnya (Pegawai hanya transaksi yang ia catat) | ✓ | ✓ |
| M4 | Produk & Stok | Tambah, ubah, hapus, cari produk, dan tambah stok | ✓ | – |
| M5 | Laporan | Ringkasan penjualan per periode, rincian penjualan per produk, stok menipis dan habis | ✓ | – |
| M6 | Kelola Akun Pegawai | Tambah akun Pegawai, reset password, hapus akun | ✓ | – |

Hak akses diperiksa di server (controller) pada setiap halaman, bukan hanya dengan menyembunyikan menu.

## Teknologi

- PHP Native (PHP 7.4 atau lebih baru), tanpa framework
- MySQL/MariaDB (XAMPP), ekstensi `mysqli` dengan prepared statement
- HTML, CSS, dan JavaScript (hanya untuk halaman Kasir)
- Apache (XAMPP)

## Struktur Folder

```
kasir-warung/
├── index.php, login.php, logout.php          halaman masuk/keluar
├── dashboard.php                              M1 Dashboard
├── kasir.php, struk.php                       M2 Kasir dan struk
├── riwayat_transaksi.php                      M3 Riwayat Transaksi
├── produk_stok.php                            M4 Produk & Stok
├── laporan.php                                M5 Laporan
├── akun_pegawai.php                           M6 Kelola Akun Pegawai
├── config/       koneksi database, sesi, fungsi bantu
├── controller/   kelas kontrol (CD-02): Auth, Akun, Produk, Transaksi, Dashboard, Laporan
├── entity/       kelas entitas (CD-01): Pengguna, Produk, Transaksi, DetailTransaksi
├── views/        kerangka halaman (header, footer, akses ditolak)
├── assets/       style.css dan kasir.js
├── database/     db_kasir_warung.sql (struktur 4 tabel dan data awal)
├── docs/         diagram UML (Tugas 3–7), SRS, wireframe, tangkapan layar
└── pengujian/    skrip dan hasil pengujian fungsional (Tugas 10)
```

Folder `config/`, `controller/`, `entity/`, `views/`, `database/`, `docs/`, dan `pengujian/` tidak dapat dibuka langsung
dari browser (dikunci dengan `.htaccess`). Berkas `.htaccess` di folder utama juga menolak akses ke folder `.git`.

## Cara Menjalankan

1. Pasang XAMPP, lalu jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
2. Clone repository ke folder `htdocs` dengan nama folder `kasir-warung` (sesuai Deployment Diagram DD-01):
   ```
   cd C:/xampp/htdocs
   git clone https://github.com/FarelieLJ107/Kelompok_RPL_R7K_Warung_Madura.git kasir-warung
   ```
3. Buka `http://localhost/phpmyadmin` → tab **Import** → pilih `kasir-warung/database/db_kasir_warung.sql` → **Go**.
4. Jika MySQL memakai password, sesuaikan `DB_USER` dan `DB_PASS` pada `config/database.php`.
   Password asli komputer warung **jangan di-commit** ke repository.
5. Buka `http://localhost/kasir-warung` di browser.

Akun awal (data contoh, segera ganti password setelah instalasi):

| Username | Password | Peran |
|---|---|---|
| pemilik | pemilik123 | Pemilik |
| siti | pegawai123 | Pegawai |
| rizky | pegawai123 | Pegawai |

## Alur Kerja Git Tim

1. Setiap anggota bekerja pada branch modulnya sendiri, tidak langsung di `main`.
2. Sebelum mulai bekerja: `git switch <branch>` lalu `git pull origin main` agar branch berisi perubahan terbaru.
3. Commit kecil per perubahan, dengan pesan berbahasa Indonesia yang menjelaskan **apa** yang diubah
   (contoh: `Menambahkan halaman Produk & Stok (M4) dengan form tambah, ubah, hapus, dan tambah stok`).
   Hindari pesan seperti `update`, `fix bug`, atau `perubahan`.
4. `git push origin <branch>`, lalu buat **Pull Request** ke `main` dan minta minimal satu anggota lain melakukan review.
5. Merge dilakukan setelah PR disetujui. Jika terjadi *merge conflict*, diskusikan versi yang benar,
   hapus tanda `<<<<<<<`, `=======`, `>>>>>>>`, lalu commit hasil penyelesaiannya.

Urutan merge yang disepakati: `feature/login-akun` → `feature/produk-stok` → `feature/kasir-transaksi`
→ `feature/dashboard-laporan` → `docs/uml-srs` → `docs/wireframe-pengujian`. Urutan ini mengikuti ketergantungan kode
(semua halaman membutuhkan Login; Kasir, Dashboard, dan Laporan memakai `ProdukController`).

## Dokumentasi Proyek

| Tugas | Isi | Lokasi |
|---|---|---|
| Tugas 2 | Software Requirements Specification (SRS) | `docs/srs/` |
| Tugas 3 | Use Case Diagram keseluruhan dan per menu (UC_00 s.d. UC_07) | `docs/uml/tugas3-use-case/` |
| Tugas 4 | Activity dan Sequence Diagram (AD_UC01 s.d. AD_UC22, SD_UC01 s.d. SD_UC22) | `docs/uml/tugas4-activity-sequence/` |
| Tugas 5 | State Machine Diagram (SM01 s.d. SM04) | `docs/uml/tugas5-state-machine/` |
| Tugas 6 | Class Diagram (CD01, CD02) dan Object Diagram (OD01) | `docs/uml/tugas6-class-object/` |
| Tugas 7 | Deployment Diagram (DD01) | `docs/uml/tugas7-deployment/` |
| Tugas 10 | Kode program, wireframe, tangkapan layar, pengujian | folder utama, `docs/wireframe/`, `docs/tangkapan_layar/`, `pengujian/` |
| Tugas 11 | Repository ini (GitHub dan Version Control) | – |

Setiap folder diagram berisi kode PlantUML (`puml/`) dan gambar hasil render (`gambar/`).
