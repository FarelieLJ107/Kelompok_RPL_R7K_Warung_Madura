<?php
/**
 * DashboardController (CD-02) untuk menu M1 Dashboard (SD-03).
 */
class DashboardController extends Controller
{
    /** Jumlah produk terlaris yang ditampilkan (FR-10: maksimal 5). */
    private const BATAS_TERLARIS = 5;

    /** SD-03 pesan "getDataDashboard()". */
    public function getDataDashboard(): array
    {
        $this->cekHakAkses('Pemilik');                       // NFR-19

        $bulanIni = ['awal' => date('Y-m-01'), 'akhir' => date('Y-m-t')];
        return [
            'ringkasan'   => (new Transaksi($this->db))->getRingkasanHariIni(),                         // FR-09
            'terlaris'    => (new DetailTransaksi($this->db))->getProdukTerlaris($bulanIni, self::BATAS_TERLARIS), // FR-10
            'stokMenipis' => ProdukController::tandaiStatus((new Produk($this->db))->getStokMenipis()),   // FR-11
        ];
    }
}
