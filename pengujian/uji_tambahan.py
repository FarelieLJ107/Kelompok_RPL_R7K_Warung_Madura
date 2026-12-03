# -*- coding: utf-8 -*-
"""Uji tambahan (TC-50 s.d. TC-55) untuk kebutuhan nonfungsional yang belum diuji pada versi sebelumnya.
Dijalankan pada Apache + mod_php (seperti XAMPP) dan MariaDB. Hasil ditambahkan ke hasil_uji.json."""
import json, os, re, statistics, subprocess, sys, threading, time
import requests
from playwright.sync_api import sync_playwright

BASE = os.environ.get("KASIR_BASE", "http://127.0.0.1:8081/kasir-warung/")
HASIL = sys.argv[1]
START_DB = sys.argv[2]          # skrip untuk menyalakan ulang MariaDB
hasil = json.load(open(HASIL))


def sql(q, db="db_kasir_warung"):
    return subprocess.run(["mariadb", "-uroot", "-h127.0.0.1", "-N", "-B", db, "-e", q], capture_output=True, text=True).stdout.strip()


def catat(id_, skenario, kebutuhan, data, harapan, aktual, lulus):
    hasil.append(dict(id=id_, skenario=skenario, kebutuhan=kebutuhan, data=data, harapan=harapan, aktual=aktual,
                      status="Lulus" if lulus else "GAGAL"))
    print(("OK  " if lulus else "FAIL"), id_, skenario, "|", aktual)


def csrf(h):
    m = re.search(r'name="csrf" value="([0-9a-f]+)"', h)
    return m.group(1) if m else ""


def masuk(u, p):
    s = requests.Session()
    s.post(BASE + "login.php", data={"csrf": csrf(s.get(BASE + "login.php").text), "username": u, "password": p})
    return s


def jual(s, items, bayar):
    d = [("csrf", csrf(s.get(BASE + "kasir.php").text)), ("uang_dibayar", str(bayar))]
    for i, j in items:
        d += [("item_id[]", str(i)), ("item_jumlah[]", str(j))]
    return s.post(BASE + "kasir.php", data=d)


# ---------------------------------------------------------------- TC-50 .htaccess
folder = ["config/database.php", "controller/Controller.php", "entity/Produk.php", "views/header.php", "database/db_kasir_warung.sql"]
kode = {f: requests.get(BASE + f).status_code for f in folder}
catat("TC-50", "Membuka file internal langsung dari browser", "NFR-14, NFR-17 (pengamanan folder)",
      "GET " + ", ".join(folder), "Apache menolak (HTTP 403); file koneksi dan SQL tidak dapat diunduh",
      "; ".join(f"{f}: {c}" for f, c in kode.items()), all(c == 403 for c in kode.values()))

# ---------------------------------------------------------------- TC-51 waktu respons
pem, siti = masuk("pemilik", "pemilik123"), masuk("siti", "pegawai123")
halaman = [(pem, "dashboard.php"), (siti, "kasir.php"), (pem, "riwayat_transaksi.php"), (pem, "produk_stok.php"),
           (pem, "laporan.php"), (pem, "akun_pegawai.php"), (siti, "kasir.php?cari=gula")]
waktu = {}
for s, h in halaman:
    t = []
    for _ in range(10):
        a = time.perf_counter(); r = s.get(BASE + h); t.append(time.perf_counter() - a)
        assert r.status_code == 200, (h, r.status_code)
    waktu[h] = t
t = []
for _ in range(10):
    a = time.perf_counter(); r = jual(siti, [(4, 1)], 20000); t.append(time.perf_counter() - a)
    assert "struk.php" in r.url
waktu["simpan transaksi"] = t
maks = max(max(v) for v in waktu.values())
catat("TC-51", "Waktu respons halaman dan penyimpanan transaksi", "NFR-01",
      "Setiap halaman M1–M6, pencarian produk, dan simpan transaksi masing-masing 10 kali pada localhost",
      "Setiap permintaan selesai ≤ 3 detik",
      f"rata-rata {statistics.mean(sum(waktu.values(), [])) * 1000:.0f} ms; terlama {maks * 1000:.0f} ms "
      f"({max(waktu, key=lambda k: max(waktu[k]))})", maks <= 3)

# ---------------------------------------------------------------- TC-52 tiga pengguna bersamaan
akun = [("pemilik", "pemilik123"), ("siti", "pegawai123"), ("rizky", "pegawai123")]
sesi = [masuk(u, p) for u, p in akun]
id_air = int(sql("SELECT id_produk FROM produk WHERE kode_produk='BRG006'"))
stok_awal = int(sql(f"SELECT stok FROM produk WHERE id_produk={id_air}"))
jml_awal = int(sql("SELECT COUNT(*) FROM transaksi"))
gagal = []


def kerja(s, nama):
    for _ in range(5):
        r = jual(s, [(id_air, 1)], 5000)
        if "struk.php" not in r.url:
            gagal.append(nama)


th = [threading.Thread(target=kerja, args=(s, u)) for s, (u, _) in zip(sesi, akun)]
[x.start() for x in th]; [x.join() for x in th]
stok_akhir = int(sql(f"SELECT stok FROM produk WHERE id_produk={id_air}"))
jml_akhir = int(sql("SELECT COUNT(*) FROM transaksi"))
per_akun = sql("SELECT p.username, COUNT(*) FROM transaksi t JOIN pengguna p USING(id_pengguna) "
               f"WHERE t.id_transaksi > (SELECT MAX(id_transaksi) - 15 FROM transaksi) GROUP BY p.username ORDER BY 1").replace("\t", "=").replace("\n", ", ")
ok = not gagal and jml_akhir - jml_awal == 15 and stok_awal - stok_akhir == 15
catat("TC-52", "Tiga pengguna login dan menyimpan transaksi bersamaan", "NFR-03, NFR-04",
      "Pemilik, Siti, dan Rizky login di sesi terpisah; masing-masing menyimpan 5 transaksi 1 Air Mineral secara paralel",
      "15 transaksi tersimpan, stok berkurang tepat 15, tidak ada kesalahan",
      f"transaksi +{jml_akhir - jml_awal} ({per_akun}); stok Air Mineral {stok_awal} → {stok_akhir}; gagal: {len(gagal)}", ok)

# ---------------------------------------------------------------- TC-53 data tetap ada setelah server dinyalakan ulang
no_terakhir = sql("SELECT no_transaksi FROM transaksi ORDER BY id_transaksi DESC LIMIT 1")
subprocess.run(["apachectl", "stop"], capture_output=True)
subprocess.run(["mariadb-admin", "-uroot", "-h127.0.0.1", "shutdown"], capture_output=True)
time.sleep(3)
mati = subprocess.run(["mariadb", "-uroot", "-h127.0.0.1", "-e", "select 1"], capture_output=True).returncode != 0
subprocess.run(["bash", START_DB]); time.sleep(6)
subprocess.run(["apachectl", "start"], capture_output=True); time.sleep(2)
s = masuk("pemilik", "pemilik123")
ada = no_terakhir in s.get(BASE + "riwayat_transaksi.php").text
catat("TC-53", "Transaksi tetap tersedia setelah server dimatikan dan dinyalakan ulang", "NFR-16",
      f"Catat no. transaksi terakhir ({no_terakhir}); matikan Apache dan MariaDB; nyalakan ulang; buka Riwayat",
      "Transaksi terakhir masih tampil di Riwayat Transaksi",
      f"server mati: {'ya' if mati else 'tidak'}; {no_terakhir} {'tampil' if ada else 'TIDAK tampil'} setelah dinyalakan ulang", mati and ada)

# ---------------------------------------------------------------- TC-54 backup dan restore
tabel = ["pengguna", "produk", "transaksi", "detail_transaksi"]
hitung = lambda db: {t: sql(f"SELECT COUNT(*) FROM {t}", db) for t in tabel}
sebelum = hitung("db_kasir_warung")
dump = subprocess.run(["mariadb-dump", "-uroot", "-h127.0.0.1", "--databases", "db_kasir_warung"], capture_output=True, text=True).stdout
sql("DROP DATABASE db_kasir_warung", "mysql")
hilang = sql("SHOW DATABASES LIKE 'db_kasir_warung'", "mysql") == ""
subprocess.run(["mariadb", "-uroot", "-h127.0.0.1"], input=dump, text=True)
sesudah = hitung("db_kasir_warung")
bisa_login = "dashboard.php" in masuk("pemilik", "pemilik123").get(BASE + "dashboard.php").url
catat("TC-54", "Cadangkan lalu pulihkan database", "NFR-07",
      "Ekspor db_kasir_warung ke file .sql (mariadb-dump, format yang sama dengan Export SQL phpMyAdmin); hapus database; impor kembali",
      "Jumlah data tiap tabel sama seperti sebelum dicadangkan dan aplikasi dapat dipakai lagi",
      f"database terhapus: {'ya' if hilang else 'tidak'}; sebelum {sebelum}; sesudah {sesudah}; login Pemilik {'berhasil' if bisa_login else 'gagal'}",
      hilang and sebelum == sesudah and bisa_login)

# ---------------------------------------------------------------- TC-55 tampilan ponsel
HAL = {"pemilik": ["dashboard.php", "kasir.php", "riwayat_transaksi.php", "produk_stok.php", "produk_stok.php?aksi=tambah",
                   "laporan.php", "akun_pegawai.php"], "siti": ["kasir.php", "riwayat_transaksi.php"]}
lebar = {}
with sync_playwright() as p:
    b = p.chromium.launch(executable_path="/usr/bin/google-chrome", args=["--no-sandbox"])
    for u, pw in (("pemilik", "pemilik123"), ("siti", "pegawai123")):
        pg = b.new_context(viewport={"width": 390, "height": 844}).new_page()
        pg.goto(BASE + "login.php"); pg.fill("#username", u); pg.fill("#password", pw)
        pg.click("button[type=submit]"); pg.wait_for_load_state("networkidle")
        for h in HAL[u]:
            pg.goto(BASE + h); pg.wait_for_load_state("networkidle")
            lebar[f"{u}:{h}"] = pg.evaluate("document.documentElement.scrollWidth")
    b.close()
terlebar = max(lebar.values())
catat("TC-55", "Seluruh halaman dibuka di layar ponsel", "SRS 6 b) (responsive design), NFR-15",
      "Chrome lebar 390 px (ukuran ponsel); Pemilik membuka M1–M6 dan form produk, Pegawai membuka M2 dan M3",
      "Tidak ada halaman yang melebar keluar layar (lebar isi ≤ 390 px)",
      f"{len(lebar)} halaman diperiksa; lebar isi terbesar {terlebar} px", terlebar <= 390)

json.dump(hasil, open(HASIL, "w"), ensure_ascii=False, indent=1)
print("TOTAL", len(hasil), "LULUS", sum(h["status"] == "Lulus" for h in hasil))
