<?php

namespace App\Http\Controllers;

use App\Models\LaporanAkhir;
use App\Models\Logbook;
use App\Models\Pengajuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuratKeteranganController extends Controller
{
    /**
     * Menampilkan halaman Surat Keterangan peserta.
     */
    public function index(): View|RedirectResponse
    {
        $peserta = auth('peserta')->user();

        $pengajuan = Pengajuan::query()
            ->with([
                'suratPenerimaan',
                'logbook',
                'laporanAkhir',
                'sertifikatMagang',
                'hasilSeleksi',
                'penilaian',
            ])
            ->where('id_peserta', $peserta->id_peserta)
            ->latest('id_pengajuan')
            ->first();

        if (! $pengajuan) {
            return redirect()
                ->route('peserta.dashboard')
                ->with('error', 'Pengajuan magang belum tersedia.');
        }

        $logbookFileTersedia = $pengajuan->logbook?->file_path
            && Storage::disk('private')->exists($pengajuan->logbook->file_path);
        $laporanFileTersedia = $pengajuan->laporanAkhir?->file_path
            && Storage::disk('private')->exists($pengajuan->laporanAkhir->file_path);

        return view('peserta.surat-keterangan', compact(
            'peserta',
            'pengajuan',
            'logbookFileTersedia',
            'laporanFileTersedia'
        ));
    }

    /**
     * Mengunggah satu file PDF rekap logbook.
     */
    public function uploadLogbook(Request $request): RedirectResponse
    {
        $peserta = auth('peserta')->user();

        $pengajuan = $this->ambilPengajuanPeserta($peserta->id_peserta);

        if (! $pengajuan || $pengajuan->status_pengajuan !== 'Diterima') {
            $message = 'Logbook hanya dapat diunggah setelah peserta diterima.';

            return redirect()->route('peserta.surat-keterangan')
                ->with('error', $message)
                ->with('logbook_upload_error', $message);
        }

        $validator = Validator::make($request->all(), [
            'file' => [
                'required',
                'file',
                'mimes:pdf',
                'max:5120',
            ],
        ], [
            'file.required' => 'Silakan pilih file logbook.',
            'file.mimes' => 'Logbook harus berformat PDF.',
            'file.max' => 'Ukuran file Logbook tidak boleh lebih dari 5 MB.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('peserta.surat-keterangan')
                ->withErrors($validator, 'logbook')
                ->with('logbook_upload_error', $validator->errors()->first('file'));
        }

        $validated = $validator->validated();
        $file = $validated['file'];

        try {
            $pathBaru = $file->store(
                'logbook/'.$pengajuan->id_pengajuan,
                'private'
            );
        } catch (\Throwable $exception) {
            Log::error('Gagal menyimpan file logbook peserta.', [
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'exception' => $exception,
            ]);

            return redirect()->route('peserta.surat-keterangan')->with(
                'logbook_upload_error',
                'Logbook gagal disimpan. File lama tetap tersedia; silakan coba kembali.'
            );
        }

        if (! $pathBaru || ! Storage::disk('private')->exists($pathBaru)) {
            if ($pathBaru) {
                Storage::disk('private')->delete($pathBaru);
            }

            return redirect()->route('peserta.surat-keterangan')->with(
                'logbook_upload_error',
                'Logbook gagal disimpan. File lama tetap tersedia; silakan coba kembali.'
            );
        }

        $logbookLama = Logbook::where(
            'id_pengajuan',
            $pengajuan->id_pengajuan
        )->first();

        $pathLama = $logbookLama?->file_path;

        try {
            Logbook::updateOrCreate(
                ['id_pengajuan' => $pengajuan->id_pengajuan],
                [
                    'nama_berkas' => $file->getClientOriginalName(),
                    'file_path' => $pathBaru,
                    'ukuran_berkas' => $file->getSize(),
                    'tanggal_unggah' => now(),
                ]
            );
        } catch (\Throwable $exception) {
            Storage::disk('private')->delete($pathBaru);
            Log::error('Gagal menyimpan metadata logbook peserta.', [
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'exception' => $exception,
            ]);

            return redirect()->route('peserta.surat-keterangan')->with(
                'logbook_upload_error',
                'Logbook gagal disimpan. File lama tetap tersedia; silakan coba kembali.'
            );
        }

        if ($pathLama && $pathLama !== $pathBaru) {
            Storage::disk('private')->delete($pathLama);
        }

        return redirect()->route('peserta.surat-keterangan')->with(
            'logbook_upload_success',
            'Logbook berhasil diunggah.'
        );
    }

    /**
     * Mengunggah laporan akhir magang.
     */
    public function uploadLaporan(Request $request): RedirectResponse
    {
        $peserta = auth('peserta')->user();

        $pengajuan = $this->ambilPengajuanPeserta($peserta->id_peserta);

        if (! $pengajuan || $pengajuan->status_pengajuan !== 'Diterima') {
            return redirect()->route('peserta.surat-keterangan')->with(
                'error',
                'Laporan akhir hanya dapat diunggah oleh peserta yang diterima.'
            );
        }

        if (
            $pengajuan->laporanAkhir()->exists()
            && ($pengajuan->penilaian()->exists() || $pengajuan->sertifikatMagang()->exists())
        ) {
            return redirect()->route('peserta.surat-keterangan')->with(
                'error',
                'Laporan akhir tidak dapat diganti setelah penilaian dilakukan atau sertifikat diterbitkan.'
            );
        }

        $validator = Validator::make($request->all(), [
            'file' => [
                'required',
                'file',
                'mimes:pdf',
                'max:5120',
            ],
        ], [
            'file.required' => 'Silakan pilih file laporan akhir.',
            'file.mimes' => 'Laporan akhir harus berformat PDF.',
            'file.max' => 'Ukuran file Laporan Akhir tidak boleh lebih dari 5 MB.',
        ]);

        if ($validator->fails()) {
            return redirect()->route('peserta.surat-keterangan')
                ->withErrors($validator, 'laporan')
                ->with('laporan_upload_error', $validator->errors()->first('file'));
        }

        $validated = $validator->validated();
        $file = $validated['file'];

        try {
            $pathBaru = $file->store(
                'laporan-akhir/'.$pengajuan->id_pengajuan,
                'private'
            );
        } catch (\Throwable $exception) {
            Log::error('Gagal menyimpan file laporan akhir peserta.', [
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'exception' => $exception,
            ]);

            return redirect()->route('peserta.surat-keterangan')->with(
                'laporan_upload_error',
                'Laporan akhir gagal disimpan. File lama tetap tersedia; silakan coba kembali.'
            );
        }

        if (! $pathBaru || ! Storage::disk('private')->exists($pathBaru)) {
            if ($pathBaru) {
                Storage::disk('private')->delete($pathBaru);
            }

            return redirect()->route('peserta.surat-keterangan')->with(
                'laporan_upload_error',
                'Laporan akhir gagal disimpan. File lama tetap tersedia; silakan coba kembali.'
            );
        }

        $laporanLama = $pengajuan->laporanAkhir;
        $pathLama = $laporanLama?->file_path;

        try {
            LaporanAkhir::updateOrCreate(
                ['id_pengajuan' => $pengajuan->id_pengajuan],
                [
                    'nama_berkas' => $file->getClientOriginalName(),
                    'file_path' => $pathBaru,
                    'ukuran_berkas' => $file->getSize(),
                    'tanggal_unggah' => now(),
                ]
            );
        } catch (\Throwable $exception) {
            Storage::disk('private')->delete($pathBaru);
            Log::error('Gagal menyimpan metadata laporan akhir peserta.', [
                'id_pengajuan' => $pengajuan->id_pengajuan,
                'exception' => $exception,
            ]);

            return redirect()->route('peserta.surat-keterangan')->with(
                'laporan_upload_error',
                'Laporan akhir gagal disimpan. File lama tetap tersedia; silakan coba kembali.'
            );
        }

        if ($pathLama && $pathLama !== $pathBaru) {
            Storage::disk('private')->delete($pathLama);
        }

        return redirect()->route('peserta.surat-keterangan')->with(
            'laporan_upload_success',
            $pathLama
                ? 'Laporan akhir berhasil diganti dan dikirim ke Admin UPT TIKP.'
                : 'Laporan akhir berhasil dikirim ke Admin UPT TIKP.'
        );
    }

    /**
     * Menampilkan Surat Penerimaan dari pengajuan milik peserta yang sedang login.
     */
    public function lihatSuratPenerimaan(int $idPengajuan): StreamedResponse
    {
        $peserta = auth('peserta')->user();

        $pengajuan = Pengajuan::query()
            ->with('suratPenerimaan')
            ->where('id_pengajuan', $idPengajuan)
            ->where('id_peserta', $peserta->id_peserta)
            ->firstOrFail();

        $surat = $pengajuan->suratPenerimaan;
        abort_unless($surat && $surat->file_path, 404);

        $disk = Storage::disk('public');
        abort_unless($disk->exists($surat->file_path), 404);

        return $disk->response(
            $surat->file_path,
            $surat->nama_berkas ?: basename($surat->file_path),
            ['Content-Type' => 'application/pdf'],
            'inline'
        );
    }

    /**
     * Melihat atau mengunduh dokumen milik peserta yang sedang login.
     */
    public function lihat(Request $request, string $jenis): StreamedResponse|RedirectResponse
    {
        $peserta = auth('peserta')->user();

        $pengajuan = $this->ambilPengajuanPeserta($peserta->id_peserta);

        abort_unless($pengajuan, 404);

        $dokumen = match ($jenis) {
            'surat-penerimaan' => $pengajuan->suratPenerimaan,
            'logbook' => $pengajuan->logbook,
            'laporan-akhir' => $pengajuan->laporanAkhir,
            'sertifikat' => $pengajuan->sertifikatMagang,
            default => abort(404),
        };

        if ($jenis === 'surat-penerimaan') {
            if (! $dokumen || ! $dokumen->file_path) {
                return redirect()
                    ->route('peserta.surat-keterangan')
                    ->with('error', 'File Surat Penerimaan belum tersedia. Silakan hubungi Admin UPT.');
            }

            $disk = Storage::disk('public');
            if (! $disk->exists($dokumen->file_path)) {
                return redirect()
                    ->route('peserta.surat-keterangan')
                    ->with('error', 'File Surat Penerimaan tidak ditemukan di penyimpanan. Silakan hubungi Admin UPT.');
            }
        } else {
            abort_unless($dokumen, 404);
            $disk = Storage::disk('private');
            abort_unless($disk->exists($dokumen->file_path), 404);
        }

        $namaBerkas = $dokumen->nama_berkas
            ?? basename($dokumen->file_path);

        if (
            in_array($jenis, ['logbook', 'laporan-akhir', 'sertifikat'], true)
            && $request->boolean('preview')
        ) {
            return $disk->response(
                $dokumen->file_path,
                $namaBerkas,
                ['Content-Type' => 'application/pdf'],
                'inline'
            );
        }

        return $disk->download($dokumen->file_path, $namaBerkas);
    }

    /**
     * Mengambil pengajuan milik peserta yang sedang login.
     */
    private function ambilPengajuanPeserta(int $idPeserta): ?Pengajuan
    {
        return Pengajuan::query()
            ->where('id_peserta', $idPeserta)
            ->latest('id_pengajuan')
            ->first();
    }
}
