<?php

namespace App\Exports;

use App\Models\PeriodePenerimaan;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DashboardAdminPusatExport implements Export, WithMultipleSheets
{
    protected $periode;
    protected $jenjang;

    public function __construct($periode = null, $jenjang = 'semua')
    {
        $this->periode = $periode;
        $this->jenjang = $jenjang;
    }

    public function sheets(): array
    {
        $periodeNama = $this->periode
            ? PeriodePenerimaan::query()->whereKey($this->periode)->value('nama_periode')
            : null;
        $metadataRows = [
            ['Periode', $periodeNama ?: 'Semua Periode'],
            ['Filter Jenjang', strtoupper($this->jenjang)],
            ['Tanggal Ekspor', now()->locale('id')->translatedFormat('d M Y H:i') . ' WIB'],
        ];

        return [
            new RingkasanStatistikSheet(
                $this->periode,
                $this->jenjang,
                $metadataRows
            ),

            new DataPengajuanSheet(
                $this->periode,
                $this->jenjang,
                $metadataRows
            ),

            new KomposisiJenjangSheet(
                $this->periode,
                $this->jenjang,
                $metadataRows
            ),

            new StatusVerifikasiSheet(
                $this->periode,
                $this->jenjang,
                $metadataRows
            ),
        ];
    }
}
