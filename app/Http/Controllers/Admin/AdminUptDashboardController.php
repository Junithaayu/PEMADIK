<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Exports\DashboardUptExport;
use App\Models\Pengajuan;
use App\Models\PeriodePenerimaan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminUptDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $admin = auth('petugas')->user();
        $data = $this->bangunDataDashboard($request);

        return view('admin.upt.dashboard', array_merge(
            ['admin' => $admin],
            $data
        ));
    }

    public function export(Request $request): BinaryFileResponse
    {
        $data = $this->bangunDataDashboard($request);

        $periodeNama = $data['periodeTerpilih']?->nama_periode ?? 'Semua-Periode';
        $jenjang = $data['jenjang'];
        $waktuEkspor = now();
        $data['tanggalEkspor'] = $waktuEkspor->locale('id')->translatedFormat('d M Y H:i') . ' WIB';
        $slugPeriode = str($periodeNama . '-' . $jenjang . '-' . $waktuEkspor->format('Ymd-His'))->slug();
        $fileName = "rekap-upt-tikp-{$slugPeriode}.xlsx";

        $daftarPengajuan = $data['buatQueryPengajuan']()
            ->with(['peserta', 'periode', 'hasilSeleksi'])
            ->orderByDesc('id_pengajuan')
            ->get();

        $applicationRows = $daftarPengajuan
            ->values()
            ->map(function (Pengajuan $pengajuan, int $index) {
                $peserta = $pengajuan->peserta;
                $tanggalPengajuan = $pengajuan->tanggal_pengajuan
                    ? Carbon::parse($pengajuan->tanggal_pengajuan)->locale('id')->translatedFormat('d M Y')
                    : '-';

                return [
                    $index + 1,
                    $peserta?->nama ?? '-',
                    $peserta?->email ?? '-',
                    $peserta?->jenjang_pendidikan ?? '-',
                    $peserta?->nama_instansi ?? '-',
                    $pengajuan->sub_unit_penempatan ?: 'Belum Ditentukan',
                    $pengajuan->status_pengajuan ?? '-',
                    $pengajuan->hasilSeleksi?->status ?? '-',
                    $tanggalPengajuan,
                ];
            })
            ->all();

        return Excel::download(
            new DashboardUptExport($data, $applicationRows),
            $fileName
        );
    }

    private function bangunDataDashboard(Request $request): array
    {
        $daftarPeriode = PeriodePenerimaan::query()
            ->get()
            ->sortBy(function ($periode) {
                return match ($periode->status_tampilan) {
                    'Berjalan'    => 1,
                    'Akan Datang' => 2,
                    'Selesai'     => 3,
                    default       => 4,
                };
            })
            ->values();

        $periodeAktif = PeriodePenerimaan::query()
            ->whereDate('tanggal_mulai', '<=', today())
            ->whereDate('tanggal_selesai', '>=', today())
            ->orderByDesc('tanggal_mulai')
            ->first();

        $periodeId = $request->query('periode');

        if (
            !$periodeId ||
            !$daftarPeriode->contains('id_periode', (int) $periodeId)
        ) {
            $periodeId = $periodeAktif?->id_periode;
        } else {
            $periodeId = (int) $periodeId;
        }

        $periodeTerpilih = $daftarPeriode->firstWhere(
            'id_periode',
            $periodeId
        );

        $jenjang = $request->query('jenjang', 'SEMUA');

        if (!in_array($jenjang, ['SEMUA', 'MAHASISWA', 'SMK'], true)) {
            $jenjang = 'SEMUA';
        }

        $buatQueryPengajuan = function () use ($periodeId, $jenjang) {
            $query = Pengajuan::query()
                ->where('tujuan_magang', 'UPT TIKP');

            if ($periodeId) {
                $query->where('id_periode', $periodeId);
            } else {
                $query->whereRaw('1 = 0');
            }

            if ($jenjang !== 'SEMUA') {
                $query->whereHas('peserta', function ($peserta) use ($jenjang) {
                    $peserta->where('jenjang_pendidikan', $jenjang);
                });
            }

            return $query;
        };

        $totalPengajuan = $buatQueryPengajuan()->count();

        $pengajuanMenunggu = $buatQueryPengajuan()
            ->where('status_pengajuan', 'Diajukan')
            ->count();

        $berkasDiteruskan = $buatQueryPengajuan()
            ->whereIn('status_pengajuan', [
                'Terverifikasi',
                'Wawancara',
                'Diterima',
                'Ditolak',
            ])
            ->count();

        $antreanWawancara = $buatQueryPengajuan()
            ->where('status_pengajuan', 'Terverifikasi')
            ->count();

        $jadwalWawancara = $buatQueryPengajuan()
            ->where('status_pengajuan', 'Wawancara')
            ->count();

        $pesertaDiterima = $buatQueryPengajuan()
            ->where('status_pengajuan', 'Diterima')
            ->count();

        $pesertaDitolak = $buatQueryPengajuan()
            ->where('status_pengajuan', 'Ditolak')
            ->count();

        $distribusiBidang = $buatQueryPengajuan()
            ->selectRaw("
                COALESCE(sub_unit_penempatan, 'Belum Ditentukan')
                as nama_sub_unit,
                COUNT(*) as total_pendaftar
            ")
            ->groupBy('sub_unit_penempatan')
            ->orderByDesc('total_pendaftar')
            ->get();

        $komposisiJenjang = [
            'MAHASISWA' => $buatQueryPengajuan()
                ->whereHas('peserta', function ($peserta) {
                    $peserta->where('jenjang_pendidikan', 'MAHASISWA');
                })
                ->count(),

            'SMK' => $buatQueryPengajuan()
                ->whereHas('peserta', function ($peserta) {
                    $peserta->where('jenjang_pendidikan', 'SMK');
                })
                ->count(),
        ];

        $jadwalTerdekat = $buatQueryPengajuan()
            ->where('status_pengajuan', 'Terverifikasi')
            ->with([
                'peserta',
                'jadwalWawancara' => function ($q) {
                    $q->orderBy('tanggal')->orderBy('waktu');
                },
            ])
            ->orderByDesc('id_pengajuan')
            ->limit(5)
            ->get();

        $totalDiputuskan = $pesertaDiterima + $pesertaDitolak;

        $persentaseDiterima = $totalDiputuskan > 0
            ? round(($pesertaDiterima / $totalDiputuskan) * 100)
            : 0;

        $jam = now()->hour;

        $sapaan = match (true) {
            $jam >= 4 && $jam < 11  => 'Pagi',
            $jam >= 11 && $jam < 15 => 'Siang',
            $jam >= 15 && $jam < 18 => 'Sore',
            default                 => 'Malam',
        };

        return compact(
            'daftarPeriode',
            'periodeAktif',
            'periodeTerpilih',
            'periodeId',
            'jenjang',
            'buatQueryPengajuan',
            'totalPengajuan',
            'pengajuanMenunggu',
            'berkasDiteruskan',
            'antreanWawancara',
            'jadwalWawancara',
            'pesertaDiterima',
            'pesertaDitolak',
            'distribusiBidang',
            'komposisiJenjang',
            'jadwalTerdekat',
            'totalDiputuskan',
            'persentaseDiterima',
            'sapaan'
        );
    }
}