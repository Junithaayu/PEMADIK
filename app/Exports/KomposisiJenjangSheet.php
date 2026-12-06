<?php

namespace App\Exports;

use App\Models\Pengajuan;

class KomposisiJenjangSheet extends FormattedReportSheet
{
    public function __construct($periode = null, $jenjang = 'semua', array $metadataRows = [])
    {
        $dataPengajuan = Pengajuan::query()
            ->with('peserta')
            ->when($periode, function ($query) use ($periode) {
                $query->where('id_periode', $periode);
            })
            ->when($jenjang !== 'semua', function ($query) use ($jenjang) {
                $query->whereHas('peserta', function ($pesertaQuery) use ($jenjang) {
                    $pesertaQuery->where('jenjang_pendidikan', $jenjang);
                });
            })
            ->get()
            ->filter(fn ($item) => $item->peserta !== null);

        $dataRows = [
            [
                'Perguruan Tinggi (D3/D4/S1)',
                $dataPengajuan->filter(
                    fn ($item) => $item->peserta->jenjang_pendidikan === 'MAHASISWA'
                )->count(),
            ],
            [
                'SMK',
                $dataPengajuan->filter(
                    fn ($item) => $item->peserta->jenjang_pendidikan === 'SMK'
                )->count(),
            ],
            [
                'Tidak diketahui',
                Pengajuan::query()
                    ->when($periode, function ($query) use ($periode) {
                        $query->where('id_periode', $periode);
                    })
                    ->whereDoesntHave('peserta')
                    ->count(),
            ],
        ];

        parent::__construct(
            'KOMPOSISI JENJANG PENDIDIKAN ADMIN PUSAT',
            'Komposisi Jenjang',
            $metadataRows,
            ['Jenjang Pendidikan', 'Jumlah Pengajuan'],
            $dataRows,
            ['A' => 42, 'B' => 22],
            ['B'],
            ['B'],
            32,
            true
        );
    }
}
