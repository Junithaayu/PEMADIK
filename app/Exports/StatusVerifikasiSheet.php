<?php

namespace App\Exports;

use App\Models\Pengajuan;

class StatusVerifikasiSheet extends FormattedReportSheet
{
    public function __construct($periode = null, $jenjang = 'semua', array $metadataRows = [])
    {
        $pengajuan = Pengajuan::query()
            ->when($periode, function ($query) use ($periode) {
                $query->where('id_periode', $periode);
            })
            ->when($jenjang !== 'semua', function ($query) use ($jenjang) {
                $query->whereHas('peserta', function ($pesertaQuery) use ($jenjang) {
                    $pesertaQuery->where('jenjang_pendidikan', $jenjang);
                });
            });

        $dataRows = collect([
            'Diajukan',
            'Terverifikasi',
            'Wawancara',
            'Diterima',
            'Ditolak',
        ])
            ->map(fn ($status) => [
                $status,
                (clone $pengajuan)
                    ->where('status_pengajuan', $status)
                    ->count(),
            ])
            ->all();

        parent::__construct(
            'STATUS PEMERIKSAAN BERKAS ADMIN PUSAT',
            'Status Verifikasi',
            $metadataRows,
            ['Status Pengajuan', 'Jumlah'],
            $dataRows,
            ['A' => 32, 'B' => 20],
            ['B'],
            ['B'],
            32,
            true
        );
    }
}
