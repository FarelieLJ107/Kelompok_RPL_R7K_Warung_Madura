# -*- coding: utf-8 -*-
"""Mencocokkan komponen wireframe WF-01..WF-09 dengan HTML halaman yang berjalan."""
import html, json, re, sys
import requests
B = "http://127.0.0.1:8081/kasir-warung/"
def csrf(h): return re.search(r'name="csrf" value="([0-9a-f]+)"', h).group(1)
def masuk(u, p):
    s = requests.Session(); s.post(B + "login.php", data={"csrf": csrf(s.get(B + "login.php").text), "username": u, "password": p}); return s
def teks(h): return html.unescape(re.sub(r"\s+", " ", re.sub(r"<[^>]+>", " ", h)))
pem, siti = masuk("pemilik", "pemilik123"), masuk("siti", "pegawai123")
anon = requests.Session()
gagal = anon.post(B + "login.php", data={"csrf": csrf(anon.get(B + "login.php").text), "username": "x", "password": "y"}).text
idt = re.search(r"struk\.php\?id=(\d+)", siti.get(B + "riwayat_transaksi.php").text).group(1)
CEK = [
 ("WF-01", anon.get(B + "login.php").text + gagal, ["Masuk ke Akun", "Username", "Password", "Masuk", "Username atau password salah."]),
 ("WF-02", pem.get(B + "dashboard.php").text, ["Dashboard", "Total penjualan hari ini", "Jumlah transaksi hari ini", "Produk perlu dibeli", "Produk terlaris bulan ini", "Stok menipis dan habis", "Buka Produk & Stok", "Logout", "Kelola Akun Pegawai"]),
 ("WF-03", siti.get(B + "kasir.php").text, ["1. Cari produk", "Kode atau nama produk", "2. Daftar belanja", "Total belanja", "3. Uang dibayar (tunai)", "Kembalian", "Simpan Transaksi", "Riwayat Transaksi"]),
 ("WF-04", siti.get(B + f"struk.php?id={idt}&baru=1").text + siti.get(B + f"struk.php?id={idt}").text,
  ["Struk Transaksi", "Transaksi berhasil disimpan. Stok produk sudah dikurangi.", "TOTAL", "Tunai", "Kembalian", "Cetak Struk", "Transaksi Baru", "Detail Transaksi", "Kembali ke Riwayat"]),
 ("WF-05", pem.get(B + "riwayat_transaksi.php").text, ["Riwayat Transaksi", "Dari tanggal", "Sampai tanggal", "Tampilkan", "No. Transaksi", "Pencatat", "Detail"]),
 ("WF-06", pem.get(B + "produk_stok.php?aksi=tambah").text, ["Produk & Stok", "Tambah Produk", "Kode produk", "Nama produk", "Satuan", "Harga jual", "Stok minimum", "Simpan", "Batal", "Cari", "Tersedia", "Menipis", "Habis", "Ubah", "+ Stok", "Hapus"]),
 ("WF-07", pem.get(B + "laporan.php").text, ["Laporan", "Tanggal awal", "Tanggal akhir", "Tampilkan", "Cetak", "Total pendapatan", "Jumlah transaksi", "Unit produk terjual", "Rincian penjualan per produk", "Stok menipis dan habis"]),
 ("WF-08", pem.get(B + "akun_pegawai.php?aksi=tambah").text, ["Kelola Akun Pegawai", "Nama", "Username", "Password", "Simpan", "Batal", "Tambah Akun Pegawai", "Reset Password", "Hapus", "Akun Pemilik tidak dikelola di menu ini."]),
 ("WF-09", siti.get(B + "dashboard.php").text, ["Akses ditolak", "Kembali ke Kasir"]),
]
hasil = []
for wf, h, harap in CEK:
    t = teks(h).lower()
    ada = [x for x in harap if x.lower() in t]
    hasil.append(dict(wf=wf, jumlah=len(harap), cocok=len(ada), hilang=[x for x in harap if x not in ada]))
    print(wf, len(ada), "/", len(harap), [x for x in harap if x not in ada])
# menu Pegawai tidak menampilkan menu Pemilik
tk = teks(siti.get(B + "kasir.php").text)
hasil.append(dict(wf="Kerangka", jumlah=1, cocok=int("Kelola Akun Pegawai" not in tk and "Laporan" not in tk), hilang=[]))
json.dump(hasil, open(sys.argv[1], "w"), ensure_ascii=False, indent=1)
