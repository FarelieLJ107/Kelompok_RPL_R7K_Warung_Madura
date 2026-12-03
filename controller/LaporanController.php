<?php
/**
 * LaporanController (CD-02) untuk menu M5 Laporan (SD-17, SD-18).
 */
class LaporanController extends Controller
{
    private string $kesalahan = '';

    public function getKesalahan(): string
    {
        return $this->kesalahan;
    }

    /**
     * SD-17/SD-18 pesan "getLaporan(tglAwal, tglAkhir)" (FR-34 s.d. FR-39).
     * Mengembalikan null jika periode tidak valid (FR-35).
     */
    public function getLaporan(string $tglAwal, string $tglAkhir): ?array
    {
        $this->cekHakAkses('Pemilik');                       // NFR-19
        if (!$this->validasiPeriode($tglAwal, $tglAkhir)) {
            $this->kesalahan = 'Tanggal awal tidak boleh melebihi tanggal akhir.';
            return null;
        }
        $periode = ['awal' => $tglAwal, 'akhir' => $tglAkhir];
        $ringkasan = (new Transaksi($this->db))->getRingkasan($periode);           // FR-36
        if ($ringkasan['jumlah_transaksi'] === 0) {
            $ringkasan = $this->siapkanNilaiNol();
        }
        return [
            'periode'     => $periode,
            'ringkasan'   => $ringkasan,
            'perProduk'   => (new DetailTransaksi($this->db))->getPenjualanPerProduk($periode), // FR-37, FR-38
            'stokMenipis' => ProdukController::tandaiStatus((new Produk($this->db))->getStokMenipis()), // FR-39
        ];
    }

    /** Nilai 0 bila tidak ada transaksi pada periode (UC-17 alternatif). */
    private function siapkanNilaiNol(): array
    {
        return ['total_pendapatan' => 0, 'jumlah_transaksi' => 0, 'unit_terjual' => 0];
    }
}
