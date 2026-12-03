# -*- coding: utf-8 -*-
"""Uji KasirUI di browser (TC-49) dan tangkapan layar aplikasi yang berjalan."""
import json, sys
from playwright.sync_api import sync_playwright

import os
BASE = os.environ.get("KASIR_BASE", "http://127.0.0.1:8080/")
OUT = sys.argv[1]
HASIL = sys.argv[2]
hasil = json.load(open(HASIL))


def login(pg, u, p):
    pg.goto(BASE + "login.php")
    pg.fill("#username", u); pg.fill("#password", p)
    pg.click("button[type=submit]")
    pg.wait_for_load_state("networkidle")


def shot(pg, nama, full=False):
    pg.wait_for_timeout(150)
    pg.screenshot(path=f"{OUT}/{nama}.png", full_page=full)


with sync_playwright() as p:
    b = p.chromium.launch(executable_path="/usr/bin/google-chrome", args=["--no-sandbox"])
    ctx = b.new_context(viewport={"width": 1280, "height": 800}, device_scale_factor=1.5)
    pg = ctx.new_page()
    # ---- Login
    pg.goto(BASE + "login.php"); shot(pg, "A01_login")
    pg.fill("#username", "siti"); pg.fill("#password", "salah1234"); pg.click("button[type=submit]"); pg.wait_for_load_state()
    shot(pg, "A01b_login_gagal")
    # ---- Kasir oleh Pegawai: uji perhitungan JavaScript (NFR-02)
    login(pg, "siti", "pegawai123")
    cek = []
    pg.fill("#kCari", "gula"); pg.wait_for_selector("[data-tambah='0']"); pg.click("[data-tambah='0']")
    pg.fill("#kCari", "air"); pg.wait_for_selector("text=Air Mineral 600 ml"); pg.fill("[data-qty='0']", "2"); pg.click("[data-tambah='0']")
    pg.fill("#kCari", "sabun"); pg.wait_for_selector("text=Sabun Cuci Piring 400 ml"); pg.click("[data-tambah='0']")
    cek.append(("total setelah 3 item", pg.inner_text("#kTotal"), "Rp35.000"))
    cek.append(("tombol simpan saat uang kosong", pg.is_disabled("#kSimpan"), True))
    pg.fill("#kBayar", "30000")
    cek.append(("kembalian saat uang kurang", pg.inner_text("#kKembalian"), "—"))
    cek.append(("tombol simpan saat uang kurang", pg.is_disabled("#kSimpan"), True))
    shot(pg, "A03c_kasir_uang_kurang")
    pg.fill("#kBayar", "50000")
    cek.append(("kembalian Rp50.000", pg.inner_text("#kKembalian"), "Rp15.000"))
    cek.append(("tombol simpan saat valid", pg.is_disabled("#kSimpan"), False))
    pg.fill("#kCari", "minyak"); pg.wait_for_selector("text=Minyak Goreng 1 L"); pg.fill("[data-qty='0']", "9"); pg.click("[data-tambah='0']")
    cek.append(("pesan jumlah melebihi stok", "Sisa stok Minyak Goreng 1 L: 6 botol" in pg.inner_text("#kPesan"), True))
    shot(pg, "A03b_kasir_stok")
    pg.fill("#kCari", "gula"); pg.wait_for_timeout(900)
    shot(pg, "A03_kasir")
    pg.click("#kSimpan"); pg.wait_for_load_state("networkidle")
    cek.append(("struk tampil setelah simpan", "TOTAL" in pg.inner_text("#struk"), True))
    shot(pg, "A04_struk")
    ok = all(a == c for _, a, c in cek)
    hasil.append(dict(id="TC-49", skenario="Perhitungan otomatis di halaman Kasir (browser)", kebutuhan="FR-14, FR-15, FR-16, FR-17, FR-18, NFR-02",
                      data="Di browser: tambah 1 Gula, 2 Air Mineral, 1 Sabun; uang 30.000 lalu 50.000; coba 9 Minyak Goreng (stok 6)",
                      harapan="Total Rp35.000 dan kembalian Rp15.000 tampil tanpa memuat ulang; tombol Simpan nonaktif saat uang kurang; jumlah > stok ditolak",
                      aktual="; ".join(f"{n}: {a}" for n, a, _ in cek), status="Lulus" if ok else "GAGAL"))
    print("TC-49", ok, cek)
    pg.goto(BASE + "riwayat_transaksi.php"); shot(pg, "A05b_riwayat_pegawai")
    pg.goto(BASE + "dashboard.php"); shot(pg, "A14_akses_ditolak")
    # ---- Pemilik
    ctx2 = b.new_context(viewport={"width": 1280, "height": 800}, device_scale_factor=1.5)
    q = ctx2.new_page()
    login(q, "pemilik", "pemilik123")
    shot(q, "A02_dashboard", full=True)
    q.goto(BASE + "riwayat_transaksi.php"); shot(q, "A05_riwayat_pemilik")
    q.click("text=Detail >> nth=0"); q.wait_for_load_state(); shot(q, "A06_detail")
    q.goto(BASE + "produk_stok.php"); shot(q, "A07_produk", full=True)
    q.goto(BASE + "produk_stok.php?aksi=tambah")
    q.fill("#f_kode_produk", "BRG004"); q.fill("#f_harga_jual", "0"); q.fill("#f_stok", "10"); q.fill("#f_stok_minimum", "3"); q.fill("#f_satuan", "bungkus")
    q.click("text=Simpan"); q.wait_for_load_state(); shot(q, "A08b_produk_gagal")
    q.goto(BASE + "produk_stok.php?aksi=ubah&id=2"); shot(q, "A08_produk_ubah")
    q.goto(BASE + "produk_stok.php?aksi=stok&id=2"); shot(q, "A09_tambah_stok")
    q.goto(BASE + "produk_stok.php?aksi=hapus&id=9"); shot(q, "A10_hapus_produk")
    q.goto(BASE + "laporan.php"); shot(q, "A11_laporan", full=True)
    q.goto(BASE + "laporan.php?tgl_awal=2026-12-05&tgl_akhir=2026-12-01"); shot(q, "A11b_laporan_gagal")
    q.goto(BASE + "akun_pegawai.php"); shot(q, "A12_akun")
    q.goto(BASE + "akun_pegawai.php?aksi=tambah"); q.fill("#a_username", "siti"); q.fill("#a_password", "123"); q.click("text=Simpan"); q.wait_for_load_state()
    shot(q, "A13_akun_gagal")
    q.goto(BASE + "akun_pegawai.php?aksi=reset&id=3"); shot(q, "A13b_reset")
    q.goto(BASE + "akun_pegawai.php?aksi=hapus&id=3"); shot(q, "A13c_hapus_akun")
    # ---- Ponsel
    ctx3 = b.new_context(viewport={"width": 390, "height": 844}, device_scale_factor=2)
    m = ctx3.new_page(); login(m, "pemilik", "pemilik123")
    shot(m, "M_dashboard", full=True)
    m.goto(BASE + "laporan.php"); shot(m, "M_laporan", full=True)
    b.close()

json.dump(hasil, open(HASIL, "w"), ensure_ascii=False, indent=1)
