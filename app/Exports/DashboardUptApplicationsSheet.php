<?php

namespace App\Exports;

class DashboardUptApplicationsSheet extends FormattedReportSheet
{
    private const HEADINGS = [
        'No.',
        'Nama Peserta',
        'Email',
        'Jenjang',
        'Instansi',
        'Sub-Unit Penempatan',
        'Status Pengajuan',
        'Keputusan Akhir',
        'Tanggal Pengajuan',
    ];

    public function __construct(array $data, array $applicationRows)
    {
        $periode = $data['periodeTerpilih']?->nama_periode
            ?? 'Tidak ada periode terpilih';

        parent::__construct(
            'DAFTAR PENGAJUAN UPT TIKP',
            'Daftar Pengajuan',
            [
                ['Periode', $periode],
                ['Filter Jenjang', $data['jenjang']],
                ['Tanggal Ekspor', $data['tanggalEkspor']],
            ],
            self::HEADINGS,
            $applicationRows,
            [
                'A' => 8,
                'B' => 28,
                'C' => 34,
                'D' => 18,
                'E' => 30,
                'F' => 30,
                'G' => 22,
                'H' => 21,
                'I' => 20,
            ],
            ['A', 'D', 'G', 'H', 'I'],
            ['A']
        );
    }
}
