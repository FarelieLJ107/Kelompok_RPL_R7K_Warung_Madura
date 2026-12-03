/**
 * kasir.js — fungsi KasirUI pada SD-04 s.d. SD-06 (Tugas 4).
 * Menghitung subtotal, total, dan kembalian tanpa memuat ulang halaman (FR-15, FR-17, NFR-02).
 * Perhitungan ini hanya untuk tampilan: server menghitung ulang dan memeriksa stok
 * sebelum transaksi disimpan (NFR-05, NFR-13).
 */
(function () {
  'use strict';

  const KUNCI_SIMPAN = 'kasirWarung.daftarBelanja';
  const daftarBelanja = [];          // { id_produk, kode_produk, nama_produk, satuan, harga_jual, stok, jumlah }
  let hasilPencarian = [];
  let pewaktuCari = null;

  const el = (id) => document.getElementById(id);
  const inputCari = el('kCari');
  const kotakHasil = el('kHasil');
  const pesan = el('kPesan');
  const tabelDaftar = el('kDaftar');
  const inputBayar = el('kBayar');
  const form = el('fTransaksi');

  const rupiah = (n) => 'Rp' + Number(n).toLocaleString('id-ID');
  const escapeHtml = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const bilanganBulat = (v) => (/^\d+$/.test(String(v).trim()) ? parseInt(v, 10) : null);

  function tampilkanPesan(teks) {
    pesan.textContent = teks ? '⚠ ' + teks : '';
    pesan.classList.toggle('hidden', !teks);
  }

  // ---------- SD-05: cari produk ----------
  async function cariProduk(kataKunci) {
    if (kataKunci.trim() === '') {
      hasilPencarian = [];
      kotakHasil.innerHTML = '<div class="empty">Hasil pencarian tampil di sini.</div>';
      return;
    }
    try {
      const respons = await fetch('kasir.php?aksi=cari&q=' + encodeURIComponent(kataKunci), { credentials: 'same-origin' });
      if (!respons.ok || !(respons.headers.get('Content-Type') || '').includes('application/json')) {
        throw new Error('sesi');
      }
      hasilPencarian = await respons.json();
      tampilkanHasil();
    } catch (e) {
      kotakHasil.innerHTML = '<div class="empty">Pencarian gagal. Sesi mungkin sudah berakhir; muat ulang halaman.</div>';
    }
  }

  function tampilkanHasil() {
    if (hasilPencarian.length === 0) {
      kotakHasil.innerHTML = '<div class="empty">Produk tidak ditemukan.</div>';
      return;
    }
    kotakHasil.innerHTML = hasilPencarian.map((p, i) => {
      const habis = p.stok === 0;
      return `<div class="item">
        <div><b>${escapeHtml(p.nama_produk)}</b><small>${escapeHtml(p.kode_produk)} · ${rupiah(p.harga_jual)} / ${escapeHtml(p.satuan)} · stok ${p.stok}</small></div>
        <input type="number" min="1" step="1" value="1" class="qty" data-qty="${i}" aria-label="Jumlah ${escapeHtml(p.nama_produk)}" ${habis ? 'disabled' : ''}>
        <button type="button" class="btn sm" data-tambah="${i}" ${habis ? 'disabled' : ''}>${habis ? 'Habis' : 'Tambah'}</button>
      </div>`;
    }).join('');
  }

  // ---------- SD-04 langkah tambah ke daftar belanja (FR-13, FR-16) ----------
  function tambahKeDaftarBelanja(indeks) {
    const p = hasilPencarian[indeks];
    const inputJumlah = kotakHasil.querySelector(`[data-qty="${indeks}"]`);
    const jumlah = bilanganBulat(inputJumlah.value);
    inputJumlah.classList.remove('invalid');
    if (jumlah === null || jumlah < 1) {
      inputJumlah.classList.add('invalid');
      return tampilkanPesan('Jumlah minimal 1 (bilangan bulat).');
    }
    const ada = daftarBelanja.find((x) => x.id_produk === p.id_produk);
    const jumlahBaru = (ada ? ada.jumlah : 0) + jumlah;
    if (jumlahBaru > p.stok) {
      inputJumlah.classList.add('invalid');
      return tampilkanPesan(`Jumlah melebihi stok. Sisa stok ${p.nama_produk}: ${p.stok} ${p.satuan}.`);
    }
    tampilkanPesan('');
    if (ada) {
      ada.jumlah = jumlahBaru;
      ada.stok = p.stok;
    } else {
      daftarBelanja.push({ ...p, jumlah });
    }
    inputJumlah.value = 1;
    perbaruiDaftarBelanja();
  }

  // ---------- SD-06: ubah daftar belanja dan hitung ulang (FR-14, FR-15, FR-17) ----------
  function hitungTotal() {
    return daftarBelanja.reduce((total, item) => total + item.harga_jual * item.jumlah, 0);
  }

  function perbaruiDaftarBelanja() {
    if (daftarBelanja.length === 0) {
      tabelDaftar.innerHTML = '<tr><td colspan="5" class="empty">Daftar belanja masih kosong. Cari dan tambahkan produk.</td></tr>';
    } else {
      tabelDaftar.innerHTML = daftarBelanja.map((item, i) => `<tr>
        <td>${escapeHtml(item.nama_produk)}</td>
        <td class="num">${rupiah(item.harga_jual)}</td>
        <td class="num"><input type="number" min="1" max="${item.stok}" step="1" class="qty" data-ubah="${i}" value="${item.jumlah}" aria-label="Jumlah ${escapeHtml(item.nama_produk)}"></td>
        <td class="num">${rupiah(item.harga_jual * item.jumlah)}</td>
        <td><button type="button" class="btn ghost-danger sm" data-hapus="${i}">Hapus</button></td>
      </tr>`).join('');
    }
    el('kJumlahItem').textContent = daftarBelanja.length + ' item';
    perbaruiPembayaran();
    simpanSementara();
  }

  function perbaruiPembayaran() {
    const total = hitungTotal();
    const bayar = bilanganBulat(inputBayar.value);
    el('kTotal').textContent = rupiah(total);
    const kurang = bayar !== null && bayar < total;
    const valid = daftarBelanja.length > 0 && bayar !== null && bayar >= total;
    inputBayar.classList.toggle('invalid', daftarBelanja.length > 0 && kurang);
    el('kBayarErr').classList.toggle('hidden', !(daftarBelanja.length > 0 && kurang));
    el('kKembalian').textContent = valid ? rupiah(bayar - total) : '—';
    el('kSimpan').disabled = !valid;   // FR-18: tidak dapat disimpan jika kosong atau uang kurang
  }

  // Daftar belanja disimpan sementara di browser agar tidak hilang bila server menolak penyimpanan.
  function simpanSementara() {
    try { sessionStorage.setItem(KUNCI_SIMPAN, JSON.stringify(daftarBelanja)); } catch (e) { /* abaikan */ }
  }

  function pulihkanSementara() {
    try {
      const data = JSON.parse(sessionStorage.getItem(KUNCI_SIMPAN) || '[]');
      if (Array.isArray(data)) data.forEach((item) => daftarBelanja.push(item));
    } catch (e) { /* abaikan */ }
  }

  // ---------- Event ----------
  inputCari.addEventListener('input', () => {
    tampilkanPesan('');
    clearTimeout(pewaktuCari);
    pewaktuCari = setTimeout(() => cariProduk(inputCari.value), 250);
  });
  kotakHasil.addEventListener('click', (e) => {
    const tombol = e.target.closest('[data-tambah]');
    if (tombol) tambahKeDaftarBelanja(Number(tombol.dataset.tambah));
  });
  kotakHasil.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && e.target.matches('[data-qty]')) {
      e.preventDefault();
      tambahKeDaftarBelanja(Number(e.target.dataset.qty));
    }
  });
  tabelDaftar.addEventListener('click', (e) => {
    const tombol = e.target.closest('[data-hapus]');
    if (tombol) {
      daftarBelanja.splice(Number(tombol.dataset.hapus), 1);
      tampilkanPesan('');
      perbaruiDaftarBelanja();
    }
  });
  tabelDaftar.addEventListener('change', (e) => {
    if (!e.target.matches('[data-ubah]')) return;
    const item = daftarBelanja[Number(e.target.dataset.ubah)];
    const jumlah = bilanganBulat(e.target.value);
    if (jumlah === null || jumlah < 1 || jumlah > item.stok) {
      tampilkanPesan(`Jumlah ${item.nama_produk} harus 1–${item.stok}.`);
    } else {
      item.jumlah = jumlah;
      tampilkanPesan('');
    }
    perbaruiDaftarBelanja();
  });
  inputBayar.addEventListener('input', perbaruiPembayaran);

  // Sebelum dikirim, daftar belanja diubah menjadi input tersembunyi item_id[] dan item_jumlah[].
  form.addEventListener('submit', (e) => {
    perbaruiPembayaran();
    if (el('kSimpan').disabled) {
      e.preventDefault();
      return;
    }
    el('kInputItem').innerHTML = daftarBelanja.map((item) =>
      `<input type="hidden" name="item_id[]" value="${item.id_produk}"><input type="hidden" name="item_jumlah[]" value="${item.jumlah}">`
    ).join('');
    el('kSimpan').disabled = true;     // mencegah transaksi tersimpan dua kali karena klik ganda
  });

  // Daftar belanja hanya dipulihkan jika halaman dibuka kembali setelah penyimpanan ditolak server.
  if (document.querySelector('[data-gagal]')) {
    pulihkanSementara();
  } else {
    try { sessionStorage.removeItem(KUNCI_SIMPAN); } catch (e) { /* abaikan */ }
  }
  perbaruiDaftarBelanja();
})();
