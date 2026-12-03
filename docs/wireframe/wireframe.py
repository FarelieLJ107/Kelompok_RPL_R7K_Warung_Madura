# -*- coding: utf-8 -*-
"""Wireframe low-fidelity WF-01..WF-09 dan alur navigasi NAV-01 (SVG -> PNG).
Sumber isi: SRS 3.1 (daftar halaman, menu sesuai peran, nama pengguna, Logout, pesan),
FR-01..FR-45, dan pesan boundary Sequence Diagram Tugas 4 (LoginUI, KasirUI, dst.).
Gaya hitam-putih/abu-abu sesuai pengertian wireframe pada materi P09 (sketsa layout kasar)."""
import html, os, subprocess, sys

OUT = sys.argv[1]
os.makedirs(OUT, exist_ok=True)
E = lambda s: html.escape(str(s), quote=False)
INK, MID, LIG, BG = "#222", "#777", "#d9d9d9", "#f4f4f4"
F = "Liberation Sans, Arial, sans-serif"


class C:
    def __init__(self, w=1280, h=800):
        self.w, self.h, self.o, self.n = w, h, [], 0

    def rect(self, x, y, w, h, fill="#fff", stroke=INK, sw=1.5, rx=4, dash=None):
        d = f' stroke-dasharray="{dash}"' if dash else ""
        self.o.append(f'<rect x="{x}" y="{y}" width="{w}" height="{h}" rx="{rx}" fill="{fill}" stroke="{stroke}" stroke-width="{sw}"{d}/>')

    def text(self, x, y, s, size=15, bold=False, color=INK, anchor="start", italic=False):
        st = (' font-weight="bold"' if bold else "") + (' font-style="italic"' if italic else "")
        self.o.append(f'<text x="{x}" y="{y}" font-family="{F}" font-size="{size}" fill="{color}" text-anchor="{anchor}"{st}>{E(s)}</text>')

    def line(self, x1, y1, x2, y2, color=LIG, sw=2, dash=None, arrow=False):
        d = f' stroke-dasharray="{dash}"' if dash else ""
        m = ' marker-end="url(#ar)"' if arrow else ""
        self.o.append(f'<line x1="{x1}" y1="{y1}" x2="{x2}" y2="{y2}" stroke="{color}" stroke-width="{sw}"{d}{m}/>')

    def textline(self, x, y, w, n=1, gap=14):
        for i in range(n):
            self.line(x, y + i * gap, x + (w if i < n - 1 else w * 0.6), y + i * gap, LIG, 6)

    def button(self, x, y, w, label, primary=True, h=34):
        self.rect(x, y, w, h, fill=INK if primary else "#fff", rx=5)
        self.text(x + w / 2, y + h / 2 + 5, label, 13, bold=True, color="#fff" if primary else INK, anchor="middle")

    def field(self, x, y, w, label, ph="", h=34):
        self.text(x, y - 7, label, 13, bold=True)
        self.rect(x, y, w, h, fill="#fff", stroke=MID, rx=4)
        if ph:
            self.text(x + 10, y + h / 2 + 5, ph, 12, color=MID, italic=True)

    def img(self, x, y, w, h):
        self.rect(x, y, w, h, fill=BG, stroke=MID)
        self.line(x, y, x + w, y + h, MID, 1); self.line(x + w, y, x, y + h, MID, 1)

    def table(self, x, y, w, cols, rows=4, rh=30, aksi=None):
        self.rect(x, y, w, rh, fill=LIG, stroke=MID, rx=0)
        cx = x + 10
        aw = (sum(9 * len(a) + 19 for a in aksi) + 8) if aksi else 0
        cw = (w - aw) / (len(cols) - 1) if aksi else w / len(cols)
        for i, c in enumerate(cols):
            if aksi and i == len(cols) - 1:
                cx = x + w - sum(9 * len(a) + 19 for a in aksi) - 4
            self.text(cx, y + 20, c, 12, bold=True); cx += cw
        for r in range(rows):
            yy = y + rh * (r + 1)
            self.rect(x, yy, w, rh, fill="#fff", stroke=LIG, rx=0, sw=1)
            for k in range(len(cols) - (1 if aksi else 0)):
                self.line(x + 10 + k * cw, yy + 15, x + 10 + k * cw + cw * 0.6, yy + 15, LIG, 6)
            if aksi:
                ax = x + w - sum(9 * len(a) + 19 for a in aksi) - 4
                for a in aksi:
                    bw = 9 * len(a) + 14
                    self.rect(ax, yy + 5, bw, 20, fill="#fff", stroke=MID, rx=3, sw=1)
                    self.text(ax + bw / 2, yy + 19, a, 11, anchor="middle"); ax += bw + 5
        return y + rh * (rows + 1)

    def tag(self, x, y):
        """Nomor anotasi (lingkaran hitam) yang dijelaskan pada tabel komponen."""
        self.n += 1
        self.o.append(f'<circle cx="{x}" cy="{y}" r="13" fill="#000"/>')
        self.text(x, y + 5, str(self.n), 13, bold=True, color="#fff", anchor="middle")

    def save(self, name, title):
        svg = (f'<svg xmlns="http://www.w3.org/2000/svg" width="{self.w}" height="{self.h + 44}" viewBox="0 0 {self.w} {self.h + 44}">'
               '<defs><marker id="ar" markerWidth="10" markerHeight="8" refX="9" refY="4" orient="auto"><path d="M0,0 L10,4 L0,8 z" fill="#222"/></marker></defs>'
               f'<rect width="100%" height="100%" fill="#fff"/>'
               f'<text x="16" y="28" font-family="{F}" font-size="19" font-weight="bold" fill="{INK}">{E(title)}</text>'
               f'<g transform="translate(0,44)">' + "".join(self.o) + "</g></svg>")
        p = f"{OUT}/{name}.svg"
        open(p, "w").write(svg)
        subprocess.run(["rsvg-convert", "-z", "1.5", p, "-o", f"{OUT}/{name}.png"], check=True)


MENU = {"Pemilik": ["Dashboard", "Kasir", "Riwayat Transaksi", "Produk & Stok", "Laporan", "Kelola Akun Pegawai"],
        "Pegawai": ["Kasir", "Riwayat Transaksi"]}


def shell(c, peran, aktif, judul, sub):
    """Kerangka halaman setelah login (SRS 3.1): menu sesuai peran, judul, nama pengguna, Logout."""
    c.rect(0, 0, c.w, c.h, fill="#fff", stroke=MID, rx=0)
    c.rect(0, 0, 230, c.h, fill=BG, stroke=MID, rx=0)
    c.img(16, 16, 40, 40); c.text(66, 32, "Nama Warung", 14, bold=True); c.textline(66, 46, 120)
    y = 84
    for m in MENU[peran]:
        if m == aktif:
            c.rect(10, y - 4, 210, 34, fill=INK, rx=5); c.text(24, y + 18, m, 14, bold=True, color="#fff")
        else:
            c.text(24, y + 18, m, 14)
        y += 40
    c.tag(215, 84 - 14)
    c.rect(230, 0, c.w - 230, 70, fill="#fff", stroke=MID, rx=0)
    c.text(256, 32, judul, 22, bold=True); c.text(256, 54, sub, 13, color=MID)
    c.text(c.w - 130, 30, "Nama Pengguna", 13, bold=True, anchor="end"); c.text(c.w - 130, 48, peran, 12, color=MID, anchor="end")
    c.button(c.w - 115, 18, 90, "Logout", primary=False)
    c.tag(c.w - 128, 62)


# ---------------------------------------------------------------- WF-01 Login
c = C()
c.rect(0, 0, c.w, c.h, fill=BG, stroke=MID, rx=0)
x0, y0 = 440, 130
c.rect(x0, y0, 400, 470, fill="#fff")
c.img(x0 + 30, y0 + 28, 48, 48); c.text(x0 + 92, y0 + 50, "Nama Warung", 16, bold=True); c.textline(x0 + 92, y0 + 66, 170)
c.tag(x0 + 380, y0 + 30)
c.text(x0 + 30, y0 + 120, "Masuk ke Akun", 21, bold=True)
c.rect(x0 + 30, y0 + 140, 340, 34, fill=BG, stroke=MID, dash="5,4"); c.text(x0 + 44, y0 + 162, "⚠ Username atau password salah.", 13, color=MID)
c.tag(x0 + 380, y0 + 157)
c.field(x0 + 30, y0 + 215, 340, "Username"); c.field(x0 + 30, y0 + 285, 340, "Password", "••••••••")
c.tag(x0 + 380, y0 + 250)
c.button(x0 + 30, y0 + 345, 340, "Masuk", h=40); c.tag(x0 + 380, y0 + 365)
c.textline(x0 + 30, y0 + 420, 300, 2)
c.save("WF01", "WF-01 Halaman Login (LoginUI)")

# ---------------------------------------------------------------- WF-02 Dashboard
c = C(); shell(c, "Pemilik", "Dashboard", "Dashboard", "Ringkasan usaha hari ini, DD-MM-YYYY")
for i, t in enumerate(["Total penjualan hari ini", "Jumlah transaksi hari ini", "Produk perlu dibeli"]):
    x = 256 + i * 340
    c.rect(x, 96, 320, 100); c.text(x + 16, 122, t, 12, bold=True, color=MID); c.text(x + 16, 162, "Rp0" if i == 0 else "0", 30, bold=True)
c.tag(1250, 110)
c.rect(256, 220, 490, 330); c.text(272, 248, "Produk terlaris bulan ini (maks. 5)", 15, bold=True)
for i in range(5):
    y = 280 + i * 50; c.text(272, y, str(i + 1), 13); c.textline(296, y - 4, 200); c.line(296, y + 14, 296 + 400 - i * 70, y + 14, MID, 8)
c.tag(735, 232)
c.rect(766, 220, 494, 330); c.text(782, 248, "Stok menipis dan habis", 15, bold=True); c.button(1095, 228, 150, "Buka Produk & Stok", primary=False, h=28)
c.table(782, 270, 462, ["Produk", "Stok", "Min.", "Status"], rows=4)
c.tag(1250, 232)
c.rect(256, 575, 1004, 60, fill=BG, stroke=MID, dash="5,4"); c.text(276, 610, "Jika belum ada transaksi: nilai 0 dan teks \"Belum ada transaksi\"", 13, color=MID, italic=True)
c.tag(1250, 590)
c.save("WF02", "WF-02 M1 Dashboard (DashboardUI) — Pemilik")

# ---------------------------------------------------------------- WF-03 Kasir
c = C(); shell(c, "Pegawai", "Kasir", "Kasir", "Catat transaksi penjualan tunai")
c.rect(256, 96, 450, 360); c.text(272, 124, "1. Cari produk", 15, bold=True)
c.field(272, 160, 418, "Kode atau nama produk", "ketik kode/nama…"); c.tag(695, 110)
for i in range(3):
    y = 214 + i * 66
    c.rect(272, y, 418, 56, fill=BG, stroke=LIG); c.textline(286, y + 20, 160); c.textline(286, y + 38, 220)
    c.rect(560, y + 12, 50, 30, stroke=MID); c.text(585, y + 32, "1", 13, anchor="middle"); c.button(620, y + 12, 60, "Tambah", h=30)
c.tag(695, 230)
c.rect(726, 96, 534, 600); c.text(742, 124, "2. Daftar belanja", 15, bold=True)
c.table(742, 140, 502, ["Produk", "Harga", "Jumlah", "Subtotal", "Aksi"], rows=3, aksi=["Hapus"]); c.tag(1250, 150)
c.rect(742, 276, 502, 44, fill=BG, stroke=MID, dash="5,4"); c.text(756, 304, "⚠ Sisa stok <produk>: <n> <satuan>", 13, color=MID); c.tag(1250, 290)
c.rect(742, 336, 502, 200, fill=BG); c.text(758, 372, "Total belanja", 15, bold=True); c.text(1228, 376, "Rp0", 30, bold=True, anchor="end")
c.field(758, 410, 470, "3. Uang dibayar (tunai)"); c.text(758, 500, "Kembalian", 15, bold=True); c.text(1228, 504, "Rp0", 26, bold=True, anchor="end")
c.tag(1250, 350)
c.rect(742, 560, 502, 44, fill=LIG, stroke=MID, rx=5); c.text(993, 588, "Simpan Transaksi (nonaktif sampai data valid)", 13, bold=True, color=MID, anchor="middle")
c.tag(1250, 575)
c.textline(742, 630, 480, 2)
c.save("WF03", "WF-03 M2 Kasir (KasirUI) — Pemilik dan Pegawai")

# ---------------------------------------------------------------- WF-04 Struk
c = C(); shell(c, "Pegawai", "Kasir", "Struk Transaksi", "Transaksi berhasil disimpan")
c.rect(256, 90, 1004, 40, fill=BG, stroke=MID, dash="5,4"); c.text(272, 115, "✓ Transaksi berhasil disimpan. Stok produk sudah dikurangi.", 13, color=MID); c.tag(1250, 100)
c.rect(520, 150, 470, 470, stroke=MID)
c.text(755, 182, "NAMA WARUNG", 15, bold=True, anchor="middle"); c.textline(600, 200, 310)
for i, t in enumerate(["No", "Tanggal", "Kasir"]):
    c.text(540, 240 + i * 22, t, 13); c.textline(780, 236 + i * 22, 180)
c.line(540, 312, 970, 312, MID, 1, "4,3")
for i in range(3):
    c.textline(540, 334 + i * 40, 200); c.textline(560, 350 + i * 40, 120); c.textline(870, 350 + i * 40, 90)
c.line(540, 460, 970, 460, MID, 1, "4,3")
for i, t in enumerate(["TOTAL", "Tunai", "Kembalian"]):
    c.text(540, 486 + i * 24, t, 13, bold=(i == 0)); c.textline(870, 482 + i * 24, 90)
c.textline(620, 580, 260)
c.tag(1000, 165)
c.button(600, 640, 140, "Cetak Struk", primary=False); c.button(760, 640, 160, "Transaksi Baru"); c.tag(935, 657)
c.rect(256, 700, 1004, 50, fill=BG, stroke=MID, dash="5,4")
c.text(276, 731, "Dari Riwayat Transaksi, halaman yang sama dipakai sebagai Detail Transaksi dengan tombol \"Kembali ke Riwayat\"", 13, color=MID, italic=True)
c.tag(1250, 715)
c.save("WF04", "WF-04 Struk dan Detail Transaksi (StrukUI, DialogCetakBrowser)")

# ---------------------------------------------------------------- WF-05 Riwayat
c = C(); shell(c, "Pemilik", "Riwayat Transaksi", "Riwayat Transaksi", "Seluruh transaksi (Pemilik) / transaksi akun sendiri (Pegawai)")
c.rect(256, 96, 1004, 90)
c.field(276, 132, 200, "Dari tanggal", "DD-MM-YYYY"); c.field(496, 132, 200, "Sampai tanggal", "DD-MM-YYYY"); c.button(716, 132, 120, "Tampilkan")
c.tag(1250, 110)
c.rect(256, 206, 1004, 300)
c.table(276, 222, 964, ["No. Transaksi", "Tanggal & Waktu", "Pencatat*", "Total", "Aksi"], rows=7, aksi=["Detail"])
c.tag(1250, 220)
c.text(276, 540, "* Kolom Pencatat hanya tampil untuk Pemilik. Pegawai hanya melihat transaksi yang dicatatnya.", 13, color=MID, italic=True)
c.rect(256, 570, 1004, 50, fill=BG, stroke=MID, dash="5,4"); c.text(276, 600, "⚠ Tanggal awal tidak boleh melebihi tanggal akhir. / Belum ada transaksi.", 13, color=MID); c.tag(1250, 585)
c.save("WF05", "WF-05 M3 Riwayat Transaksi (RiwayatTransaksiUI)")

# ---------------------------------------------------------------- WF-06 Produk & Stok
c = C(1280, 900); shell(c, "Pemilik", "Produk & Stok", "Produk & Stok", "Data barang dan persediaan")
c.rect(256, 90, 1004, 260, stroke=INK, sw=2.2); c.text(272, 118, "Panel form: Tambah Produk / Ubah Produk", 15, bold=True)
c.field(272, 150, 470, "Kode produk *"); c.field(772, 150, 470, "Nama produk *")
c.field(272, 220, 470, "Satuan *"); c.field(772, 220, 470, "Harga jual (Rp) *")
c.field(272, 290, 300, "Stok awal / koreksi *", h=30); c.field(612, 290, 300, "Stok minimum *", h=30)
c.button(1000, 300, 100, "Batal", primary=False, h=30); c.button(1120, 300, 120, "Simpan", h=30)
c.tag(1250, 100)
c.rect(256, 366, 1004, 54, fill=BG, stroke=MID, dash="5,4")
c.text(272, 398, "Panel lain di posisi yang sama: Tambah Stok (jumlah barang masuk ≥ 1) dan konfirmasi Hapus Produk", 13, color=MID, italic=True); c.tag(1250, 380)
c.rect(256, 436, 1004, 440)
c.field(272, 470, 300, "Cari produk", "kode atau nama…"); c.button(582, 470, 70, "Cari", primary=False); c.button(1100, 470, 140, "+ Tambah Produk"); c.tag(1250, 450)
for i, t in enumerate(["✓ Tersedia n", "! Menipis n", "✕ Habis n"]):
    c.rect(272 + i * 120, 516, 110, 24, fill=BG, stroke=MID, rx=12); c.text(327 + i * 120, 533, t, 12, anchor="middle")
c.tag(650, 528)
c.table(272, 552, 972, ["Kode", "Nama produk", "Satuan", "Harga", "Stok", "Min.", "Status", "Aksi"], rows=9,
        aksi=["Ubah", "+ Stok", "Hapus"])
c.tag(1250, 565)
c.save("WF06", "WF-06 M4 Produk & Stok (ProdukUI) — Pemilik")

# ---------------------------------------------------------------- WF-07 Laporan
c = C(1280, 860); shell(c, "Pemilik", "Laporan", "Laporan", "Laporan penjualan dan ringkasan usaha")
c.rect(256, 90, 1004, 80)
c.field(276, 122, 200, "Tanggal awal", "DD-MM-YYYY"); c.field(496, 122, 200, "Tanggal akhir", "DD-MM-YYYY")
c.button(716, 122, 120, "Tampilkan"); c.button(846, 122, 90, "Cetak", primary=False); c.tag(1250, 100)
for i, t in enumerate(["Total pendapatan", "Jumlah transaksi", "Unit produk terjual"]):
    x = 256 + i * 340
    c.rect(x, 190, 320, 90); c.text(x + 16, 214, t, 12, bold=True, color=MID); c.text(x + 16, 254, "Rp0" if i == 0 else "0", 28, bold=True)
c.tag(1250, 200)
c.rect(256, 300, 620, 520); c.text(272, 328, "Rincian penjualan per produk", 15, bold=True)
c.table(272, 344, 588, ["#", "Produk", "Unit", "Total"], rows=12); c.tag(865, 312)
c.text(272, 805, "Diurutkan dari unit terjual terbanyak; 3 teratas diberi penanda Terlaris", 12, color=MID, italic=True)
c.rect(896, 300, 364, 300); c.text(912, 328, "Stok menipis dan habis", 15, bold=True)
c.table(912, 344, 332, ["Produk", "Stok", "Status"], rows=6); c.tag(1250, 312)
c.save("WF07", "WF-07 M5 Laporan (LaporanUI) — Pemilik")

# ---------------------------------------------------------------- WF-08 Kelola Akun Pegawai
c = C(); shell(c, "Pemilik", "Kelola Akun Pegawai", "Kelola Akun Pegawai", "Akun untuk Pegawai warung")
c.rect(256, 90, 1004, 210, stroke=INK, sw=2.2); c.text(272, 118, "Panel form: Tambah Akun Pegawai", 15, bold=True)
c.field(272, 150, 300, "Nama *"); c.field(592, 150, 300, "Username *"); c.field(912, 150, 330, "Password (min. 8 karakter) *")
c.button(1020, 245, 100, "Batal", primary=False); c.button(1130, 245, 110, "Simpan"); c.tag(1250, 100)
c.rect(256, 316, 1004, 50, fill=BG, stroke=MID, dash="5,4")
c.text(272, 346, "Panel lain di posisi yang sama: Reset Password (password baru ≥ 8 karakter) dan konfirmasi Hapus Akun", 13, color=MID, italic=True); c.tag(1250, 330)
c.rect(256, 386, 1004, 330)
c.text(272, 416, "Akun Pemilik tidak dikelola di menu ini.", 13, color=MID, italic=True); c.button(1060, 400, 180, "+ Tambah Akun Pegawai")
c.tag(1250, 395)
c.table(272, 440, 972, ["Nama", "Username", "Peran", "Aksi"], rows=4, aksi=["Reset Password", "Hapus"]); c.tag(1250, 455)
c.save("WF08", "WF-08 M6 Kelola Akun Pegawai (AkunPegawaiUI) — Pemilik")

# ---------------------------------------------------------------- WF-09 Akses Ditolak
c = C(); shell(c, "Pegawai", "", "Akses Ditolak", "")
c.rect(256, 100, 1004, 360)
c.o.append(f'<circle cx="758" cy="180" r="34" fill="{BG}" stroke="{INK}" stroke-width="2"/>'); c.text(758, 194, "!", 38, bold=True, anchor="middle")
c.text(758, 250, "Akses ditolak", 20, bold=True, anchor="middle"); c.textline(530, 285, 460, 2)
c.button(668, 350, 180, "Kembali ke Kasir"); c.tag(1250, 115)
c.save("WF09", "WF-09 Halaman Akses Ditolak (hasil Controller.cekHakAkses)")

# ---------------------------------------------------------------- NAV-01 alur navigasi
c = C(1340, 760)
B = {}


def box(k, x, y, w, label, sub="", h=58, fill="#fff", sw=1.6):
    B[k] = (x, y, w, h)
    c.rect(x, y, w, h, fill=fill, sw=sw, rx=8)
    c.text(x + w / 2, y + (h / 2 + 5 if not sub else 25), label, 14, bold=True, anchor="middle")
    if sub:
        c.text(x + w / 2, y + 44, sub, 12, color=MID, anchor="middle")


def arrow(a, b, label="", side=("r", "l"), dy=(0, 0), lx=0, ly=-6, dash=None):
    def pt(k, s, d):
        x, y, w, h = B[k]
        return {"r": (x + w, y + h / 2 + d), "l": (x, y + h / 2 + d), "t": (x + w / 2 + d, y), "b": (x + w / 2 + d, y + h)}[s]
    x1, y1 = pt(a, side[0], dy[0]); x2, y2 = pt(b, side[1], dy[1])
    c.line(x1, y1, x2, y2, INK, 1.6, dash, arrow=True)
    if label:
        c.text((x1 + x2) / 2 + lx, (y1 + y2) / 2 + ly, label, 12, color=INK, anchor="middle")


box("login", 20, 340, 150, "WF-01 Login", "login.php", fill=BG)
box("dash", 300, 90, 190, "WF-02 Dashboard", "dashboard.php")
box("kasir", 300, 340, 190, "WF-03 Kasir", "kasir.php")
box("tolak", 270, 560, 250, "WF-09 Akses Ditolak", "views/akses_ditolak.php")
box("struk", 640, 340, 210, "WF-04 Struk/Detail", "struk.php")
box("riwayat", 640, 520, 210, "WF-05 Riwayat", "riwayat_transaksi.php")
box("produk", 640, 90, 210, "WF-06 Produk & Stok", "produk_stok.php")
box("laporan", 640, 200, 210, "WF-07 Laporan", "laporan.php")
box("akun", 1000, 30, 230, "WF-08 Kelola Akun Pegawai", "akun_pegawai.php")
box("pform", 1000, 160, 230, "Panel form produk", "aksi=tambah|ubah|stok|hapus")
box("aform", 1000, 250, 230, "Panel form akun", "aksi=tambah|reset|hapus")
box("cetak", 1000, 340, 230, "Dialog cetak browser", "window.print()", fill=BG)
arrow("login", "dash", "Pemilik (FR-03)", ("t", "l"), lx=-45, ly=-10)
arrow("login", "kasir", "Pegawai (FR-03)", ly=-8)
arrow("kasir", "struk", "Simpan Transaksi", dy=(-14, -14), ly=-8)
arrow("struk", "kasir", "Transaksi Baru", ("l", "r"), dy=(14, 14), ly=20)
arrow("struk", "cetak", "Cetak Struk", ly=-8)
arrow("riwayat", "struk", "Detail", ("t", "b"), lx=28)
arrow("produk", "pform", "", ("r", "l"), dy=(0, -10))
c.text(925, 186, "Tambah / Ubah /", 12, anchor="middle"); c.text(925, 202, "+ Stok / Hapus", 12, anchor="middle")
c.o.append(f'<polyline points="1230,59 1270,59 1270,279 1236,279" fill="none" stroke="{INK}" stroke-width="1.6" marker-end="url(#ar)"/>')
c.text(1278, 160, "Tambah /", 12); c.text(1278, 176, "Reset /", 12); c.text(1278, 192, "Hapus", 12)
arrow("kasir", "tolak", "Pegawai membuka URL halaman Pemilik", ("b", "t"), dash="6,4", lx=125, ly=0)
c.rect(20, 650, 600, 90, fill=BG, stroke=MID, rx=8)
c.text(36, 676, "Menu navigasi (SRS 3.1) tersedia di setiap halaman setelah login:", 13, bold=True)
c.text(36, 698, "Pemilik: M1 Dashboard, M2 Kasir, M3 Riwayat, M4 Produk & Stok, M5 Laporan, M6 Akun", 12)
c.text(36, 718, "Pegawai: M2 Kasir, M3 Riwayat. Tombol Logout → kembali ke WF-01 (FR-04).", 12)
c.save("NAV01", "NAV-01 Alur Navigasi Antarhalaman (dari SRS 3.1, UC-01, dan SD-01–SD-22)")
print("ok")
