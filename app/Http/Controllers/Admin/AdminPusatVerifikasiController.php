<?php

namespace App\Http\Controllers\Admin;

use App\Exports\FormattedReportSheet;
use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Models\Notifikasi;
use App\Models\Pengajuan;
use App\Models\PeriodePenerimaan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminPusatVerifikasiController extends Controller
{
    /**
     * Daftar pengajuan yang perlu diperiksa Admin Pusat.
     */
    public function index(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => [
                'nullable',
                'in:semua,Diajukan,lolos,Ditolak',
            ],
        ]);

        $status = $request->query('status', 'semua');
        $kataKunci = $request->query('q');

        $query = Pengajuan::with([
            'peserta',
            'periode',
            'dokumen' => function ($query) {
                $query->orderByDesc('tanggal_unggah')
                    ->orderByDesc('id_dokumen');
            },
        ])->where('tujuan_magang', 'UPT TIKP');

        if ($status === 'lolos') {
            $query->whereIn('status_pengajuan', [
                'Terverifikasi',
                'Wawancara',
                'Diterima',
            ]);
        } elseif ($status !== 'semua') {
            $query->where('status_pengajuan', $status);
        }

        if ($kataKunci) {
            $query->whereHas('peserta', function ($q) use ($kataKunci) {
                $q->where('nama', 'like', "%{$kataKunci}%")
                    ->orWhere('email', 'like', "%{$kataKunci}%")
                    ->orWhere('nama_instansi', 'like', "%{$kataKunci}%")
                    ->orWhere('nomor_induk', 'like', "%{$kataKunci}%");
            });
        }

        $daftarPengajuan = $query
            ->orderByDesc('tanggal_pengajuan')
            ->paginate(10)
            ->withQueryString();

        $totalAntrean = Pengajuan::where('tujuan_magang', 'UPT TIKP')
            ->where('status_pengajuan', 'Diajukan')
            ->count();

        $belumDiperiksa = $totalAntrean;

        $verifikasiHariIni = Pengajuan::where('tujuan_magang', 'UPT TIKP')
            ->whereDate('tanggal_verifikasi', today())
            ->count();

        return view('admin.pusat.verifikasi-berkas', compact(
            'daftarPengajuan',
            'totalAntrean',
            'belumDiperiksa',
            'verifikasiHariIni',
            'status',
            'kataKunci'
        ));
    }

    /**
     * Detail pengajuan dan dokumen peserta.
     */
    public function detail($id)
    {
        $pengajuan = Pengajuan::with([
            'peserta',
            'periode',
            'dokumen' => function ($query) {
                $query->orderByDesc('tanggal_unggah')
                    ->orderByDesc('id_dokumen');
            },
        ])
            ->where('tujuan_magang', 'UPT TIKP')
            ->findOrFail($id);

        return view('admin.pusat.detail-berkas', compact(
            'pengajuan'
        ));
    }

    /**
     * Melihat dokumen peserta.
     */
    public function lihatDokumen($id)
    {
        $dokumen = Dokumen::with('pengajuan')
            ->whereHas('pengajuan', function ($query) {
                $query->where('tujuan_magang', 'UPT TIKP');
            })
            ->findOrFail($id);

        abort_unless(
            Storage::disk('private')->exists($dokumen->file_path),
            404,
            'File dokumen tidak ditemukan.'
        );

        return Storage::disk('private')->response(
            $dokumen->file_path,
            $dokumen->nama_berkas ?: basename($dokumen->file_path)
        );
    }

    /**
     * Menyetujui hasil pemeriksaan berkas.
     */
    public function verifikasi(Request $request, $id)
    {
        $request->validate([
            'catatan_verifikasi' => ['nullable', 'string', 'max:2000'],
        ]);

        $petugas = auth('petugas')->user();

        abort_unless($petugas, 403, 'Petugas tidak ditemukan.');

        DB::transaction(function () use ($request, $id, $petugas) {
            $pengajuan = Pengajuan::where('tujuan_magang', 'UPT TIKP')
                ->lockForUpdate()
                ->findOrFail($id);

            if ($pengajuan->status_pengajuan !== 'Diajukan') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini sudah pernah diproses.',
                ]);
            }

            // Jenis dokumen wajib sesuai DBML v1.6.
            $dokumenWajib = [
                'CV',
                'Surat Pengantar',
                'Proposal',
                'Transkrip Nilai / Rapor',
            ];

            $dokumenTerbaru = $pengajuan->dokumen()
                ->orderByDesc('tanggal_unggah')
                ->orderByDesc('id_dokumen')
                ->get()
                ->unique('jenis_dokumen');

            $jenisTersedia = $dokumenTerbaru
                ->pluck('jenis_dokumen')
                ->all();

            $dokumenKurang = array_diff(
                $dokumenWajib,
                $jenisTersedia
            );

            if (! empty($dokumenKurang)) {
                throw ValidationException::withMessages([
                    'dokumen' => 'Belum semua dokumen wajib tersedia: '
                        .implode(', ', $dokumenKurang),
                ]);
            }

            $pengajuan->update([
                'status_pengajuan' => 'Terverifikasi',
                'id_petugas_verifikator' => $petugas->id_petugas,
                'catatan_verifikasi' => $request->catatan_verifikasi,
                'tanggal_verifikasi' => now(),
            ]);

            // Mencatat notifikasi untuk peserta.
            // Email belum dikirim, sehingga tanggal_kirim dan
            // status_kirim dibiarkan NULL.
            Notifikasi::create([
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'id_peserta' => $pengajuan->id_peserta,
                'id_petugas' => null,
                'email_tujuan' => $pengajuan->peserta->email,
                'jenis_notifikasi' => 'Hasil Verifikasi',
                'isi_pesan' => 'Selamat, berkas pengajuan magang Anda telah lolos verifikasi Admin Pusat dan diteruskan ke Admin UPT TIKP untuk proses selanjutnya.',
                'tanggal_kirim' => null,
                'status_kirim' => null,
            ]);
        });

        return redirect()
            ->route('admin-pusat.verifikasi-berkas.detail', $id)
            ->with('success', 'Berkas berhasil diverifikasi dan diteruskan ke Admin UPT TIKP.');
    }

    /**
     * Menolak pengajuan pada tahap verifikasi berkas.
     */
    public function tolak(Request $request, $id)
    {
        $request->validate([
            'catatan_verifikasi' => ['required', 'string', 'max:2000'],
        ]);

        $petugas = auth('petugas')->user();

        abort_unless($petugas, 403, 'Petugas tidak ditemukan.');

        DB::transaction(function () use ($request, $id, $petugas) {
            $pengajuan = Pengajuan::where('tujuan_magang', 'UPT TIKP')
                ->lockForUpdate()
                ->findOrFail($id);

            if ($pengajuan->status_pengajuan !== 'Diajukan') {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan ini sudah pernah diproses.',
                ]);
            }

            $pengajuan->update([
                'status_pengajuan' => 'Ditolak',
                'id_petugas_verifikator' => $petugas->id_petugas,
                'catatan_verifikasi' => $request->catatan_verifikasi,
                'tanggal_verifikasi' => now(),
            ]);

            // Mencatat pemberitahuan penolakan untuk peserta.
            // Tidak diteruskan ke Admin UPT TIKP.
            Notifikasi::create([
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'id_peserta' => $pengajuan->id_peserta,
                'id_petugas' => null,
                'email_tujuan' => $pengajuan->peserta->email,
                'jenis_notifikasi' => 'Hasil Verifikasi',
                'isi_pesan' => 'Mohon maaf, pengajuan magang Anda belum lolos verifikasi Admin Pusat. Catatan: '
                    .$request->catatan_verifikasi,
                'tanggal_kirim' => null,
                'status_kirim' => null,
            ]);
        });

        return redirect()
            ->route('admin-pusat.verifikasi-berkas.detail', $id)
            ->with('success', 'Pengajuan berhasil ditolak. Hasil pemeriksaan dicatat untuk peserta.');
    }

    /**
     * Riwayat pemeriksaan berkas Admin Pusat.
     */
    public function riwayat(Request $request)
    {
        $request->validate([
            'periode' => [
                'nullable',
                'integer',
                'exists:periode_penerimaan,id_periode',
            ],
            'status' => [
                'nullable',
                'in:semua,diteruskan,Ditolak',
            ],
        ]);

        $daftarPeriode = PeriodePenerimaan::orderByDesc('tanggal_mulai')
            ->get();

        $periodeTerpilih = $request->filled('periode')
            ? (int) $request->query('periode')
            : null;

        $queryDasar = $this->queryDasarRiwayat($periodeTerpilih);

        // Riwayat hanya mencakup pengajuan yang sudah diperiksa Admin Pusat.
        $totalBerkas = (clone $queryDasar)->count();

        // Status pengajuan dapat berubah setelah diteruskan ke UPT TIKP.
        $diteruskanKeUpt = $this->filterDiteruskan(clone $queryDasar)->count();

        // Pengajuan yang belum diperiksa ditampilkan sebagai antrean, bukan riwayat.
        $queryMenungguVerifikasi = Pengajuan::query()
            ->where('tujuan_magang', 'UPT TIKP')
            ->where('status_pengajuan', 'Diajukan')
            ->whereNull('id_petugas_verifikator')
            ->whereNull('tanggal_verifikasi');

        if ($periodeTerpilih !== null) {
            $queryMenungguVerifikasi->where('id_periode', $periodeTerpilih);
        }

        $menungguVerifikasi = $queryMenungguVerifikasi
            ->count();

        // Penolakan Admin Pusat tidak memiliki hasil seleksi dari UPT.
        $ditolak = (clone $queryDasar)
            ->where('status_pengajuan', 'Ditolak')
            ->whereDoesntHave('hasilSeleksi')
            ->count();

        $status = $request->query('status', 'semua');

        $daftarRiwayat = $this->queryRiwayat($periodeTerpilih, $status)
            ->paginate(10)
            ->withQueryString();

        return view('admin.pusat.riwayat', compact(
            'daftarPeriode',
            'periodeTerpilih',
            'totalBerkas',
            'diteruskanKeUpt',
            'menungguVerifikasi',
            'ditolak',
            'status',
            'daftarRiwayat'
        ));
    }

    /**
     * Mengekspor seluruh riwayat sesuai filter halaman.
     */
    public function export(Request $request): BinaryFileResponse
    {
        $request->validate([
            'periode' => [
                'nullable',
                'integer',
                'exists:periode_penerimaan,id_periode',
            ],
            'status' => [
                'nullable',
                'in:semua,diteruskan,Ditolak',
            ],
        ]);

        $periodeTerpilih = $request->filled('periode')
            ? (int) $request->query('periode')
            : null;
        $status = $request->query('status', 'semua');
        $daftarRiwayat = $this->queryRiwayat($periodeTerpilih, $status)
            ->get()
            ->values();

        $periodeNama = $periodeTerpilih
            ? PeriodePenerimaan::query()
                ->whereKey($periodeTerpilih)
                ->value('nama_periode') ?? 'Periode tidak ditemukan'
            : 'Semua Periode';
        $statusLabel = match ($status) {
            'diteruskan' => 'Diteruskan ke UPT TIKP',
            'Ditolak' => 'Ditolak oleh Admin Pusat',
            default => 'Semua Berkas',
        };
        $tanggalEkspor = now()
            ->locale('id')
            ->translatedFormat('d M Y H:i').' WIB';

        $rows = $daftarRiwayat->map(function (Pengajuan $pengajuan, int $index) {
            $peserta = $pengajuan->peserta;
            $ditolakAdminPusat = $pengajuan->status_pengajuan === 'Ditolak'
                && ! $pengajuan->hasilSeleksi;
            $keputusanAdminPusat = $ditolakAdminPusat
                ? 'Ditolak oleh Admin Pusat'
                : 'Diteruskan ke UPT TIKP';
            $statusSaatIni = match ($pengajuan->status_pengajuan) {
                'Diajukan' => 'Menunggu proses',
                'Terverifikasi' => 'Terverifikasi',
                'Wawancara' => 'Dalam proses wawancara UPT TIKP',
                'Diterima' => 'Diterima UPT TIKP',
                'Ditolak' => $pengajuan->hasilSeleksi
                    ? 'Ditolak oleh UPT TIKP'
                    : 'Ditolak oleh Admin Pusat',
                default => $pengajuan->status_pengajuan,
            };
            $tanggalVerifikasi = $pengajuan->tanggal_verifikasi
                ? Carbon::parse($pengajuan->tanggal_verifikasi)
                    ->locale('id')
                    ->translatedFormat('d M Y, H:i').' WIB'
                : '-';

            return [
                $index + 1,
                $pengajuan->id_pengajuan,
                $peserta?->nama ?? '-',
                $peserta?->email ?? '-',
                $peserta?->nama_instansi ?? '-',
                $peserta?->jenjang_pendidikan ?? '-',
                $peserta?->jurusan ?? '-',
                $pengajuan->periode?->nama_periode ?? '-',
                $pengajuan->tujuan_magang ?? '-',
                $pengajuan->sub_unit_penempatan ?: 'Belum Ditentukan',
                $keputusanAdminPusat,
                $statusSaatIni,
                $pengajuan->catatan_verifikasi ?: '-',
                $tanggalVerifikasi,
            ];
        })->all();

        $namaFile = 'riwayat-verifikasi-admin-pusat-'
            .now()->format('Ymd-His')
            .'.xlsx';

        return Excel::download(new FormattedReportSheet(
            'RIWAYAT VERIFIKASI ADMIN PUSAT',
            'Riwayat Admin Pusat',
            [
                ['Periode', $periodeNama],
                ['Filter Status', $statusLabel],
                ['Tanggal Ekspor', $tanggalEkspor],
            ],
            [
                'No.',
                'ID Pengajuan',
                'Nama Peserta',
                'Email',
                'Institusi',
                'Jenjang',
                'Jurusan',
                'Periode Magang',
                'Tujuan Magang',
                'Sub-Unit Penempatan',
                'Keputusan Admin Pusat',
                'Status Saat Ini',
                'Catatan Verifikasi',
                'Tanggal Verifikasi',
            ],
            $rows,
            [
                'A' => 8,
                'B' => 16,
                'C' => 28,
                'D' => 34,
                'E' => 30,
                'F' => 18,
                'G' => 24,
                'H' => 30,
                'I' => 21,
                'J' => 28,
                'K' => 30,
                'L' => 34,
                'M' => 42,
                'N' => 24,
            ],
            ['A', 'B', 'F', 'K', 'N'],
            ['A', 'B']
        ), $namaFile);
    }

    private function queryDasarRiwayat(?int $periodeTerpilih): Builder
    {
        $query = Pengajuan::with([
            'peserta',
            'periode',
            'hasilSeleksi',
            'dokumen' => function ($query) {
                $query->orderByDesc('tanggal_unggah')
                    ->orderByDesc('id_dokumen');
            },
        ])
            ->where('tujuan_magang', 'UPT TIKP')
            ->whereNotNull('id_petugas_verifikator')
            ->whereNotNull('tanggal_verifikasi');

        if ($periodeTerpilih !== null) {
            $query->where('id_periode', $periodeTerpilih);
        }

        return $query;
    }

    private function queryRiwayat(?int $periodeTerpilih, ?string $status): Builder
    {
        $query = $this->queryDasarRiwayat($periodeTerpilih);

        if ($status === 'diteruskan') {
            return $this->filterDiteruskan($query)
                ->orderByDesc('tanggal_verifikasi')
                ->orderByDesc('tanggal_pengajuan');
        }

        if ($status === 'Ditolak') {
            $query->where('status_pengajuan', 'Ditolak')
                ->whereDoesntHave('hasilSeleksi');
        }

        return $query
            ->orderByDesc('tanggal_verifikasi')
            ->orderByDesc('tanggal_pengajuan');
    }

    private function filterDiteruskan(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->whereIn('status_pengajuan', [
                'Terverifikasi',
                'Wawancara',
                'Diterima',
            ])->orWhere(function (Builder $query) {
                $query->where('status_pengajuan', 'Ditolak')
                    ->whereHas('hasilSeleksi');
            });
        });
    }
}
