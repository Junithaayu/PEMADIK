<?php

namespace App\Exports;

use App\Models\Pengajuan;

class RingkasanStatistikSheet extends FormattedReportSheet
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

        $totalPengajuan = (clone $pengajuan)->count();
        $antreanVerifikasi = (clone $pengajuan)
            ->where('status_pengajuan', 'Diajukan')
            ->count();
        $berkasTerverifikasi = (clone $pengajuan)
            ->whereIn('status_pengajuan', [
                'Terverifikasi',
                'Wawancara',
                'Diterima',
            ])
            ->count();
        $pengajuanDitolak = (clone $pengajuan)
            ->where('status_pengajuan', 'Ditolak')
            ->count();

        parent::__construct(
            'RINGKASAN PEMERIKSAAN BERKAS ADMIN PUSAT',
            'Ringkasan Statistik',
            $metadataRows,
            ['Indikator', 'Jumlah'],
            [
                ['Total Pengajuan', $totalPengajuan],
                ['Antrean Verifikasi', $antreanVerifikasi],
                ['Berkas Terverifikasi / Diteruskan', $berkasTerverifikasi],
                ['Pengajuan Ditolak', $pengajuanDitolak],
            ],
            ['A' => 46, 'B' => 20],
            ['B'],
            ['B'],
            32,
            true
        );
    }
}
