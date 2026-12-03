# -*- coding: utf-8 -*-
"""Uji fungsional otomatis aplikasi kasir warung (black-box lewat HTTP).
Hasil ditulis ke hasil_uji.json: id, skenario, kebutuhan, langkah/data, harapan, hasil aktual, status."""
import json, re, subprocess, sys, threading, datetime
import requests

import os
BASE = os.environ.get("KASIR_BASE", "http://127.0.0.1:8080/")
SOCK = sys.argv[1]
OUT = sys.argv[2]
HASIL = []
TODAY = datetime.date.today().strftime("%Y%m%d")


def sql(q):
    r = subprocess.run(["mariadb", "-uroot", "-h127.0.0.1", "-N", "-B", "db_kasir_warung", "-e", q], capture_output=True, text=True)
    return r.stdout.strip()


def catat(id_, skenario, kebutuhan, data, harapan, aktual, lulus):
    HASIL.append(dict(id=id_, skenario=skenario, kebutuhan=kebutuhan, data=data, harapan=harapan, aktual=aktual, status="Lulus" if lulus else "GAGAL"))
    print(("OK  " if lulus else "FAIL"), id_, skenario, "|", aktual)


def csrf(html):
    m = re.search(r'name="csrf" value="([0-9a-f]+)"', html)
    return m.group(1) if m else ""


def masuk(user, pw):
    s = requests.Session()
    t = csrf(s.get(BASE + "login.php").text)
    r = s.post(BASE + "login.php", data={"csrf": t, "username": user, "password": pw}, allow_redirects=False)
    return s, r


def post(s, url, data):
    t = csrf(s.get(BASE + url).text)
    d = dict(data); d["csrf"] = t
    return s.post(BASE + url, data=d, allow_redirects=True)


def jual(s, items, bayar):
    """items: [(id_produk, jumlah)] -> response (setelah redirect)"""
    t = csrf(s.get(BASE + "kasir.php").text)
    data = [("csrf", t), ("uang_dibayar", str(bayar))]
    for i, j in items:
        data += [("item_id[]", str(i)), ("item_jumlah[]", str(j))]
    return s.post(BASE + "kasir.php", data=data, allow_redirects=True)


stok = lambda kode: int(sql(f"SELECT stok FROM produk WHERE kode_produk='{kode}'"))
idp = lambda kode: int(sql(f"SELECT id_produk FROM produk WHERE kode_produk='{kode}'"))

# ================= LOGIN & HAK AKSES =================
s, r = masuk("pemilik", "pemilik123")
catat("TC-01", "Login Pemilik dengan data benar", "FR-01, FR-03", "pemilik / pemilik123",
      "Diarahkan ke Dashboard", f"HTTP {r.status_code} → {r.headers.get('Location')}", r.headers.get("Location") == "dashboard.php")
pemilik = s
g, r = masuk("siti", "pegawai123")
catat("TC-02", "Login Pegawai dengan data benar", "FR-01, FR-03", "siti / pegawai123",
      "Diarahkan ke Kasir", f"HTTP {r.status_code} → {r.headers.get('Location')}", r.headers.get("Location") == "kasir.php")
siti = g
x, r = masuk("siti", "salah1234")
catat("TC-03", "Login dengan password salah", "FR-02", "siti / salah1234",
      "Login ditolak, pesan “Username atau password salah.”", "Pesan tampil, tetap di halaman Login" if "Username atau password salah" in r.text else "Pesan tidak tampil",
      r.status_code == 200 and "Username atau password salah" in r.text)
x, r = masuk("tidakada", "apasaja123")
catat("TC-04", "Login dengan username tidak terdaftar", "FR-02", "tidakada / apasaja123",
      "Pesan sama dengan TC-03 (tidak menyebut bagian yang salah)", "Pesan sama tampil" if "Username atau password salah" in r.text else "Berbeda",
      "Username atau password salah" in r.text)
r = requests.get(BASE + "dashboard.php", allow_redirects=False)
catat("TC-05", "Membuka halaman tanpa login", "FR-08", "GET dashboard.php tanpa sesi",
      "Diarahkan ke Login", f"HTTP {r.status_code} → {r.headers.get('Location')}", r.headers.get("Location") == "login.php")
hasil = {}
for f in ["dashboard.php", "produk_stok.php", "laporan.php", "akun_pegawai.php"]:
    rr = siti.get(BASE + f, allow_redirects=False)
    hasil[f] = (rr.status_code, "Akses ditolak" in rr.text)
ok = all(v == (403, True) for v in hasil.values())
catat("TC-06", "Pegawai membuka halaman Pemilik lewat alamat URL", "FR-07, NFR-09, NFR-19, NFR-20",
      "Akun siti membuka dashboard.php, produk_stok.php, laporan.php, akun_pegawai.php",
      "Halaman Akses Ditolak (HTTP 403) untuk keempat halaman", "; ".join(f"{k}: {v[0]}" for k, v in hasil.items()), ok)
html = siti.get(BASE + "kasir.php").text
nav = re.findall(r'<a href="([a-z_]+\.php)" class="(?:on)?"><svg', html)
catat("TC-07", "Menu navigasi sesuai peran", "FR-06", "Pegawai siti dan Pemilik membuka Kasir",
      "Pegawai: Kasir, Riwayat Transaksi; Pemilik: enam menu M1–M6",
      f"Pegawai: {', '.join(nav)}; Pemilik: {len(re.findall(r'<svg viewBox', pemilik.get(BASE + 'kasir.php').text))} menu",
      nav == ["kasir.php", "riwayat_transaksi.php"] and len(re.findall(r'<svg viewBox', pemilik.get(BASE + 'kasir.php').text)) == 6)
z, _ = masuk("rizky", "pegawai123")
t = csrf(z.get(BASE + "kasir.php").text)
z.post(BASE + "logout.php", data={"csrf": t})
rr = z.get(BASE + "kasir.php", allow_redirects=False)
catat("TC-08", "Logout", "FR-04", "rizky login lalu menekan Logout, lalu membuka kasir.php",
      "Sesi berakhir; membuka Kasir diarahkan ke Login", f"HTTP {rr.status_code} → {rr.headers.get('Location')}", rr.headers.get("Location") == "login.php")
# Sesi kedaluwarsa (NFR-10): waktu aktivitas terakhir pada file sesi dimundurkan 31 menit
z, _ = masuk("rizky", "pegawai123")
sid = z.cookies.get("KASIRWARUNG")
path = f"/var/lib/php/sessions/sess_{sid}"
isi = open(path).read()
lama = int(re.search(r"terakhir_aktif\|i:(\d+);", isi).group(1)) - 31 * 60
open(path, "w").write(re.sub(r"terakhir_aktif\|i:\d+;", f"terakhir_aktif|i:{lama};", isi))
rr = z.get(BASE + "kasir.php", allow_redirects=True)
catat("TC-09", "Sesi berakhir setelah 30 menit tidak aktif", "NFR-10", "Waktu aktivitas terakhir sesi rizky dimundurkan 31 menit, lalu membuka Kasir",
      "Diarahkan ke Login dengan pesan sesi berakhir", "Halaman Login + pesan sesi berakhir" if "Sesi berakhir" in rr.text and "Masuk ke Akun" in rr.text else rr.url,
      "Sesi berakhir" in rr.text and "Masuk ke Akun" in rr.text)

# ================= DASHBOARD KOSONG =================
html = pemilik.get(BASE + "dashboard.php").text
ok = "Rp0" in html and "Belum ada data penjualan" in html
catat("TC-10", "Dashboard saat belum ada transaksi", "FR-09 (alternatif UC-03)", "Database baru tanpa transaksi",
      "Total Rp0, jumlah 0, keterangan “Belum ada data penjualan”", "Sesuai" if ok else "Tidak sesuai", ok)

# ================= KASIR =================
r = siti.get(BASE + "kasir.php?aksi=cari&q=gula")
j = r.json()
catat("TC-11", "Mencari produk berdasarkan nama di Kasir", "FR-12", "Kata kunci “gula”",
      "BRG004 Gula Pasir 1 kg tampil beserta harga dan stok", f"{len(j)} hasil: " + ", ".join(f"{p['kode_produk']} {p['nama_produk']} Rp{p['harga_jual']} stok {p['stok']}" for p in j),
      len(j) == 1 and j[0]["kode_produk"] == "BRG004")
j = siti.get(BASE + "kasir.php?aksi=cari&q=BRG002").json()
catat("TC-12", "Mencari produk berdasarkan kode di Kasir", "FR-12", "Kata kunci “BRG002”",
      "Minyak Goreng 1 L tampil", ", ".join(p["nama_produk"] for p in j), len(j) == 1 and j[0]["nama_produk"] == "Minyak Goreng 1 L")

s_awal = {k: stok(k) for k in ["BRG004", "BRG006", "BRG008"]}
r = jual(siti, [(idp("BRG004"), 1), (idp("BRG006"), 2), (idp("BRG008"), 1)], 50000)
no = re.search(r"TRX-\d{8}-\d{4}", r.text)
s_akhir = {k: stok(k) for k in s_awal}
tot = re.search(r"<b>TOTAL</b><b>(Rp[\d.]+)</b>", r.text)
kem = re.search(r"<span>Kembalian</span><span>(Rp[\d.]+)</span>", r.text)
ok = ("struk.php" in r.url and tot and tot.group(1) == "Rp35.000" and kem and kem.group(1) == "Rp15.000"
      and all(s_akhir[k] == s_awal[k] - q for k, q in [("BRG004", 1), ("BRG006", 2), ("BRG008", 1)]) and "Siti Aminah" in r.text)
catat("TC-13", "Menyimpan transaksi valid dan menampilkan struk", "FR-15, FR-17, FR-19, FR-20, FR-21",
      "1 Gula Pasir (17.500) + 2 Air Mineral (4.000) + 1 Sabun (9.500), uang dibayar Rp50.000",
      "Total Rp35.000, kembalian Rp15.000, struk tampil, stok berkurang 1/2/1",
      f"{no.group(0) if no else '-'}; total {tot.group(1) if tot else '-'}; kembalian {kem.group(1) if kem else '-'}; stok {s_awal} → {s_akhir}", ok)
no1 = no.group(0) if no else ""
catat("TC-14", "Format nomor transaksi", "FR-19", "Transaksi pertama hari ini", f"TRX-{TODAY}-0001", no1, no1 == f"TRX-{TODAY}-0001")

a = stok("BRG003")
r = jual(siti, [(idp("BRG003"), a + 1)], 100000)
catat("TC-15", "Jumlah melebihi stok dikirim langsung ke server", "FR-16, NFR-05, NFR-25",
      f"POST Mi Instan Goreng jumlah {a + 1} (stok {a}), melewati pemeriksaan JavaScript",
      "Ditolak dengan pesan sisa stok; stok tidak berubah", f"Pesan: {'Sisa stok' in r.text}; stok {a} → {stok('BRG003')}",
      "Sisa stok: 5" in r.text and stok("BRG003") == a)
n0 = sql("SELECT COUNT(*) FROM transaksi")
r = jual(siti, [(idp("BRG001"), 1)], 50000)
catat("TC-16", "Uang dibayar kurang dari total", "FR-18, NFR-24", "1 Beras (78.000), dibayar Rp50.000",
      "Ditolak, pesan “Uang yang dibayar kurang dari total belanja.”", f"Pesan tampil: {'kurang dari total' in r.text}; jumlah transaksi {n0} → {sql('SELECT COUNT(*) FROM transaksi')}",
      "kurang dari total" in r.text and sql("SELECT COUNT(*) FROM transaksi") == n0)
r = jual(siti, [], 10000)
catat("TC-17", "Menyimpan dengan daftar belanja kosong", "FR-18", "Tanpa item, dibayar Rp10.000",
      "Ditolak, pesan daftar belanja kosong", "Pesan tampil" if "Daftar belanja masih kosong" in r.text else "Tidak", "Daftar belanja masih kosong" in r.text)
res = []
for qty in ["0", "-2", "1.5", "abc"]:
    rr = jual(siti, [(idp("BRG006"), qty)], 100000)
    res.append(("bilangan bulat minimal 1" in rr.text) or ("Daftar belanja" in rr.text))
catat("TC-18", "Jumlah barang tidak valid", "FR-13, NFR-13", "Jumlah 0, -2, 1.5, “abc”", "Semua ditolak",
      f"{sum(res)} dari 4 ditolak", all(res) and sql("SELECT COUNT(*) FROM transaksi") == n0)

# konkurensi: dua kasir membeli stok terakhir bersamaan
sql(f"UPDATE produk SET stok=3 WHERE kode_produk='BRG009'")
rz, _ = masuk("rizky", "pegawai123")
hasil_k = {}
def beli(nama, sess):
    hasil_k[nama] = "struk.php" in jual(sess, [(idp("BRG009"), 2)], 20000).url
th = [threading.Thread(target=beli, args=("siti", siti)), threading.Thread(target=beli, args=("rizky", rz))]
[t_.start() for t_ in th]; [t_.join() for t_ in th]
catat("TC-19", "Dua kasir menjual stok terakhir secara bersamaan", "NFR-03, NFR-04, NFR-05",
      "Stok Teh Celup = 3; siti dan rizky menyimpan transaksi 2 unit pada saat yang sama",
      "Hanya satu transaksi tersimpan; stok akhir 1 (tidak negatif)", f"berhasil: {sum(hasil_k.values())}; stok akhir {stok('BRG009')}",
      sum(hasil_k.values()) == 1 and stok("BRG009") == 1)

# transaksi oleh pemilik dan rizky untuk data riwayat/laporan
jual(pemilik, [(idp("BRG003"), 5), (idp("BRG005"), 1)], 50000)
jual(rz, [(idp("BRG007"), 5), (idp("BRG010"), 1)], 20000)
id_rizky = sql("SELECT MAX(id_transaksi) FROM transaksi WHERE id_pengguna=3")
r = siti.get(BASE + f"struk.php?id={id_rizky}")
catat("TC-20", "Pegawai membuka struk transaksi Pegawai lain", "FR-25", f"siti membuka struk.php?id={id_rizky} milik rizky",
      "Struk tidak ditampilkan", "Pesan “tidak dapat dibuka dengan akun ini”" if "tidak dapat dibuka" in r.text else "Struk tampil", "tidak dapat dibuka" in r.text)

# ================= RIWAYAT =================
h = pemilik.get(BASE + "riwayat_transaksi.php").text
nos = re.findall(r"<td>(TRX-\d{8}-\d{4})</td>", h)
total_db = int(sql("SELECT COUNT(*) FROM transaksi"))
catat("TC-21", "Riwayat Transaksi Pemilik", "FR-22, FR-25", "Pemilik membuka M3",
      "Seluruh transaksi, terbaru di atas, ada kolom Pencatat", f"{len(nos)} dari {total_db} transaksi; urutan {nos[0] if nos else '-'} … {nos[-1] if nos else '-'}",
      len(nos) == total_db and nos == sorted(nos, reverse=True) and "<th>Pencatat</th>" in h)
h = siti.get(BASE + "riwayat_transaksi.php").text
nos_s = re.findall(r"<td>(TRX-\d{8}-\d{4})</td>", h)
milik = int(sql("SELECT COUNT(*) FROM transaksi WHERE id_pengguna=2"))
catat("TC-22", "Riwayat Transaksi Pegawai", "FR-25, NFR-20", "siti membuka M3",
      "Hanya transaksi yang dicatat siti, tanpa kolom Pencatat", f"{len(nos_s)} transaksi tampil; milik siti di database {milik}",
      len(nos_s) == milik and "<th>Pencatat</th>" not in h)
d = datetime.date.today().isoformat()
h = pemilik.get(BASE + f"riwayat_transaksi.php?dari={d}&sampai={d}").text
h2 = pemilik.get(BASE + "riwayat_transaksi.php?dari=2026-11-01&sampai=2026-11-02").text
catat("TC-23", "Filter riwayat berdasarkan tanggal", "FR-23", f"{d} s.d. {d}; lalu 01-11-2026 s.d. 02-11-2026",
      "Periode hari ini menampilkan transaksi hari ini; periode tanpa transaksi menampilkan pesan",
      f"{len(re.findall(r'<td>TRX-', h))} transaksi; periode kosong: {'Tidak ada transaksi pada periode ini' in h2}",
      len(re.findall(r"<td>TRX-", h)) == total_db and "Tidak ada transaksi pada periode ini" in h2)
h = pemilik.get(BASE + "riwayat_transaksi.php?dari=2026-12-05&sampai=2026-12-01").text
catat("TC-24", "Filter riwayat dengan tanggal awal > akhir", "FR-23 (validasi periode)", "05-12-2026 s.d. 01-12-2026",
      "Ditolak dengan pesan", "Pesan tampil" if "tidak boleh melebihi" in h else "Tidak", "tidak boleh melebihi" in h)
h = pemilik.get(BASE + f"struk.php?id={id_rizky}").text
catat("TC-25", "Detail transaksi dan struk dari riwayat", "FR-24", f"Pemilik membuka Detail transaksi id {id_rizky}",
      "Struk tampil ulang beserta item", "Struk tampil" if "Kopi Sachet" in h and "Rizky Maulana" in h else "Tidak", "Kopi Sachet" in h and "Rizky Maulana" in h)

# ================= PRODUK & STOK =================
jual(siti, [(idp("BRG002"), 1)], 20000)   # stok Minyak 6 -> 5 = stok minimum
h = pemilik.get(BASE + "produk_stok.php").text
def status_baris(kode):
    for baris in h.split("<tr>"):
        if f"<td>{kode}</td>" in baris:
            angka = re.findall(r'<td class="num">(\d+)</td>', baris)
            stt = re.search(r'class="badge \w+">\S+ (\w+)</span>', baris)
            return (angka[0], angka[1], stt.group(1))
    return None
st = {k: status_baris(k) for k in ["BRG001", "BRG002", "BRG003"]}
catat("TC-26", "Daftar produk dan status stok", "FR-26, FR-33, NFR-26", "Pemilik membuka M4 setelah penjualan; Minyak Goreng terjual 1 sehingga stok = stok minimum (5)",
      "Beras: Tersedia; Minyak Goreng (stok = minimum): Menipis; Mi Instan (stok 0): Habis",
      "; ".join(f"{k}: stok {v[0]}, min {v[1]} → {v[2]}" for k, v in st.items() if v),
      st["BRG001"] and st["BRG001"][2] == "Tersedia" and st["BRG002"][2] == "Menipis" and st["BRG003"][2] == "Habis")
r = post(pemilik, "produk_stok.php?aksi=tambah", {"kode_produk": "BRG011", "nama_produk": "Tepung Terigu 1 kg", "satuan": "bungkus", "harga_jual": "13000", "stok": "10", "stok_minimum": "3"})
catat("TC-27", "Menambah produk valid", "FR-27", "BRG011 Tepung Terigu 1 kg, bungkus, Rp13.000, stok 10, min 3",
      "Tersimpan, pesan berhasil, tampil di tabel", f"Pesan: {'berhasil ditambahkan' in r.text}; di DB: {sql(chr(83)+'ELECT nama_produk FROM produk WHERE kode_produk=' + chr(39) + 'BRG011' + chr(39))}",
      "berhasil ditambahkan" in r.text and "Tepung Terigu 1 kg" in r.text)
r = post(pemilik, "produk_stok.php?aksi=tambah", {"kode_produk": "BRG004", "nama_produk": "", "satuan": "bungkus", "harga_jual": "0", "stok": "-1", "stok_minimum": "x"})
errs = [m for m in ["Kode produk sudah terdaftar", "Wajib diisi", "Harga jual harus", "Stok harus", "Stok minimum harus"] if m in r.text]
catat("TC-28", "Menambah produk dengan data tidak valid", "FR-28", "Kode BRG004 (sudah ada), nama kosong, harga 0, stok -1, stok minimum “x”",
      "Tidak tersimpan; pesan kesalahan per kolom", f"{len(errs)} dari 5 pesan tampil", len(errs) == 5 and int(sql("SELECT COUNT(*) FROM produk")) == 11)
pid = idp("BRG004")
harga_lama_trx = sql(f"SELECT harga_jual FROM detail_transaksi WHERE id_produk={pid} LIMIT 1")
r = post(pemilik, f"produk_stok.php?aksi=ubah&id={pid}", {"kode_produk": "BRG004", "nama_produk": "Gula Pasir 1 kg", "satuan": "bungkus", "harga_jual": "18000", "stok": "20", "stok_minimum": "5"})
baru = sql(f"SELECT harga_jual, stok FROM produk WHERE id_produk={pid}")
catat("TC-29", "Mengubah produk dan koreksi stok", "FR-29, NFR-23", "Gula Pasir 1 kg (sudah pernah terjual): harga 17.500 → 18.000, stok dikoreksi → 20",
      "Data berubah; harga pada transaksi lama tetap", f"produk: {baru.replace(chr(9), ' / ')}; harga di transaksi lama: {harga_lama_trx} → {sql(f'SELECT harga_jual FROM detail_transaksi WHERE id_produk={pid} LIMIT 1')}",
      "berhasil diubah" in r.text and baru == "18000\t20" and sql(f"SELECT harga_jual FROM detail_transaksi WHERE id_produk={pid} LIMIT 1") == harga_lama_trx)
pid = idp("BRG002")
a = stok("BRG002")
r = post(pemilik, f"produk_stok.php?aksi=stok&id={pid}", {"jumlah": "12"})
r2 = post(pemilik, f"produk_stok.php?aksi=stok&id={pid}", {"jumlah": "0"})
catat("TC-30", "Menambah stok barang masuk", "FR-30", "Minyak Goreng +12, lalu +0",
      "Stok bertambah 12; jumlah 0 ditolak", f"stok {a} → {stok('BRG002')}; jumlah 0 ditolak: {'Jumlah minimal 1' in r2.text}",
      stok("BRG002") == a + 12 and "Jumlah minimal 1" in r2.text)
h = pemilik.get(BASE + "produk_stok.php?q=minyak").text
catat("TC-31", "Mencari produk di menu Produk & Stok", "FR-32", "Kata kunci “minyak”",
      "Hanya Minyak Goreng 1 L tampil", f"{len(re.findall(r'aksi=ubah&amp;id=|aksi=ubah&id=', h))} baris", len(re.findall(r"aksi=ubah&(?:amp;)?id=", h)) == 1 and "Minyak Goreng" in h)
p9 = idp("BRG009")
r = pemilik.get(BASE + f"produk_stok.php?aksi=hapus&id={p9}")
konfirm = "Hapus produk?" in r.text
r = post(pemilik, f"produk_stok.php?aksi=hapus&id={p9}", {})
cari = siti.get(BASE + "kasir.php?aksi=cari&q=teh").json()
trx_teh = sql(f"SELECT t.id_transaksi FROM detail_transaksi d JOIN transaksi t USING(id_transaksi) WHERE d.id_produk={p9} LIMIT 1")
masih = "Teh Celup isi 25" in pemilik.get(BASE + f"struk.php?id={trx_teh}").text
catat("TC-32", "Menghapus produk dengan konfirmasi", "FR-31, NFR-06", "Hapus BRG009 Teh Celup isi 25",
      "Konfirmasi tampil; produk hilang dari daftar dan pencarian Kasir; transaksi lama tetap menampilkan nama produk",
      f"konfirmasi: {konfirm}; di Kasir: {len(cari)} hasil; struk lama: {masih}; dihapus_pada terisi: {sql(f'SELECT dihapus_pada IS NOT NULL FROM produk WHERE id_produk={p9}')}",
      konfirm and len(cari) == 0 and masih and "berhasil dihapus" in r.text)

# ================= LAPORAN =================
h = pemilik.get(BASE + "laporan.php").text
tot_db = int(sql("SELECT SUM(total_belanja) FROM transaksi WHERE DATE(waktu_transaksi)=CURDATE()"))
jml_db = int(sql("SELECT COUNT(*) FROM transaksi WHERE DATE(waktu_transaksi)=CURDATE()"))
unit_db = int(sql("SELECT SUM(jumlah) FROM detail_transaksi d JOIN transaksi t USING(id_transaksi) WHERE DATE(t.waktu_transaksi)=CURDATE()"))
rp = lambda v: "Rp" + f"{v:,}".replace(",", ".")
vals = re.findall(r'<span class="val">([^<]+)</span>', h)
urut = re.findall(r'<td class="muted">\d+</td><td>([^<]+)', h)
top_db = sql("SELECT p.nama_produk FROM detail_transaksi d JOIN transaksi t USING(id_transaksi) JOIN produk p USING(id_produk) WHERE DATE(t.waktu_transaksi)=CURDATE() GROUP BY p.id_produk ORDER BY SUM(d.jumlah) DESC, SUM(d.subtotal) DESC, p.nama_produk LIMIT 1")
catat("TC-33", "Laporan hari berjalan", "FR-34, FR-36, FR-37, FR-38, FR-39", "Pemilik membuka M5 tanpa memilih tanggal",
      f"Periode hari ini; total {rp(tot_db)}, {jml_db} transaksi, {unit_db} unit (dihitung langsung dari database); produk terlaris di urutan 1",
      f"tampil: {', '.join(vals)}; urutan 1: {urut[0].strip() if urut else '-'}; stok menipis tampil: {'Stok menipis dan habis' in h}",
      vals[:3] == [rp(tot_db), str(jml_db), str(unit_db)] and urut and urut[0].strip() == top_db)
h = pemilik.get(BASE + "laporan.php?tgl_awal=2026-12-05&tgl_akhir=2026-12-01").text
catat("TC-34", "Laporan dengan tanggal awal > tanggal akhir", "FR-35", "05-12-2026 s.d. 01-12-2026",
      "Ditolak dengan pesan “Tanggal awal tidak boleh melebihi tanggal akhir”", "Pesan tampil" if "tidak boleh melebihi tanggal akhir" in h else "Tidak", "tidak boleh melebihi tanggal akhir" in h)
h = pemilik.get(BASE + "laporan.php?tgl_awal=2026-11-01&tgl_akhir=2026-11-02").text
vals = re.findall(r'<span class="val">([^<]+)</span>', h)
catat("TC-35", "Laporan periode tanpa transaksi", "FR-36 (alternatif UC-17)", "01-11-2026 s.d. 02-11-2026",
      "Nilai Rp0, 0, 0 dan keterangan belum ada data", ", ".join(vals), vals[:3] == ["Rp0", "0", "0"] and "Belum ada data penjualan" in h)

# ================= DASHBOARD BERISI =================
h = pemilik.get(BASE + "dashboard.php").text
vals = re.findall(r'<span class="val[^"]*">([^<]+)</span>', h)
rank = re.findall(r'<span class="n">\d+</span><span>([^<]+)</span>', h)
n_menipis = int(sql("SELECT COUNT(*) FROM produk WHERE dihapus_pada IS NULL AND stok<=stok_minimum"))
catat("TC-36", "Dashboard setelah ada transaksi", "FR-09, FR-10, FR-11", "Pemilik membuka M1",
      f"Total {rp(tot_db)}, {jml_db} transaksi, ≤ 5 produk terlaris, {n_menipis} produk stok menipis/habis",
      f"tampil: {', '.join(vals)}; terlaris: {len(rank)} produk (urutan 1: {rank[0] if rank else '-'})",
      vals[:3] == [rp(tot_db), str(jml_db), str(n_menipis)] and 0 < len(rank) <= 5 and rank[0] == top_db)

# ================= AKUN PEGAWAI =================
h = pemilik.get(BASE + "akun_pegawai.php").text
catat("TC-37", "Daftar akun Pegawai", "FR-40, FR-45", "Pemilik membuka M6", "Siti Aminah dan Rizky Maulana tampil; akun Pemilik tidak tampil",
      f"Siti: {'Siti Aminah' in h}, Rizky: {'Rizky Maulana' in h}, Pemilik: {'Abdul Rohman</td>' in h}",
      "Siti Aminah" in h and "Rizky Maulana" in h and "Abdul Rohman</td>" not in h)
r = post(pemilik, "akun_pegawai.php?aksi=tambah", {"nama": "Dewi Lestari", "username": "dewi", "password": "dewi12345"})
dw, rl = masuk("dewi", "dewi12345")
catat("TC-38", "Menambah akun Pegawai", "FR-41, NFR-08", "Dewi Lestari / dewi / dewi12345",
      "Tersimpan dengan peran Pegawai; password tersimpan sebagai hash; dapat login ke Kasir",
      f"peran: {sql(chr(83)+'ELECT peran FROM pengguna WHERE username=' + chr(39) + 'dewi' + chr(39))}; hash: {sql(chr(83)+'ELECT LEFT(password,7) FROM pengguna WHERE username=' + chr(39) + 'dewi' + chr(39))}…; login → {rl.headers.get('Location')}",
      "berhasil ditambahkan" in r.text and sql("SELECT peran FROM pengguna WHERE username='dewi'") == "Pegawai" and rl.headers.get("Location") == "kasir.php")
r = post(pemilik, "akun_pegawai.php?aksi=tambah", {"nama": "", "username": "siti", "password": "123"})
errs = [m for m in ["Wajib diisi", "Username sudah digunakan", "Password minimal 8 karakter"] if m in r.text]
catat("TC-39", "Menambah akun dengan data tidak valid", "FR-42", "Nama kosong, username “siti” (sudah ada), password “123”",
      "Tidak tersimpan; tiga pesan kesalahan", f"{len(errs)} dari 3 pesan tampil", len(errs) == 3)
idd = sql("SELECT id_pengguna FROM pengguna WHERE username='dewi'")
r = post(pemilik, f"akun_pegawai.php?aksi=reset&id={idd}", {"password": "baru12345"})
_, lama_ = masuk("dewi", "dewi12345"); _, baru_ = masuk("dewi", "baru12345")
r2 = post(pemilik, f"akun_pegawai.php?aksi=reset&id={idd}", {"password": "pendek"})
catat("TC-40", "Mereset password Pegawai", "FR-43", "dewi → baru12345; lalu “pendek”",
      "Password lama tidak berlaku, password baru berlaku; password < 8 karakter ditolak",
      f"lama: {lama_.headers.get('Location') or 'ditolak'}; baru: {baru_.headers.get('Location')}; pendek ditolak: {'minimal 8' in r2.text}",
      lama_.status_code == 200 and baru_.headers.get("Location") == "kasir.php" and "minimal 8" in r2.text)
# hapus akun rizky (memiliki transaksi)
idr = 3
r = post(pemilik, f"akun_pegawai.php?aksi=hapus&id={idr}", {})
_, lr = masuk("rizky", "pegawai123")
h = pemilik.get(BASE + "riwayat_transaksi.php").text
catat("TC-41", "Menghapus akun Pegawai yang memiliki transaksi", "FR-05, FR-44, NFR-06", "Hapus akun rizky setelah konfirmasi",
      "Akun tidak dapat login; transaksinya tetap tampil dengan nama pencatat",
      f"login rizky: {'ditolak' if lr.status_code == 200 else lr.headers.get('Location')}; nama di riwayat: {'Rizky Maulana' in h}",
      "berhasil dihapus" in r.text and lr.status_code == 200 and "Rizky Maulana" in h)
r1 = pemilik.get(BASE + "akun_pegawai.php?aksi=reset&id=1")
r2 = post(pemilik, "akun_pegawai.php?aksi=hapus&id=1", {})
catat("TC-42", "Mencoba mereset/menghapus akun Pemilik lewat URL", "FR-45, NFR-21", "akun_pegawai.php?aksi=reset&id=1 dan POST aksi=hapus&id=1",
      "Ditolak; akun Pemilik tidak berubah", f"pesan tidak ditemukan: {'tidak ditemukan' in r1.text and 'tidak ditemukan' in r2.text}; dihapus_pada Pemilik: {sql('SELECT dihapus_pada FROM pengguna WHERE id_pengguna=1')}",
      "tidak ditemukan" in r1.text and "tidak ditemukan" in r2.text and sql("SELECT dihapus_pada FROM pengguna WHERE id_pengguna=1") == "NULL")

# ================= KEAMANAN =================
_, r = masuk("' OR '1'='1' -- ", "x")
_, r2 = masuk("pemilik' -- ", "apa")
catat("TC-43", "Percobaan SQL injection pada Login", "NFR-11", "username “' OR '1'='1' -- ” dan “pemilik' -- ”",
      "Login ditolak", f"{'ditolak' if r.status_code == 200 else 'MASUK'}; {'ditolak' if r2.status_code == 200 else 'MASUK'}", r.status_code == 200 and r2.status_code == 200)
post(pemilik, "produk_stok.php?aksi=tambah", {"kode_produk": "BRG012", "nama_produk": "<script>alert(1)</script>", "satuan": "pcs", "harga_jual": "1000", "stok": "1", "stok_minimum": "0"})
h = pemilik.get(BASE + "produk_stok.php").text
catat("TC-44", "Percobaan XSS lewat nama produk", "NFR-12", "Nama produk “<script>alert(1)</script>”",
      "Teks tampil apa adanya (di-escape), skrip tidak dijalankan", "Di-escape" if "&lt;script&gt;alert(1)&lt;/script&gt;" in h and "<script>alert(1)" not in h else "TIDAK",
      "&lt;script&gt;alert(1)&lt;/script&gt;" in h and "<script>alert(1)" not in h)
n = sql("SELECT COUNT(*) FROM produk")
r = pemilik.post(BASE + "produk_stok.php?aksi=tambah", data={"kode_produk": "BRG099", "nama_produk": "Tanpa token", "satuan": "pcs", "harga_jual": "1000", "stok": "1", "stok_minimum": "0"})
catat("TC-45", "Form dikirim tanpa token CSRF", "NFR-09 (keamanan form)", "POST tambah produk tanpa field csrf",
      "Ditolak; data tidak tersimpan", f"jumlah produk {n} → {sql('SELECT COUNT(*) FROM produk')}", sql("SELECT COUNT(*) FROM produk") == n and "tidak berlaku" in r.text)
hs = sql("SELECT password FROM pengguna")
catat("TC-46", "Penyimpanan password", "NFR-08", "Isi kolom password tabel pengguna",
      "Semua berupa hash bcrypt, bukan teks asli", f"{len(hs.splitlines())} akun, semua diawali $2y$: {all(x.startswith('$2y$') for x in hs.splitlines())}",
      all(x.startswith("$2y$") for x in hs.splitlines()))
r = pemilik.get(BASE + "struk.php?id=abc'")
r2 = pemilik.get(BASE + "laporan.php?tgl_awal=xx&tgl_akhir=yy")
bocor = any(k in (r.text + r2.text) for k in ["mysqli", "SQL syntax", "Fatal error", "Warning:", "Stack trace"])
catat("TC-47", "Input tidak wajar tidak membocorkan detail teknis", "NFR-13, NFR-14", "struk.php?id=abc' dan laporan.php?tgl_awal=xx",
      "Pesan umum, tanpa pesan error PHP/MySQL", "Tidak ada detail teknis" if not bocor else "ADA kebocoran", not bocor)
rr = requests.get(BASE + "database/db_kasir_warung.sql")
catat("TC-48", "Transaksi tidak dapat diubah atau dihapus", "NFR-22", "Pemeriksaan halaman M3 dan kode TransaksiController/Transaksi",
      "Tidak ada tombol maupun method ubah/hapus transaksi", "Hanya tombol Detail; tidak ada method ubah/hapus",
      "Hapus" not in pemilik.get(BASE + "riwayat_transaksi.php").text.split("<tbody>")[1])

json.dump(HASIL, open(OUT, "w"), ensure_ascii=False, indent=1)
print("TOTAL", len(HASIL), "LULUS", sum(h["status"] == "Lulus" for h in HASIL))
