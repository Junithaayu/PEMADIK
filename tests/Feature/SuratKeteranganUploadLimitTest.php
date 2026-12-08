<?php

namespace Tests\Feature;

use App\Models\PesertaMagang;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SuratKeteranganUploadLimitTest extends TestCase
{
    private const LOGBOOK_SIZE_ERROR = 'Ukuran file Logbook tidak boleh lebih dari 5 MB.';

    private const REPORT_SIZE_ERROR = 'Ukuran file Laporan Akhir tidak boleh lebih dari 5 MB.';

    private int $applicationId = 1;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('pengajuan', function (Blueprint $table) {
            $table->increments('id_pengajuan');
            $table->unsignedInteger('id_peserta');
            $table->string('status_pengajuan');
            $table->date('tanggal_selesai')->nullable();
        });

        foreach (['logbook', 'laporan_akhir'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) use ($tableName) {
                $primaryKey = $tableName === 'logbook' ? 'id_logbook' : 'id_laporan';
                $table->increments($primaryKey);
                $table->unsignedInteger('id_pengajuan')->unique();
                $table->string('nama_berkas');
                $table->string('file_path');
                $table->unsignedInteger('ukuran_berkas')->nullable();
                $table->dateTime('tanggal_unggah');
            });
        }

        foreach ([
            'surat_penerimaan' => 'id_surat',
            'sertifikat_magang' => 'id_sertifikat',
            'hasil_seleksi' => 'id_hasil',
        ] as $tableName => $primaryKey) {
            Schema::create($tableName, function (Blueprint $table) use ($primaryKey) {
                $table->increments($primaryKey);
                $table->unsignedInteger('id_pengajuan')->unique();
            });
        }

        Schema::create('penilaian', function (Blueprint $table) {
            $table->increments('id_penilaian');
            $table->unsignedInteger('id_pengajuan')->unique();
            $table->decimal('nilai_akhir', 5, 2);
            $table->string('predikat');
        });

        DB::table('pengajuan')->insert([
            'id_pengajuan' => $this->applicationId,
            'id_peserta' => 1,
            'status_pengajuan' => 'Diterima',
            'tanggal_selesai' => now()->subDay()->toDateString(),
        ]);

        $peserta = new PesertaMagang;
        $peserta->forceFill(['id_peserta' => 1]);
        $this->actingAs($peserta, 'peserta');

        Storage::fake('private');
    }

    #[DataProvider('uploadEndpoints')]
    public function test_upload_rejects_files_over_5_mb(
        string $routeName,
        string $tableName,
        string $errorBag,
        string $sizeError
    ): void {
        $this->upload($routeName, 5121)
            ->assertRedirect(route('peserta.surat-keterangan'))
            ->assertSessionHasErrorsIn($errorBag, [
                'file' => $sizeError,
            ]);

        $this->get(route('peserta.surat-keterangan'))
            ->assertOk()
            ->assertSee($sizeError)
            ->assertSee(
                'class="upload-feedback error" id="'.$errorBag.'UploadError"',
                false
            );

        $this->assertDatabaseCount($tableName, 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    #[DataProvider('uploadEndpointsWithSuccessMessages')]
    public function test_upload_accepts_a_file_exactly_5_mb(
        string $routeName,
        string $tableName,
        string $successKey,
        string $successMessage
    ): void {
        $this->upload($routeName, 5120)
            ->assertRedirect(route('peserta.surat-keterangan'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas($successKey, $successMessage);

        $document = DB::table($tableName)
            ->where('id_pengajuan', $this->applicationId)
            ->first();

        $this->assertNotNull($document);
        $this->assertSame(5 * 1024 * 1024, (int) $document->ukuran_berkas);
        Storage::disk('private')->assertExists($document->file_path);
    }

    public function test_report_upload_is_available_before_internship_ends(): void
    {
        DB::table('pengajuan')
            ->where('id_pengajuan', $this->applicationId)
            ->update([
                'tanggal_selesai' => now()->addDay()->toDateString(),
            ]);

        $response = $this->get(route('peserta.surat-keterangan'))
            ->assertOk();

        $this->assertStringNotContainsString(
            'id="pilihLaporan" disabled',
            $response->getContent()
        );
        $response->assertSee('id="submitLaporan" disabled', false)
            ->assertSee('Pilih Berkas')
            ->assertSee('Format PDF · Maksimal 5 MB');

        $this->upload('peserta.surat-keterangan.laporan', 1)
            ->assertSessionHas(
                'laporan_upload_success',
                'Laporan akhir berhasil dikirim ke Admin UPT TIKP.'
            );
    }

    public function test_report_upload_controls_remain_disabled_until_application_is_accepted(): void
    {
        DB::table('pengajuan')
            ->where('id_pengajuan', $this->applicationId)
            ->update(['status_pengajuan' => 'Diproses']);

        $this->get(route('peserta.surat-keterangan'))
            ->assertOk()
            ->assertSee('id="submitLaporan" disabled', false)
            ->assertSee('id="pilihLaporan"', false)
            ->assertSee('Unggah tersedia setelah peserta diterima.');

        $this->upload('peserta.surat-keterangan.laporan', 1)
            ->assertSessionHas(
                'error',
                'Laporan akhir hanya dapat diunggah oleh peserta yang diterima.'
            );

        $this->assertDatabaseCount('laporan_akhir', 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_participant_sees_the_saved_score_and_predicate_for_their_own_application(): void
    {
        DB::table('pengajuan')->insert([
            'id_pengajuan' => 2,
            'id_peserta' => 2,
            'status_pengajuan' => 'Diterima',
        ]);
        DB::table('penilaian')->insert([
            'id_pengajuan' => $this->applicationId,
            'nilai_akhir' => 90,
            'predikat' => 'A (Sangat Baik)',
        ]);
        DB::table('penilaian')->insert([
            'id_pengajuan' => 2,
            'nilai_akhir' => 55,
            'predikat' => 'D (Kurang)',
        ]);

        $this->get(route('peserta.surat-keterangan'))
            ->assertOk()
            ->assertSee('90,00')
            ->assertSee('A (Sangat Baik)')
            ->assertDontSee('55,00')
            ->assertDontSee('D (Kurang)');
    }

    public function test_participant_sees_waiting_message_when_no_score_exists(): void
    {
        $this->get(route('peserta.surat-keterangan'))
            ->assertOk()
            ->assertSee('Menunggu penilaian UPT TIKP')
            ->assertDontSee('Penilaian tersedia');
    }

    public function test_report_upload_does_not_require_an_internship_end_date(): void
    {
        DB::table('pengajuan')
            ->where('id_pengajuan', $this->applicationId)
            ->update(['tanggal_selesai' => null]);

        $response = $this->get(route('peserta.surat-keterangan'))
            ->assertOk();

        $this->assertStringNotContainsString(
            'id="pilihLaporan" disabled',
            $response->getContent()
        );

        $this->upload('peserta.surat-keterangan.laporan', 1)
            ->assertSessionHas(
                'laporan_upload_success',
                'Laporan akhir berhasil dikirim ke Admin UPT TIKP.'
            );
    }

    public function test_report_can_be_replaced_without_losing_the_existing_file_on_validation_failure(): void
    {
        $this->get(route('peserta.surat-keterangan'))
            ->assertOk()
            ->assertSee('Unggah Laporan Akhir')
            ->assertSee('id="laporanAkhirForm"', false)
            ->assertSee('id="submitLaporan" disabled', false)
            ->assertSee('Seret berkas ke sini atau pilih berkas');

        $this->upload('peserta.surat-keterangan.laporan', 1)
            ->assertSessionHas(
                'laporan_upload_success',
                'Laporan akhir berhasil dikirim ke Admin UPT TIKP.'
            );

        $report = DB::table('laporan_akhir')
            ->where('id_pengajuan', $this->applicationId)
            ->first();

        $this->assertNotNull($report);

        $this->get(route('peserta.surat-keterangan'))
            ->assertOk()
            ->assertSee('Dokumen Berhasil Diunggah')
            ->assertSee('Lihat Berkas')
            ->assertSee('Terunggah ✓')
            ->assertDontSee('Ganti File')
            ->assertDontSee('id="laporanAkhirForm"', false)
            ->assertSee(
                route('peserta.surat-keterangan.lihat', 'laporan-akhir').'?preview=1',
                false
            );

        $pathLama = $report->file_path;

        $this->upload('peserta.surat-keterangan.laporan', 5121)
            ->assertSessionHasErrorsIn('laporan', 'file');

        $this->assertDatabaseHas('laporan_akhir', [
            'id_pengajuan' => $this->applicationId,
            'file_path' => $pathLama,
        ]);
        Storage::disk('private')->assertExists($pathLama);

        $this->post(route('peserta.surat-keterangan.laporan'), [
            'file' => UploadedFile::fake()->createWithContent(
                'laporan-pengganti.pdf',
                "%PDF-1.4\n% Laporan pengganti\n"
            ),
        ])
            ->assertSessionHas(
                'laporan_upload_success',
                'Laporan akhir berhasil diganti dan dikirim ke Admin UPT TIKP.'
            );

        $laporanBaru = DB::table('laporan_akhir')
            ->where('id_pengajuan', $this->applicationId)
            ->first();

        $this->assertSame(1, DB::table('laporan_akhir')->count());
        $this->assertSame('laporan-pengganti.pdf', $laporanBaru->nama_berkas);
        $this->assertNotSame($pathLama, $laporanBaru->file_path);
        Storage::disk('private')->assertMissing($pathLama);
        Storage::disk('private')->assertExists($laporanBaru->file_path);
    }

    public function test_report_cannot_be_replaced_after_scoring_has_started(): void
    {
        DB::table('laporan_akhir')->insert([
            'id_pengajuan' => $this->applicationId,
            'nama_berkas' => 'laporan-dinilai.pdf',
            'file_path' => 'laporan-akhir/1/laporan-dinilai.pdf',
            'ukuran_berkas' => 100,
            'tanggal_unggah' => now(),
        ]);
        DB::table('penilaian')->insert([
            'id_pengajuan' => $this->applicationId,
            'nilai_akhir' => 80,
            'predikat' => 'B (Baik)',
        ]);
        Storage::disk('private')->put(
            'laporan-akhir/1/laporan-dinilai.pdf',
            "%PDF-1.4\n% Laporan dinilai\n"
        );

        $this->get(route('peserta.surat-keterangan'))
            ->assertOk()
            ->assertDontSee('id="laporanAkhirForm"', false);

        $this->post(route('peserta.surat-keterangan.laporan'), [
            'file' => UploadedFile::fake()->createWithContent(
                'laporan-pengganti.pdf',
                "%PDF-1.4\n% Laporan pengganti\n"
            ),
        ])
            ->assertSessionHas(
                'error',
                'Laporan akhir tidak dapat diganti setelah penilaian dilakukan atau sertifikat diterbitkan.'
            );

        $this->assertDatabaseHas('laporan_akhir', [
            'id_pengajuan' => $this->applicationId,
            'file_path' => 'laporan-akhir/1/laporan-dinilai.pdf',
        ]);
        Storage::disk('private')->assertExists('laporan-akhir/1/laporan-dinilai.pdf');
    }

    public function test_failed_private_storage_writes_do_not_create_uploaded_records(): void
    {
        $disk = \Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('putFileAs')
            ->twice()
            ->andReturn(false);
        Storage::shouldReceive('disk')
            ->twice()
            ->with('private')
            ->andReturn($disk);

        $this->post(route('peserta.surat-keterangan.logbook'), [
            'file' => UploadedFile::fake()->createWithContent(
                'logbook-gagal.pdf',
                "%PDF-1.4\n% Logbook gagal\n"
            ),
        ])
            ->assertSessionHas(
                'logbook_upload_error',
                'Logbook gagal disimpan. File lama tetap tersedia; silakan coba kembali.'
            );

        $this->get(route('peserta.surat-keterangan'))
            ->assertOk()
            ->assertSee('Logbook gagal disimpan. File lama tetap tersedia; silakan coba kembali.')
            ->assertSee('Seret berkas ke sini atau pilih berkas')
            ->assertSee('id="logbookForm"', false)
            ->assertDontSee('Logbook Berhasil Diunggah');

        $this->post(route('peserta.surat-keterangan.laporan'), [
            'file' => UploadedFile::fake()->createWithContent(
                'laporan-gagal.pdf',
                "%PDF-1.4\n% Laporan gagal\n"
            ),
        ])
            ->assertSessionHas(
                'laporan_upload_error',
                'Laporan akhir gagal disimpan. File lama tetap tersedia; silakan coba kembali.'
            );

        $this->get(route('peserta.surat-keterangan'))
            ->assertOk()
            ->assertSee('Laporan akhir gagal disimpan. File lama tetap tersedia; silakan coba kembali.');

        $this->assertDatabaseCount('logbook', 0);
        $this->assertDatabaseCount('laporan_akhir', 0);
    }

    public function test_missing_file_after_storage_write_does_not_save_logbook_metadata(): void
    {
        $path = 'logbook/1/unwritten.pdf';
        $disk = \Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('putFileAs')
            ->once()
            ->andReturn($path);
        $disk->shouldReceive('exists')
            ->once()
            ->with($path)
            ->andReturn(false);
        $disk->shouldReceive('delete')
            ->once()
            ->with($path)
            ->andReturn(true);
        Storage::shouldReceive('disk')
            ->times(3)
            ->with('private')
            ->andReturn($disk);

        $this->post(route('peserta.surat-keterangan.logbook'), [
            'file' => UploadedFile::fake()->createWithContent(
                'logbook-tidak-tersimpan.pdf',
                "%PDF-1.4\n% Logbook gagal ditulis\n"
            ),
        ])
            ->assertSessionHas(
                'logbook_upload_error',
                'Logbook gagal disimpan. File lama tetap tersedia; silakan coba kembali.'
            );

        $this->assertDatabaseCount('logbook', 0);
    }

    public function test_uploaded_logbook_and_report_show_saved_details_and_private_pdf_previews(): void
    {
        $this->post(route('peserta.surat-keterangan.logbook'), [
            'file' => UploadedFile::fake()->createWithContent(
                'logbook-asli.pdf',
                "%PDF-1.4\n% Logbook asli\n"
            ),
        ])
            ->assertRedirect(route('peserta.surat-keterangan'))
            ->assertSessionHas('logbook_upload_success', 'Logbook berhasil diunggah.');

        $this->get(route('peserta.surat-keterangan'))
            ->assertOk()
            ->assertSee('Logbook berhasil diunggah.');

        $this->post(route('peserta.surat-keterangan.laporan'), [
            'file' => UploadedFile::fake()->createWithContent(
                'laporan-asli.pdf',
                "%PDF-1.4\n% Laporan asli\n"
            ),
        ])
            ->assertSessionHas(
                'laporan_upload_success',
                'Laporan akhir berhasil dikirim ke Admin UPT TIKP.'
            );

        $this->get(route('peserta.surat-keterangan'))
            ->assertOk()
            ->assertSee('Laporan akhir berhasil dikirim ke Admin UPT TIKP.');

        $logbook = DB::table('logbook')->where('id_pengajuan', $this->applicationId)->first();
        $laporan = DB::table('laporan_akhir')->where('id_pengajuan', $this->applicationId)->first();

        $this->assertSame('logbook-asli.pdf', $logbook->nama_berkas);
        $this->assertSame('laporan-asli.pdf', $laporan->nama_berkas);
        $this->assertGreaterThan(0, $logbook->ukuran_berkas);
        $this->assertGreaterThan(0, $laporan->ukuran_berkas);
        Storage::disk('private')->assertExists($logbook->file_path);
        Storage::disk('private')->assertExists($laporan->file_path);

        $response = $this->get(route('peserta.surat-keterangan'))
            ->assertOk()
            ->assertSee('Dokumen Berhasil Diunggah')
            ->assertSee('Logbook Berhasil Diunggah')
            ->assertSee('logbook-asli.pdf')
            ->assertSee('laporan-asli.pdf')
            ->assertDontSee('id="laporanSelectedFileCard"', false)
            ->assertSee('Ukuran:')
            ->assertSee('WIB')
            ->assertSee('Lihat Berkas')
            ->assertSee('Terunggah ✓')
            ->assertDontSee('Ganti File')
            ->assertDontSee('Simpan Logbook')
            ->assertDontSee('Unduh Logbook')
            ->assertDontSee('Unduh Laporan')
            ->assertSee(
                route('peserta.surat-keterangan.lihat', 'logbook').'?preview=1',
                false
            )
            ->assertSee(
                route('peserta.surat-keterangan.lihat', 'laporan-akhir').'?preview=1',
                false
            );

        $this->assertSame(
            2,
            substr_count($response->getContent(), 'document-box available uploaded')
        );
        $this->assertSame(2, substr_count($response->getContent(), 'Lihat Berkas'));

        $this->get(route('peserta.surat-keterangan.lihat', 'logbook').'?preview=1')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename=logbook-asli.pdf');

        $this->get(route('peserta.surat-keterangan.lihat', 'laporan-akhir').'?preview=1')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename=laporan-asli.pdf');

        $otherPeserta = new PesertaMagang;
        $otherPeserta->forceFill(['id_peserta' => 2]);
        $this->actingAs($otherPeserta, 'peserta')
            ->get(route('peserta.surat-keterangan.lihat', 'laporan-akhir').'?preview=1')
            ->assertNotFound();
    }

    public function test_document_records_with_missing_private_files_are_not_marked_as_uploaded(): void
    {
        DB::table('logbook')->insert([
            'id_pengajuan' => $this->applicationId,
            'nama_berkas' => 'logbook-hilang.pdf',
            'file_path' => 'logbook/1/missing.pdf',
            'ukuran_berkas' => 100,
            'tanggal_unggah' => now(),
        ]);
        DB::table('laporan_akhir')->insert([
            'id_pengajuan' => $this->applicationId,
            'nama_berkas' => 'laporan-hilang.pdf',
            'file_path' => 'laporan-akhir/1/missing.pdf',
            'ukuran_berkas' => 100,
            'tanggal_unggah' => now(),
        ]);

        $this->get(route('peserta.surat-keterangan'))
            ->assertOk()
            ->assertSee('File Tidak Tersedia')
            ->assertSee('logbook-hilang.pdf')
            ->assertSee('laporan-hilang.pdf')
            ->assertSee('Data unggahan ada, tetapi file tidak ditemukan di penyimpanan.')
            ->assertDontSee('Dokumen Berhasil Diunggah')
            ->assertDontSee(
                route('peserta.surat-keterangan.lihat', 'logbook').'?preview=1',
                false
            );
    }

    public function test_logbook_replacement_preserves_old_file_until_new_upload_succeeds(): void
    {
        $this->from(route('peserta.surat-keterangan'))
            ->post(route('peserta.surat-keterangan.logbook'), [
                'file' => UploadedFile::fake()->createWithContent(
                    'logbook-lama.pdf',
                    "%PDF-1.4\n% Logbook lama\n"
                ),
            ])
            ->assertSessionHas('logbook_upload_success');

        $logbookLama = DB::table('logbook')
            ->where('id_pengajuan', $this->applicationId)
            ->first();

        $this->upload('peserta.surat-keterangan.logbook', 5121)
            ->assertSessionHasErrorsIn('logbook', 'file');
        Storage::disk('private')->assertExists($logbookLama->file_path);

        $this->post(route('peserta.surat-keterangan.logbook'), [
            'file' => UploadedFile::fake()->createWithContent(
                'logbook-baru.pdf',
                "%PDF-1.4\n% Logbook baru\n"
            ),
        ])
            ->assertSessionHas('logbook_upload_success', 'Logbook berhasil diunggah.');

        $logbookBaru = DB::table('logbook')
            ->where('id_pengajuan', $this->applicationId)
            ->first();

        $this->assertSame(1, DB::table('logbook')->count());
        $this->assertSame('logbook-baru.pdf', $logbookBaru->nama_berkas);
        Storage::disk('private')->assertMissing($logbookLama->file_path);
        Storage::disk('private')->assertExists($logbookBaru->file_path);
    }

    public function test_upload_areas_have_the_expected_forms_and_controls(): void
    {
        $response = $this->get(route('peserta.surat-keterangan'))->assertOk();

        $response
            ->assertSee('id="logbookUploadArea"', false)
            ->assertSee('id="logbookSelectedFileCard"', false)
            ->assertSee('id="logbookPreviewSelected"', false)
            ->assertSee('aria-controls="logbookFile"', false)
            ->assertSee('URL.createObjectURL(file)', false)
            ->assertSee('URL.revokeObjectURL(previewUrl)', false)
            ->assertSee("'File dipilih'", false)
            ->assertSee('Unggah Logbook')
            ->assertSee('id="laporanUploadArea"', false)
            ->assertSee('id="laporanSelectedFileCard"', false)
            ->assertSee('id="laporanPreviewSelected"', false)
            ->assertSee('aria-controls="laporanFile"', false)
            ->assertSee("'File siap diunggah'", false)
            ->assertSee('Seret berkas ke sini atau pilih berkas')
            ->assertSee('Pilih Berkas')
            ->assertSee('Unggah Laporan Akhir')
            ->assertSee('Format PDF · Maksimal 5 MB')
            ->assertSee('id="submitLogbook" disabled', false)
            ->assertSee('id="submitLaporan" disabled', false)
            ->assertSee('id="logbookFile"', false)
            ->assertSee('id="laporanFile"', false)
            ->assertSee(
                'action="'.route('peserta.surat-keterangan.logbook').'"',
                false
            )
            ->assertSee(
                'action="'.route('peserta.surat-keterangan.laporan').'"',
                false
            )
            ->assertSee('method="POST" enctype="multipart/form-data"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('type="submit"', false);

        $this->assertLogbookAreaTargetsInput($response);
    }

    public function test_uploaded_logbook_shows_only_preview_and_completed_state(): void
    {
        DB::table('logbook')->insert([
            'id_pengajuan' => $this->applicationId,
            'nama_berkas' => 'logbook-lama.pdf',
            'file_path' => 'logbook/1/logbook-lama.pdf',
            'ukuran_berkas' => 100,
            'tanggal_unggah' => now(),
        ]);
        Storage::disk('private')->put('logbook/1/logbook-lama.pdf', "%PDF-1.4\n");

        $response = $this->get(route('peserta.surat-keterangan'))->assertOk();

        $response
            ->assertSee('Logbook Berhasil Diunggah')
            ->assertSee('logbook-lama.pdf')
            ->assertSee('Lihat Berkas')
            ->assertSee('Terunggah ✓')
            ->assertDontSee('id="logbookSelectedFileCard"', false)
            ->assertDontSee('id="logbookForm"', false)
            ->assertDontSee('Ganti File')
            ->assertDontSee('Unduh Logbook');
    }

    private function assertLogbookAreaTargetsInput(TestResponse $response): void
    {
        $html = $response->getContent();
        $areaPosition = strpos($html, '<div class="upload-drop" id="logbookUploadArea"');
        $this->assertNotFalse($areaPosition);

        $tagEnd = strpos($html, '>', $areaPosition);
        $this->assertNotFalse($tagEnd);
        $openingTag = substr($html, $areaPosition, $tagEnd - $areaPosition + 1);

        $this->assertStringContainsString('role="group"', $openingTag);
        $this->assertStringContainsString('aria-controls="logbookFile"', $openingTag);
    }

    public static function uploadEndpoints(): array
    {
        return [
            'logbook' => [
                'peserta.surat-keterangan.logbook',
                'logbook',
                'logbook',
                self::LOGBOOK_SIZE_ERROR,
            ],
            'laporan akhir' => [
                'peserta.surat-keterangan.laporan',
                'laporan_akhir',
                'laporan',
                self::REPORT_SIZE_ERROR,
            ],
        ];
    }

    public static function uploadEndpointsWithSuccessMessages(): array
    {
        return [
            'logbook' => [
                'peserta.surat-keterangan.logbook',
                'logbook',
                'logbook_upload_success',
                'Logbook berhasil diunggah.',
            ],
            'laporan akhir' => [
                'peserta.surat-keterangan.laporan',
                'laporan_akhir',
                'laporan_upload_success',
                'Laporan akhir berhasil dikirim ke Admin UPT TIKP.',
            ],
        ];
    }

    private function upload(string $routeName, int $sizeInKilobytes): TestResponse
    {
        return $this->post(route($routeName), [
            'file' => UploadedFile::fake()->create(
                'dokumen.pdf',
                $sizeInKilobytes,
                'application/pdf'
            ),
        ]);
    }
}
