## Ringkasan perubahan
<!-- Jelaskan singkat apa yang ditambahkan atau diubah pada branch ini. -->

## Modul dan kebutuhan terkait
- Menu: <!-- contoh: M4 Produk & Stok -->
- Kebutuhan SRS: <!-- contoh: FR-26 s.d. FR-33 -->
- Use case / sequence: <!-- contoh: UC-12 s.d. UC-16, SD-12 s.d. SD-16 -->

## Cara menguji
1. `git pull origin main`, lalu import ulang `database/db_kasir_warung.sql` jika struktur database berubah.
2. Buka `http://localhost/kasir-warung` dan login dengan akun yang sesuai.
3. <!-- langkah uji modul ini -->

## Daftar periksa
- [ ] Kode berjalan di XAMPP tanpa error/warning.
- [ ] Nama menu, kelas, dan method sesuai SRS dan Class Diagram.
- [ ] Input divalidasi di server dan query memakai prepared statement.
- [ ] Hak akses diperiksa di controller.
- [ ] Tidak ada password asli atau berkas pribadi yang ikut di-commit.
