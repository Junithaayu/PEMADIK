<?php

namespace App\Exports;

use App\Models\Pengajuan;

class DataPengajuanSheet extends FormattedReportSheet
{
    private const HEADINGS = [
        'ID Pengajuan',
        'Nama Peserta',
        'Email',
        'Nomor Telepon',
        'Jenjang Pendidikan',
        'Asal Instansi',
        'Jurusan',
        'Nomor Induk',
        'Periode',
        'Tujuan Magang',
        'Sub Unit Penempatan',
        'Tanggal Pengajuan',
        'Tanggal Mulai',
        'Tanggal Selesai',
        'Status Pengajuan',
    ];

    public function __construct($periode = null, $jenjang = 'semua', array $metadataRows = [])
    {
        $dataRows = Pengajuan::query()
            ->with(['peserta', 'periode'])
            ->when($periode, function ($query) use ($periode) {
                $query->where('id_periode', $periode);
            })
            ->when($jenjang !== 'semua', function ($query) use ($jenjang) {
                $query->whereHas('peserta', function ($pesertaQuery) use ($jenjang) {
                    $pesertaQuery->where('jenjang_pendidikan', $jenjang);
                });
            })
            ->orderByDesc('tanggal_pengajuan')
            ->get()
            ->map(function ($pengajuan) {
                $tanggalPengajuan = $pengajuan->tanggal_pengajuan
                    ? $pengajuan->tanggal_pengajuan->locale('id')->translatedFormat('d M Y H:i') . ' WIB'
                    : null;

                return [
                    $pengajuan->id_pengajuan,
                    $pengajuan->peserta?->nama ?? '-',
                    $pengajuan->peserta?->email ?? '-',
                    $pengajuan->peserta?->no_telepon ?? '-',
                    $pengajuan->peserta?->jenjang_pendidikan ?? '-',
                    $pengajuan->peserta?->nama_instansi ?? '-',
                    $pengajuan->peserta?->jurusan ?? '-',
                    $pengajuan->peserta?->nomor_induk ?? '-',
                    $pengajuan->periode?->nama_periode ?? '-',
                    $pengajuan->tujuan_magang,
                    $pengajuan->sub_unit_penempatan ?? '-',
                    $tanggalPengajuan,
                    $pengajuan->tanggal_mulai?->locale('id')->translatedFormat('d M Y'),
                    $pengajuan->tanggal_selesai?->locale('id')->translatedFormat('d M Y'),
                    $pengajuan->status_pengajuan,
                ];
            })
            ->all();

        parent::__construct(
            'DAFTAR PENGAJUAN ADMIN PUSAT',
            'Data Pengajuan',
            $metadataRows,
            self::HEADINGS,
            $dataRows,
            [
                'A' => 14,
                'B' => 28,
                'C' => 34,
                'D' => 22,
                'E' => 22,
                'F' => 30,
                'G' => 26,
                'H' => 20,
                'I' => 22,
                'J' => 24,
                'K' => 28,
                'L' => 25,
                'M' => 18,
                'N' => 18,
                'O' => 22,
            ],
            ['A', 'E', 'I', 'J', 'L', 'M', 'N', 'O'],
            ['A'],
            40,
            true
        );
    }
}
