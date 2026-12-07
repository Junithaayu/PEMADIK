<?php

namespace Tests\Feature;

use App\Models\PesertaMagang;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SuratKeteranganUploadLimitTest extends TestCase
{
    private const SIZE_ERROR = 'Ukuran file Surat Keterangan tidak boleh lebih dari 5 MB.';

    private const ALREADY_SENT_ERROR = 'Laporan akhir sudah berhasil dikirim dan sedang menunggu pemeriksaan Admin UPT TIKP.';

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
            'penilaian' => 'id_penilaian',
        ] as $tableName => $primaryKey) {
            Schema::create($tableName, function (Blueprint $table) use ($primaryKey) {
                $table->increments($primaryKey);
                $table->unsignedInteger('id_pengajuan')->unique();
            });
        }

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
        string $tableName
    ): void {
        $this->upload($routeName, 5121)
            ->assertSessionHasErrors([
                'file' => self::SIZE_ERROR,
            ]);

        $this->assertDatabaseCount($tableName, 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    #[DataProvider('uploadEndpointsWithSuccessMessages')]
    public function test_upload_accepts_a_file_exactly_5_mb(
        string $routeName,
        string $tableName,
        string $successMessage
    ): void {
        $this->upload($routeName, 5120)
            ->assertRedirect(route('peserta.surat-keterangan'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success', $successMessage);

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
            ->assertSee('Pilih file PDF laporan akhir dari perangkat Anda.');

        $this->upload('peserta.surat-keterangan.laporan', 1)
            ->assertSessionHas(
                'success',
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
            ->assertSee('id="pilihLaporan" disabled', false)
            ->assertSee('Laporan akhir dapat diunggah setelah peserta dinyatakan diterima.');

        $this->upload('peserta.surat-keterangan.laporan', 1)
            ->assertSessionHas(
                'error',
                'Laporan akhir hanya dapat diunggah oleh peserta yang diterima.'
            );

        $this->assertDatabaseCount('laporan_akhir', 0);
        $this->assertSame([], Storage::disk('private')->allFiles());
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
                'success',
                'Laporan akhir berhasil dikirim ke Admin UPT TIKP.'
            );
    }

    public function test_report_send_button_is_visible_disabled_without_file_and_resubmission_is_blocked(): void
    {
        $this->get(route('peserta.surat-keterangan'))
            ->assertOk()
            ->assertSee('Kirim')
            ->assertSee('id="laporanAkhirForm"', false)
            ->assertSee('id="submitLaporan" disabled', false)
            ->assertDontSee('Laporan Belum Dikirim');

        $this->upload('peserta.surat-keterangan.laporan', 1)
            ->assertSessionHas(
                'success',
                'Laporan akhir berhasil dikirim ke Admin UPT TIKP.'
            );

        $report = DB::table('laporan_akhir')
            ->where('id_pengajuan', $this->applicationId)
            ->first();

        $this->assertNotNull($report);

        $this->get(route('peserta.surat-keterangan'))
            ->assertOk()
            ->assertSee('Laporan Berhasil Dikirim')
            ->assertSee('Menunggu pemeriksaan Admin UPT TIKP')
            ->assertDontSee('id="laporanAkhirForm"', false);

        $storedFiles = Storage::disk('private')->allFiles();
        $this->upload('peserta.surat-keterangan.laporan', 1)
            ->assertSessionHas('error', self::ALREADY_SENT_ERROR);

        $this->assertDatabaseCount('laporan_akhir', 1);
        $this->assertSame($storedFiles, Storage::disk('private')->allFiles());
        Storage::disk('private')->assertExists($report->file_path);
    }

    public function test_upload_areas_are_keyboard_accessible_and_existing_buttons_remain_available(): void
    {
        $response = $this->get(route('peserta.surat-keterangan'))->assertOk();

        $response
            ->assertSee('id="logbookUploadArea"', false)
            ->assertSee('aria-controls="logbookFile"', false)
            ->assertSee('Unggah Logbook')
            ->assertSee('id="laporanUploadArea"', false)
            ->assertSee('aria-controls="laporanFile"', false)
            ->assertSee('Silakan Unggah Laporan Akhir')
            ->assertSee('Pilih / Ganti Logbook')
            ->assertSee('Pilih Laporan')
            ->assertSee('id="logbookFile"', false)
            ->assertSee('id="laporanFile"', false);

        $this->assertLogbookAreaTargetsInput($response, 'Unggah Logbook');
    }

    public function test_uploaded_logbook_area_remains_clickable_for_replacement(): void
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
            ->assertSee('id="logbookUploadArea"', false)
            ->assertSee('aria-controls="logbookFile"', false)
            ->assertSee('Logbook Sudah Diunggah')
            ->assertSee('Pilih / Ganti Logbook')
            ->assertSee('id="logbookFile"', false);

        $this->assertLogbookAreaTargetsInput($response, 'Logbook Sudah Diunggah');
    }

    private function assertLogbookAreaTargetsInput(TestResponse $response, string $state): void
    {
        $html = $response->getContent();
        $statePosition = strpos($html, '<div class="document-state">'.$state.'</div>');
        $this->assertNotFalse($statePosition);

        $areaPosition = strrpos(substr($html, 0, $statePosition), '<div class="document-box');
        $this->assertNotFalse($areaPosition);

        $tagEnd = strpos($html, '>', $areaPosition);
        $this->assertNotFalse($tagEnd);
        $openingTag = substr($html, $areaPosition, $tagEnd - $areaPosition + 1);

        $this->assertStringContainsString('id="logbookUploadArea"', $openingTag);
        $this->assertStringContainsString('aria-controls="logbookFile"', $openingTag);
        $this->assertStringContainsString('role="button"', $openingTag);
    }

    public static function uploadEndpoints(): array
    {
        return [
            'logbook' => ['peserta.surat-keterangan.logbook', 'logbook'],
            'laporan akhir' => ['peserta.surat-keterangan.laporan', 'laporan_akhir'],
        ];
    }

    public static function uploadEndpointsWithSuccessMessages(): array
    {
        return [
            'logbook' => [
                'peserta.surat-keterangan.logbook',
                'logbook',
                'Logbook rekap kegiatan berhasil diunggah.',
            ],
            'laporan akhir' => [
                'peserta.surat-keterangan.laporan',
                'laporan_akhir',
                'Laporan akhir berhasil dikirim ke Admin UPT TIKP.',
            ],
        ];
    }

    private function upload(string $routeName, int $sizeInKilobytes): TestResponse
    {
        return $this->from(route('peserta.surat-keterangan'))
            ->post(route($routeName), [
                'file' => UploadedFile::fake()->create(
                    'dokumen.pdf',
                    $sizeInKilobytes,
                    'application/pdf'
                ),
            ]);
    }
}
