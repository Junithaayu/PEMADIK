<?php

namespace App\Http\Controllers\Admin;

use App\Exports\FormattedReportSheet;
use App\Http\Controllers\Controller;
use App\Models\Pengajuan;
use App\Models\PeriodePenerimaan;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminUptRiwayatController extends Controller
{
    /**
     * Mengambil data arsip dokumen UPT TIKP.
     */
    private function ambilDataArsip(Request $request)
    {
        $query = Pengajuan::with([
            'peserta',
            'periode',
            'hasilSeleksi',
            'suratPenerimaan',
        ])
            ->leftJoin(
                'hasil_seleksi as riwayat_hasil',
                'riwayat_hasil.id_pengajuan',
                '=',
                'pengajuan.id_pengajuan'
            )
            ->leftJoin(
                'surat_penerimaan as riwayat_surat',
                'riwayat_surat.id_pengajuan',
                '=',
                'pengajuan.id_pengajuan'
            )
            ->select('pengajuan.*')
            ->where('tujuan_magang', 'UPT TIKP')
            ->whereHas('hasilSeleksi', function ($q) {
                $q->whereIn('keputusan_pimpinan', [
                    'Disetujui / ACC',
                    'Ditolak',
                ]);
            })
            ->orderByRaw(
                'CASE
                    WHEN riwayat_hasil.keputusan_pimpinan = ?
                        THEN riwayat_surat.tanggal_terbit
                    ELSE riwayat_hasil.tanggal_penetapan
                END DESC',
                ['Disetujui / ACC']
            )
            ->orderByDesc('pengajuan.id_pengajuan');

        // Filter periode
        if ($request->filled('periode')) {
            $query->where('id_periode', $request->periode);
        }

        $pengajuan = $query->get();

        // Membentuk data arsip berdasarkan dokumen/keputusan.
        $arsip = $pengajuan->map(function ($item) {
            $hasil = $item->hasilSeleksi;
            $surat = $item->suratPenerimaan;

            if (! $hasil) {
                return null;
            }

            // Pengajuan diterima hanya masuk arsip jika
            // surat penerimaan sudah diterbitkan.
            if ($hasil->keputusan_pimpinan === 'Disetujui / ACC') {
                if (! $surat) {
                    return null;
                }

                return [
                    'id_pengajuan' => $item->id_pengajuan,
                    'nama' => $item->peserta->nama ?? '-',
                    'foto_profil_url' => $item->peserta?->foto_profil_url,
                    'instansi' => $item->peserta->nama_instansi ?? '-',
                    'jenjang' => $item->peserta->jenjang_pendidikan ?? '-',
                    'jurusan' => $item->peserta->jurusan ?? '-',
                    'periode' => $item->periode->nama_periode ?? '-',
                    'jenis_dokumen' => 'Surat Penerimaan Magang',
                    'nomor_dokumen' => $surat->nomor_surat ?? '-',
                    'tanggal_terbit' => $surat->tanggal_terbit,
                    'status' => 'Diterima',
                    'file_path' => $surat->file_path,
                    'id_surat' => $surat->id_surat,
                ];
            }

            // Data penolakan berasal dari hasil seleksi.
            if ($hasil->keputusan_pimpinan === 'Ditolak') {
                return [
                    'id_pengajuan' => $item->id_pengajuan,
                    'nama' => $item->peserta->nama ?? '-',
                    'foto_profil_url' => $item->peserta?->foto_profil_url,
                    'instansi' => $item->peserta->nama_instansi ?? '-',
                    'jenjang' => $item->peserta->jenjang_pendidikan ?? '-',
                    'jurusan' => $item->peserta->jurusan ?? '-',
                    'periode' => $item->periode->nama_periode ?? '-',
                    'jenis_dokumen' => 'Keputusan Penolakan',
                    'nomor_dokumen' => '-',
                    'tanggal_terbit' => $hasil->tanggal_penetapan,
                    'status' => 'Ditolak',
                    'file_path' => null,
                ];
            }

            return null;
        })->filter()->values();

        // Pencarian nama, instansi, dan ID pengajuan.
        if ($request->filled('cari')) {
            $cari = strtolower($request->cari);

            $arsip = $arsip->filter(function ($item) use ($cari) {
                return str_contains(strtolower($item['nama']), $cari)
                    || str_contains(strtolower($item['instansi']), $cari)
                    || str_contains(
                        strtolower((string) $item['id_pengajuan']),
                        $cari
                    );
            })->values();
        }

        // Filter jenis dokumen.
        if ($request->filled('jenis_dokumen')) {
            $arsip = $arsip->filter(function ($item) use ($request) {
                return $item['jenis_dokumen'] === $request->jenis_dokumen;
            })->values();
        }

        // Filter jenjang pendidikan.
        if ($request->filled('jenjang')) {
            $arsip = $arsip->filter(function ($item) use ($request) {
                return $item['jenjang'] === $request->jenjang;
            })->values();
        }

        return $arsip->values();
    }

    /**
     * Menampilkan halaman riwayat.
     */
    public function index(Request $request)
    {
        // Statistik mengikuti periode yang dipilih,
        // tetapi tidak terpengaruh pencarian dan filter tabel.
        $requestStatistik = new Request;

        if ($request->filled('periode')) {
            $requestStatistik->merge([
                'periode' => $request->periode,
            ]);
        }

        $dataStatistik = $this->ambilDataArsip($requestStatistik);

        $totalDokumenDiproses = $dataStatistik->count();

        $totalSuratDiterbitkan = $dataStatistik
            ->where('status', 'Diterima')
            ->count();

        $totalPengajuanDitolak = $dataStatistik
            ->where('status', 'Ditolak')
            ->count();

        // Data tabel mengikuti semua filter.
        $dataArsip = $this->ambilDataArsip($request);

        // Pagination 7 data per halaman sesuai Figma.
        $perPage = 7;
        $currentPage = LengthAwarePaginator::resolveCurrentPage();

        $daftarArsip = new LengthAwarePaginator(
            $dataArsip->forPage($currentPage, $perPage)->values(),
            $dataArsip->count(),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        $daftarPeriode = PeriodePenerimaan::orderByDesc('tanggal_mulai')
            ->get();

        return view('admin.upt.riwayat', compact(
            'daftarArsip',
            'daftarPeriode',
            'totalDokumenDiproses',
            'totalSuratDiterbitkan',
            'totalPengajuanDitolak'
        ));
    }

    /**
     * Menampilkan profil peserta dari arsip UPT TIKP.
     */
    public function profil(int $id)
    {
        $pengajuan = $this->queryPengajuanProfilDiizinkan($id)
            ->with([
                'peserta',
                'periode',
                'dokumen',
                'hasilSeleksi',
                'suratPenerimaan',
                'laporanAkhir',
                'sertifikatMagang',
            ])
            ->firstOrFail();

        $admin = auth('petugas')->user();
        $kembaliKeSeleksi = request()->query('from') === 'wawancara';

        return view('admin.upt.profil-peserta', compact(
            'admin',
            'pengajuan',
            'kembaliKeSeleksi'
        ));
    }

    /**
     * Menampilkan dokumen milik pengajuan pada arsip UPT TIKP.
     */
    public function lihatDokumen(int $id, string $jenis, int $dokumen)
    {
        $pengajuan = $this->queryPengajuanProfilDiizinkan($id)->firstOrFail();

        [$berkas, $diskNames] = match ($jenis) {
            'dokumen' => [
                $pengajuan->dokumen()->where('id_dokumen', $dokumen)->firstOrFail(),
                ['private'],
            ],
            'laporan-akhir' => [
                $pengajuan->laporanAkhir()->where('id_laporan', $dokumen)->firstOrFail(),
                ['private'],
            ],
            'sertifikat' => [
                $pengajuan->sertifikatMagang()->where('id_sertifikat', $dokumen)->firstOrFail(),
                ['public', 'private'],
            ],
        };

        abort_unless($berkas->file_path, 404);

        $diskName = collect($diskNames)->first(
            fn (string $name) => Storage::disk($name)->exists($berkas->file_path)
        );

        abort_unless($diskName, 404, 'File dokumen tidak ditemukan.');

        return Storage::disk($diskName)->response(
            $berkas->file_path,
            $berkas->getAttribute('nama_berkas') ?: basename($berkas->file_path)
        );
    }

    /**
     * Membatasi profil dan dokumen ke arsip atau kandidat seleksi UPT.
     */
    private function queryPengajuanProfilDiizinkan(int $id)
    {
        return Pengajuan::query()
            ->where('id_pengajuan', $id)
            ->where('tujuan_magang', 'UPT TIKP')
            ->where(function ($query) {
                $query->whereIn('status_pengajuan', [
                    'Terverifikasi',
                    'Wawancara',
                ])->orWhere(function ($arsip) {
                    $arsip->whereHas('hasilSeleksi', function ($hasil) {
                        $hasil->whereIn('keputusan_pimpinan', [
                            'Disetujui / ACC',
                            'Ditolak',
                        ]);
                    })->where(function ($hasil) {
                        $hasil->where(function ($diterima) {
                            $diterima
                                ->whereHas('hasilSeleksi', function ($seleksi) {
                                    $seleksi->where('keputusan_pimpinan', 'Disetujui / ACC');
                                })
                                ->whereHas('suratPenerimaan');
                        })->orWhereHas('hasilSeleksi', function ($seleksi) {
                            $seleksi->where('keputusan_pimpinan', 'Ditolak');
                        });
                    });
                });
            });
    }

    /**
     * Mengekspor arsip sesuai filter yang dipilih.
     */
    public function export(Request $request): BinaryFileResponse
    {
        $dataArsip = $this->ambilDataArsip($request);
        $periode = $request->filled('periode')
            ? PeriodePenerimaan::query()
                ->whereKey($request->query('periode'))
                ->value('nama_periode') ?? 'Periode tidak ditemukan'
            : 'Semua Periode';
        $jenisDokumen = $request->query('jenis_dokumen', 'Semua');
        $jenjang = $request->query('jenjang', 'Semua');
        $tanggalEkspor = now()
            ->locale('id')
            ->translatedFormat('d M Y H:i').' WIB';

        $rows = $dataArsip->values()
            ->map(function (array $item, int $index) {
                $tanggal = $item['tanggal_terbit'];

                return [
                    $index + 1,
                    $item['id_pengajuan'],
                    $item['nama'],
                    $item['instansi'],
                    $item['jenjang'],
                    $item['jurusan'],
                    $item['periode'],
                    $item['jenis_dokumen'],
                    $item['nomor_dokumen'],
                    $tanggal
                        ? Carbon::parse($tanggal)->locale('id')->translatedFormat('d M Y')
                        : '-',
                    $item['status'],
                ];
            })
            ->all();

        $namaFile = 'arsip-dokumen-magang-upt-tikp-'
            .now()->format('Ymd-His')
            .'.xlsx';

        return Excel::download(new FormattedReportSheet(
            'RIWAYAT DOKUMEN MAGANG UPT TIKP',
            'Riwayat Admin UPT',
            [
                ['Periode', $periode],
                ['Filter Dokumen / Jenjang', "{$jenisDokumen} / {$jenjang}"],
                ['Tanggal Ekspor', $tanggalEkspor],
            ],
            [
                'No',
                'ID Pengajuan',
                'Nama Kandidat',
                'Institusi',
                'Jenjang Pendidikan',
                'Jurusan',
                'Periode Magang',
                'Jenis Dokumen',
                'Nomor Dokumen',
                'Tanggal Terbit',
                'Status',
            ],
            $rows,
            [
                'A' => 8,
                'B' => 16,
                'C' => 28,
                'D' => 30,
                'E' => 20,
                'F' => 25,
                'G' => 32,
                'H' => 31,
                'I' => 24,
                'J' => 20,
                'K' => 20,
            ],
            ['A', 'B', 'E', 'J', 'K'],
            ['A', 'B']
        ), $namaFile);
    }
}
