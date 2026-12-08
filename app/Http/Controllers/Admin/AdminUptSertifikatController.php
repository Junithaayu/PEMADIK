<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\SertifikatMagangDiterbitkan;
use App\Models\Notifikasi;
use App\Models\Pengajuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminUptSertifikatController extends Controller
{
    public function create(int $id): View|RedirectResponse
    {
        $pengajuan = $this->pengajuanSiapSertifikat($id);

        abort_unless($this->laporanTersedia($pengajuan), 404);

        if ($pengajuan->sertifikatMagang) {
            return redirect()
                ->route('admin-upt.sertifikat')
                ->with('warning', 'Sertifikat untuk peserta ini sudah diterbitkan.');
        }

        return view('admin.upt.kelola-sertifikat', [
            'admin' => auth('petugas')->user(),
            'pengajuan' => $pengajuan,
        ]);
    }

    public function simpanPenilaian(Request $request, int $id): RedirectResponse
    {
        $pengajuan = $this->pengajuanSiapSertifikat($id);

        abort_unless($this->laporanTersedia($pengajuan), 404);

        $validated = $request->validate([
            'nilai_akhir' => ['required', 'numeric', 'min:0', 'max:100'],
            'predikat' => ['required', 'in:A (Sangat Baik),B (Baik),C (Cukup),D (Kurang)'],
            'catatan_penilai' => ['nullable', 'string', 'max:5000'],
        ]);

        $pengajuan->penilaian()->updateOrCreate(
            [],
            [
                'id_petugas_input' => auth('petugas')->id(),
                'nilai_akhir' => $validated['nilai_akhir'],
                'predikat' => $validated['predikat'],
                'catatan_penilai' => $validated['catatan_penilai'] ?? null,
                'tanggal_input' => now(),
            ]
        );

        return redirect()
            ->route('admin-upt.sertifikat.kelola', $id)
            ->with('success', 'Nilai akhir berhasil disimpan.');
    }

    public function store(Request $request, int $id): RedirectResponse
    {
        $pengajuan = $this->pengajuanSiapSertifikat($id);

        if (! $this->laporanTersedia($pengajuan)) {
            abort(404);
        }

        if (! $pengajuan->penilaian()->exists()) {
            return back()->withErrors([
                'nilai_akhir' => 'Simpan nilai akhir peserta sebelum menerbitkan sertifikat.',
            ]);
        }

        if ($pengajuan->sertifikatMagang()->exists()) {
            return back()->withErrors([
                'file_sertifikat' => 'Sertifikat untuk peserta ini sudah diterbitkan.',
            ]);
        }

        $validated = $request->validate([
            'nomor_sertifikat' => ['required', 'string', 'max:255'],
            'tanggal_terbit' => ['required', 'date'],
            'pejabat_penandatangan' => ['required', 'string', 'max:255'],
            'file_sertifikat' => ['required', 'file', 'mimes:pdf', 'max:5120'],
        ], [
            'file_sertifikat.required' => 'Silakan pilih file sertifikat PDF.',
            'file_sertifikat.mimes' => 'Sertifikat harus berformat PDF.',
            'file_sertifikat.max' => 'Ukuran file sertifikat tidak boleh lebih dari 5 MB.',
        ]);

        $file = $validated['file_sertifikat'];
        $filePath = $file->store(
            'sertifikat-magang/'.$pengajuan->id_pengajuan,
            'private'
        );

        if ($filePath === false) {
            return back()->withErrors([
                'file_sertifikat' => 'File sertifikat gagal disimpan. Silakan coba kembali.',
            ]);
        }

        try {
            $sertifikat = DB::transaction(function () use ($pengajuan, $validated, $file, $filePath) {
                return $pengajuan->sertifikatMagang()->firstOrCreate([], [
                    'nomor_sertifikat' => $validated['nomor_sertifikat'],
                    'tanggal_terbit' => $validated['tanggal_terbit'],
                    'pejabat_penandatangan' => $validated['pejabat_penandatangan'],
                    'id_petugas_unggah' => auth('petugas')->id(),
                    'file_path' => $filePath,
                    'ukuran_berkas' => $file->getSize(),
                    'tanggal_unggah' => now(),
                ]);
            });
        } catch (QueryException $exception) {
            Storage::disk('private')->delete($filePath);

            if ($pengajuan->sertifikatMagang()->exists()) {
                return back()->withErrors([
                    'file_sertifikat' => 'Sertifikat untuk peserta ini sudah diterbitkan.',
                ]);
            }

            throw $exception;
        } catch (\Throwable $exception) {
            Storage::disk('private')->delete($filePath);

            throw $exception;
        }

        if (! $sertifikat->wasRecentlyCreated) {
            Storage::disk('private')->delete($filePath);

            return back()->withErrors([
                'file_sertifikat' => 'Sertifikat untuk peserta ini sudah diterbitkan.',
            ]);
        }

        if ($request->boolean('kirim_notifikasi')) {
            return $this->kirimNotifikasiSertifikat($pengajuan, $validated);
        }

        return redirect()
            ->route('admin-upt.sertifikat')
            ->with('success', 'Sertifikat berhasil diterbitkan.');
    }

    public function dokumen(int $id, string $jenis, string $aksi): StreamedResponse
    {
        abort_unless(in_array($jenis, ['logbook', 'laporan-akhir'], true), 404);
        abort_unless(in_array($aksi, ['lihat', 'unduh'], true), 404);

        $pengajuan = $this->pengajuanSiapSertifikat($id);
        $dokumen = $jenis === 'logbook'
            ? $pengajuan->logbook
            : $pengajuan->laporanAkhir;

        abort_unless($dokumen && $dokumen->file_path, 404);

        $disk = Storage::disk('private');
        abort_unless($disk->exists($dokumen->file_path), 404);

        $namaBerkas = $dokumen->nama_berkas ?: basename($dokumen->file_path);

        if ($aksi === 'unduh') {
            return $disk->download($dokumen->file_path, $namaBerkas);
        }

        return $disk->response(
            $dokumen->file_path,
            $namaBerkas,
            ['Content-Type' => 'application/pdf'],
            'inline'
        );
    }

    public function lihatLaporanAkhir(int $id): StreamedResponse
    {
        $pengajuan = Pengajuan::query()
            ->where('id_pengajuan', $id)
            ->where('tujuan_magang', 'UPT TIKP')
            ->whereHas('hasilSeleksi', function ($query) {
                $query->where('status', 'Diterima')
                    ->where('keputusan_pimpinan', 'Disetujui / ACC');
            })
            ->with('laporanAkhir')
            ->firstOrFail();

        $laporan = $pengajuan->laporanAkhir;
        abort_unless($laporan && $laporan->file_path, 404);

        $disk = Storage::disk('private');
        abort_unless($disk->exists($laporan->file_path), 404);

        return $disk->response(
            $laporan->file_path,
            $laporan->nama_berkas ?: basename($laporan->file_path),
            ['Content-Type' => 'application/pdf'],
            'inline'
        );
    }

    public function lihatSertifikat(int $id): StreamedResponse
    {
        $pengajuan = $this->pengajuanSiapSertifikat($id);
        $sertifikat = $pengajuan->sertifikatMagang;
        abort_unless($sertifikat && $sertifikat->file_path, 404);

        $disk = Storage::disk('private');
        abort_unless($disk->exists($sertifikat->file_path), 404);

        return $disk->response(
            $sertifikat->file_path,
            basename($sertifikat->file_path),
            ['Content-Type' => 'application/pdf'],
            'inline'
        );
    }

    public function index(Request $request)
    {
        // Dasar data: pengajuan khusus UPT TIKP
        // yang sudah diterima oleh pimpinan.
        $baseQuery = Pengajuan::query()
            ->where('tujuan_magang', 'UPT TIKP')
            ->whereHas('hasilSeleksi', function ($query) {
                $query->where('status', 'Diterima')
                    ->where('keputusan_pimpinan', 'Disetujui / ACC');
            });

        // Statistik halaman
        $totalPesertaAktif = (clone $baseQuery)->count();

        $totalLaporanTerunggah = (clone $baseQuery)
            ->whereHas('laporanAkhir')
            ->count();

        $totalBelumMengunggah = (clone $baseQuery)
            ->whereDoesntHave('laporanAkhir')
            ->count();

        $totalSertifikatDiterbitkan = (clone $baseQuery)
            ->whereHas('sertifikatMagang')
            ->count();

        // Query daftar peserta
        $pengajuanQuery = (clone $baseQuery)
            ->with([
                'peserta',
                'periode',
                'laporanAkhir',
                'penilaian',
                'sertifikatMagang',
            ]);

        // Pencarian nama peserta atau instansi
        if ($request->filled('cari')) {
            $cari = $request->cari;

            $pengajuanQuery->whereHas('peserta', function ($query) use ($cari) {
                $query->where('nama', 'like', "%{$cari}%")
                    ->orWhere('nama_instansi', 'like', "%{$cari}%");
            });
        }

        // Filter jenjang pendidikan
        if ($request->filled('jenjang')) {
            $pengajuanQuery->whereHas('peserta', function ($query) use ($request) {
                $query->where('jenjang_pendidikan', $request->jenjang);
            });
        }

        // Filter kategori
        $kategori = $request->kategori ?? 'semua';

        if ($kategori === 'menunggu_laporan') {
            $pengajuanQuery->whereDoesntHave('laporanAkhir');
        } elseif ($kategori === 'siap_diterbitkan') {
            $pengajuanQuery->whereHas('laporanAkhir')
                ->whereDoesntHave('sertifikatMagang');
        } elseif ($kategori === 'sertifikat_terbit') {
            $pengajuanQuery->whereHas('sertifikatMagang');
        }

        $daftarPengajuan = $pengajuanQuery
            ->orderByDesc('tanggal_pengajuan')
            ->paginate(10)
            ->withQueryString();

        return view('admin.upt.penerbitan-sertifikat', compact(
            'daftarPengajuan',
            'totalPesertaAktif',
            'totalLaporanTerunggah',
            'totalBelumMengunggah',
            'totalSertifikatDiterbitkan',
            'kategori'
        ));
    }

    private function pengajuanSiapSertifikat(int $id): Pengajuan
    {
        return Pengajuan::query()
            ->where('id_pengajuan', $id)
            ->where('tujuan_magang', 'UPT TIKP')
            ->whereHas('hasilSeleksi', function ($query) {
                $query->where('status', 'Diterima')
                    ->where('keputusan_pimpinan', 'Disetujui / ACC');
            })
            ->with([
                'peserta',
                'laporanAkhir',
                'logbook',
                'periode',
                'penilaian',
                'sertifikatMagang',
            ])
            ->firstOrFail();
    }

    private function laporanTersedia(Pengajuan $pengajuan): bool
    {
        $filePath = $pengajuan->laporanAkhir?->file_path;

        return $filePath !== null
            && Storage::disk('private')->exists($filePath);
    }

    private function kirimNotifikasiSertifikat(
        Pengajuan $pengajuan,
        array $validated
    ): RedirectResponse {
        $peserta = $pengajuan->peserta;
        $email = $peserta?->email;
        $berhasil = false;
        $pesan = 'Email notifikasi sertifikat berhasil dikirim.';

        try {
            if (! $peserta || blank($email)) {
                throw new RuntimeException('Alamat email peserta tidak tersedia.');
            }

            Mail::mailer('smtp')
                ->to($email)
                ->send(new SertifikatMagangDiterbitkan(
                    namaPeserta: $peserta->nama,
                    nomorSertifikat: $validated['nomor_sertifikat'],
                    tanggalTerbit: Carbon::parse($validated['tanggal_terbit'])
                        ->locale('id')
                        ->translatedFormat('d F Y'),
                    urlSuratPenerimaan: route(
                        'peserta.surat-penerimaan.file',
                        $pengajuan->id_pengajuan
                    )
                ));

            $berhasil = true;
        } catch (\Throwable $exception) {
            $pesan = 'Sertifikat berhasil diterbitkan, tetapi email notifikasi gagal dikirim.';
            Log::error('Email notifikasi sertifikat gagal dikirim.', [
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'exception' => $exception,
            ]);
        }

        Notifikasi::create([
            'id_pengajuan' => $pengajuan->id_pengajuan,
            'id_peserta' => $peserta?->id_peserta,
            'id_petugas' => auth('petugas')->id(),
            'email_tujuan' => $email ?: 'tidak-tersedia',
            'jenis_notifikasi' => 'Sertifikat Tersedia',
            'isi_pesan' => $pesan,
            'tanggal_kirim' => now(),
            'status_kirim' => $berhasil ? 'Terkirim' : 'Gagal',
        ]);

        return redirect()
            ->route('admin-upt.sertifikat')
            ->with('success', $berhasil
                ? 'Sertifikat berhasil diterbitkan dan email notifikasi berhasil dikirim.'
                : 'Sertifikat berhasil diterbitkan.')
            ->with('warning', $berhasil ? null : $pesan);
    }
}
