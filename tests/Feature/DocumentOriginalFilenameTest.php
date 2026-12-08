<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminUptSuratPenerimaanController;
use App\Mail\SuratPenerimaanDiterbitkan;
use App\Models\PesertaMagang;
use App\Models\Petugas;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentOriginalFilenameTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('surat_penerimaan');
        Schema::dropIfExists('hasil_seleksi');
        Schema::dropIfExists('jadwal_wawancara');
        Schema::dropIfExists('dokumen');
        Schema::dropIfExists('pengajuan');
        Schema::dropIfExists('peserta_magang');

        Schema::create('pengajuan', function (Blueprint $table) {
            $table->increments('id_pengajuan');
            $table->unsignedInteger('id_peserta')->nullable();
            $table->string('tujuan_magang')->nullable();
            $table->string('status_pengajuan')->nullable();
        });

        Schema::create('peserta_magang', function (Blueprint $table) {
            $table->increments('id_peserta');
            $table->string('nama');
            $table->string('email');
        });

        Schema::create('dokumen', function (Blueprint $table) {
            $table->increments('id_dokumen');
            $table->unsignedInteger('id_pengajuan');
            $table->string('jenis_dokumen');
            $table->string('file_path');
            $table->string('nama_berkas')->nullable();
            $table->dateTime('tanggal_unggah')->nullable();
        });

        Schema::create('surat_penerimaan', function (Blueprint $table) {
            $table->increments('id_surat');
            $table->unsignedInteger('id_pengajuan');
            $table->string('nomor_surat')->nullable();
            $table->date('tanggal_terbit')->nullable();
            $table->string('pejabat_penandatangan')->nullable();
            $table->unsignedInteger('id_petugas_unggah')->nullable();
            $table->string('file_path');
            $table->string('nama_berkas')->nullable();
            $table->dateTime('tanggal_unggah')->nullable();
        });

        Schema::create('hasil_seleksi', function (Blueprint $table) {
            $table->increments('id_hasil');
            $table->unsignedInteger('id_pengajuan')->unique();
            $table->unsignedInteger('id_petugas_input');
            $table->string('keputusan_pimpinan');
            $table->string('status');
            $table->date('tanggal_penetapan');
        });

        Schema::create('jadwal_wawancara', function (Blueprint $table) {
            $table->increments('id_jadwal');
            $table->unsignedInteger('id_pengajuan');
            $table->string('status_pelaksanaan');
            $table->string('status_kehadiran')->nullable();
            $table->date('tanggal')->nullable();
            $table->time('waktu')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('surat_penerimaan');
        Schema::dropIfExists('hasil_seleksi');
        Schema::dropIfExists('jadwal_wawancara');
        Schema::dropIfExists('dokumen');
        Schema::dropIfExists('pengajuan');
        Schema::dropIfExists('peserta_magang');

        parent::tearDown();
    }

    public function test_uploaded_participant_document_keeps_its_original_download_name(): void
    {
        Storage::fake('private');
        DB::table('pengajuan')->insert([
            'id_pengajuan' => 11,
            'id_peserta' => 7,
            'tujuan_magang' => 'UPT TIKP',
        ]);

        $peserta = new PesertaMagang;
        $peserta->id_peserta = 7;
        $this->actingAs($peserta, 'peserta');

        $this->post(route('peserta.dokumen.store'), [
            'jenis_dokumen' => 'CV',
            'file' => UploadedFile::fake()->createWithContent(
                'CV Asli.pdf',
                "%PDF-1.4\n% Test PDF\n"
            ),
        ])->assertRedirect(route('peserta.dokumen.index'));

        $dokumen = DB::table('dokumen')->first();
        $this->assertSame('CV Asli.pdf', $dokumen->nama_berkas);
        $this->assertStringContainsString('dokumen-magang/11/', $dokumen->file_path);
        $this->assertNotSame('CV Asli.pdf', basename($dokumen->file_path));
        Storage::disk('private')->assertExists($dokumen->file_path);

        $response = $this->get(route('peserta.dokumen.lihat', $dokumen->id_dokumen));
        $response->assertOk();
        $this->assertStringContainsString(
            'CV Asli.pdf',
            $response->headers->get('Content-Disposition')
        );
    }

    public function test_oversized_proposal_reports_its_limit_and_keeps_the_existing_document(): void
    {
        Storage::fake('private');
        DB::table('pengajuan')->insert([
            'id_pengajuan' => 12,
            'id_peserta' => 7,
            'tujuan_magang' => 'UPT TIKP',
            'status_pengajuan' => 'Diajukan',
        ]);

        $oldPath = 'dokumen-magang/12/proposal-lama.pdf';
        Storage::disk('private')->put($oldPath, "%PDF-1.4\n% existing proposal\n");
        DB::table('dokumen')->insert([
            'id_dokumen' => 7,
            'id_pengajuan' => 12,
            'jenis_dokumen' => 'Proposal',
            'file_path' => $oldPath,
            'nama_berkas' => 'Proposal lama.pdf',
        ]);

        $peserta = new PesertaMagang;
        $peserta->id_peserta = 7;
        $pesanUkuran = 'Ukuran file melebihi batas maksimal 5 MB. Silakan pilih file dengan ukuran lebih kecil.';

        $halamanDokumen = $this->actingAs($peserta, 'peserta')
            ->followingRedirects()
            ->from(route('peserta.dokumen.index'))
            ->post(route('peserta.dokumen.store'), [
                'jenis_dokumen' => 'Proposal',
                'file' => UploadedFile::fake()->create(
                    'proposal-besar.pdf',
                    5121,
                    'application/pdf'
                ),
            ])
            ->assertOk()
            ->assertSeeText($pesanUkuran);
        $this->assertStringContainsString('color: #dc2626;', $halamanDokumen->getContent());
        $this->assertMatchesRegularExpression(
            '~<div class="doc-error" data-error>.*?'.preg_quote($pesanUkuran, '~').'.*?</div>~s',
            $halamanDokumen->getContent()
        );

        $this->assertSame(
            $oldPath,
            DB::table('dokumen')->where('id_dokumen', 7)->value('file_path')
        );
        Storage::disk('private')->assertExists($oldPath);
        $this->assertSame([$oldPath], Storage::disk('private')->allFiles('dokumen-magang/12'));
    }

    public function test_oversized_non_proposal_document_reports_the_two_megabyte_limit_without_saving(): void
    {
        Storage::fake('private');
        DB::table('pengajuan')->insert([
            'id_pengajuan' => 13,
            'id_peserta' => 7,
            'tujuan_magang' => 'UPT TIKP',
            'status_pengajuan' => 'Diajukan',
        ]);

        $peserta = new PesertaMagang;
        $peserta->id_peserta = 7;
        $pesanUkuran = 'Ukuran file melebihi batas maksimal 2 MB. Silakan pilih file dengan ukuran lebih kecil.';

        $this->actingAs($peserta, 'peserta');

        foreach (['Surat Pengantar', 'CV', 'Transkrip Nilai / Rapor'] as $jenisDokumen) {
            $halamanDokumen = $this->followingRedirects()
                ->from(route('peserta.dokumen.index'))
                ->post(route('peserta.dokumen.store'), [
                    'jenis_dokumen' => $jenisDokumen,
                    'file' => UploadedFile::fake()->create(
                        'dokumen-besar.pdf',
                        2049,
                        'application/pdf'
                    ),
                ])
                ->assertOk()
                ->assertSeeText($pesanUkuran);
            $this->assertMatchesRegularExpression(
                '~<div class="doc-error" data-error>.*?'.preg_quote($pesanUkuran, '~').'.*?</div>~s',
                $halamanDokumen->getContent()
            );
        }

        $this->assertSame(0, DB::table('dokumen')->count());
        $this->assertSame([], Storage::disk('private')->allFiles());
    }

    public function test_admin_surat_preview_uses_original_name_and_old_records_fall_back_to_storage_name(): void
    {
        Storage::fake('public');
        DB::table('pengajuan')->insert([
            'id_pengajuan' => 21,
            'tujuan_magang' => 'UPT TIKP',
        ]);

        $path = 'surat-penerimaan/unique-file-name.pdf';
        Storage::disk('public')->put($path, "%PDF-1.4\n% Test PDF\n");
        DB::table('surat_penerimaan')->insert([
            'id_surat' => 4,
            'id_pengajuan' => 21,
            'file_path' => $path,
            'nama_berkas' => 'Surat Penerimaan Resmi.pdf',
        ]);

        $response = app(AdminUptSuratPenerimaanController::class)->lihatFile(4);
        $this->assertStringContainsString(
            'Surat Penerimaan Resmi.pdf',
            $response->headers->get('Content-Disposition')
        );

        DB::table('surat_penerimaan')->where('id_surat', 4)->update([
            'nama_berkas' => null,
        ]);
        $fallbackResponse = app(AdminUptSuratPenerimaanController::class)->lihatFile(4);

        $this->assertStringContainsString(
            'unique-file-name.pdf',
            $fallbackResponse->headers->get('Content-Disposition')
        );
    }

    public function test_participant_can_download_only_their_own_published_acceptance_letter(): void
    {
        Storage::fake('public');

        DB::table('peserta_magang')->insert([
            ['id_peserta' => 7, 'nama' => 'Peserta Satu', 'email' => 'satu@example.test'],
            ['id_peserta' => 8, 'nama' => 'Peserta Dua', 'email' => 'dua@example.test'],
        ]);
        DB::table('pengajuan')->insert([
            ['id_pengajuan' => 31, 'id_peserta' => 7, 'tujuan_magang' => 'UPT TIKP'],
            ['id_pengajuan' => 32, 'id_peserta' => 8, 'tujuan_magang' => 'UPT TIKP'],
        ]);

        $path = 'surat-penerimaan/peserta-satu.pdf';
        Storage::disk('public')->put($path, "%PDF-1.4\n% Test PDF\n");
        DB::table('surat_penerimaan')->insert([
            'id_surat' => 10,
            'id_pengajuan' => 31,
            'file_path' => $path,
            'nama_berkas' => 'Surat Peserta Satu.pdf',
        ]);

        $pesertaSatu = new PesertaMagang;
        $pesertaSatu->id_peserta = 7;
        $this->actingAs($pesertaSatu, 'peserta')
            ->get(route('peserta.surat-keterangan.lihat', 'surat-penerimaan'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename="Surat Peserta Satu.pdf"');

        $pesertaDua = new PesertaMagang;
        $pesertaDua->id_peserta = 8;
        $this->actingAs($pesertaDua, 'peserta')
            ->get(route('peserta.surat-keterangan.lihat', 'surat-penerimaan'))
            ->assertRedirect(route('peserta.surat-keterangan'))
            ->assertSessionHas('error');
    }

    public function test_email_link_streams_the_published_letter_for_the_selected_application_inline_only_to_its_participant(): void
    {
        Storage::fake('public');

        DB::table('peserta_magang')->insert([
            ['id_peserta' => 7, 'nama' => 'Peserta Satu', 'email' => 'satu@example.test'],
            ['id_peserta' => 8, 'nama' => 'Peserta Dua', 'email' => 'dua@example.test'],
        ]);
        DB::table('pengajuan')->insert([
            ['id_pengajuan' => 31, 'id_peserta' => 7, 'tujuan_magang' => 'UPT TIKP'],
            ['id_pengajuan' => 32, 'id_peserta' => 8, 'tujuan_magang' => 'UPT TIKP'],
            ['id_pengajuan' => 33, 'id_peserta' => 7, 'tujuan_magang' => 'UPT TIKP'],
        ]);

        $path = 'surat-penerimaan/peserta-satu.pdf';
        Storage::disk('public')->put($path, "%PDF-1.4\n% Test PDF\n");
        DB::table('surat_penerimaan')->insert([
            'id_surat' => 10,
            'id_pengajuan' => 31,
            'file_path' => $path,
            'nama_berkas' => 'Surat Peserta Satu.pdf',
        ]);

        $this->get(route('peserta.surat-penerimaan.file', 31))
            ->assertRedirect(route('login'));

        $pesertaSatu = new PesertaMagang;
        $pesertaSatu->id_peserta = 7;
        $this->actingAs($pesertaSatu, 'peserta')
            ->get(route('peserta.surat-penerimaan.file', 31))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename="Surat Peserta Satu.pdf"')
            ->assertStreamedContent("%PDF-1.4\n% Test PDF\n");

        $pesertaDua = new PesertaMagang;
        $pesertaDua->id_peserta = 8;
        $this->actingAs($pesertaDua, 'peserta')
            ->get(route('peserta.surat-penerimaan.file', 31))
            ->assertNotFound();
    }

    public function test_publishing_surat_penerimaan_saves_the_uploaded_original_name(): void
    {
        Storage::fake('public');
        Mail::fake();

        DB::table('peserta_magang')->insert([
            'id_peserta' => 8,
            'nama' => 'Peserta Uji',
            'email' => 'peserta@example.test',
        ]);
        DB::table('pengajuan')->insert([
            'id_pengajuan' => 22,
            'id_peserta' => 8,
            'tujuan_magang' => 'UPT TIKP',
            'status_pengajuan' => 'Menunggu',
        ]);
        DB::table('jadwal_wawancara')->insert([
            'id_jadwal' => 2,
            'id_pengajuan' => 22,
            'status_pelaksanaan' => 'Dijadwalkan',
        ]);

        $admin = new Petugas;
        $admin->id_petugas = 9;
        $this->actingAs($admin, 'petugas');

        $request = Request::create('/admin-upt/surat-penerimaan/22/kelola', 'POST', [
            'kandidat_layak' => '1',
            'nomor_surat' => '001/UPT/2026',
            'tanggal_terbit' => '2026-12-03',
            'pejabat_penandatangan' => 'Kepala UPT',
            'kirim_notifikasi' => '1',
        ], [], [
            'file_surat' => UploadedFile::fake()->createWithContent(
                'Surat Penerimaan Resmi.pdf',
                "%PDF-1.4\n% Test PDF\n"
            ),
        ]);

        app(AdminUptSuratPenerimaanController::class)->store($request, 22);

        $surat = DB::table('surat_penerimaan')->first();
        $this->assertSame('Surat Penerimaan Resmi.pdf', $surat->nama_berkas);
        $this->assertStringContainsString('surat-penerimaan/', $surat->file_path);
        $this->assertNotSame('Surat Penerimaan Resmi.pdf', basename($surat->file_path));
        Storage::disk('public')->assertExists($surat->file_path);
        Mail::assertSent(SuratPenerimaanDiterbitkan::class, function (SuratPenerimaanDiterbitkan $mail) {
            $this->assertTrue($mail->hasTo('peserta@example.test'));
            $this->assertSame(route('peserta.surat-penerimaan.file', 22), $mail->urlSurat);
            $this->assertStringContainsString('Peserta Uji', $mail->render());

            return $mail->urlSurat === route('peserta.surat-penerimaan.file', 22);
        });
    }

    public function test_admin_can_retry_notification_for_existing_receipt_without_creating_another_receipt(): void
    {
        Storage::fake('public');
        Mail::fake();
        $this->createIssuedReceiptFixture();

        $admin = new Petugas;
        $admin->id_petugas = 9;
        $admin->role = 'Admin UPT TIKP';

        $this->actingAs($admin, 'petugas');

        $this->get(route('admin-upt.surat-penerimaan.create', 22))
            ->assertOk()
            ->assertSee('Kirim Ulang Email Notifikasi')
            ->assertSee(
                route('admin-upt.surat-penerimaan.kirim-ulang-notifikasi', 22),
                false
            );

        $this->post(route('admin-upt.surat-penerimaan.kirim-ulang-notifikasi', 22))
            ->assertRedirect(route('admin-upt.surat-penerimaan.create', 22))
            ->assertSessionHas(
                'success',
                'Email notifikasi Surat Penerimaan berhasil dikirim ulang ke peserta.'
            );

        Mail::assertSent(SuratPenerimaanDiterbitkan::class, function (SuratPenerimaanDiterbitkan $mail) {
            $this->assertTrue($mail->hasTo('peserta@example.test'));
            $this->assertSame('001/UPT/2026', $mail->nomorSurat);
            $this->assertSame('03-12-2026', $mail->tanggalTerbit);

            $isiEmail = $mail->render();
            $this->assertStringContainsString('Peserta Uji', $isiEmail);
            $this->assertStringContainsString('001/UPT/2026', $isiEmail);
            $this->assertStringContainsString(
                route('peserta.surat-penerimaan.file', 22),
                $isiEmail
            );

            return true;
        });

        $this->assertDatabaseCount('surat_penerimaan', 1);
        $this->assertDatabaseHas('pengajuan', [
            'id_pengajuan' => 22,
            'status_pengajuan' => 'Diterima',
        ]);
    }

    public function test_failed_retry_keeps_receipt_and_does_not_log_mail_credentials(): void
    {
        Storage::fake('public');
        $this->createIssuedReceiptFixture();

        $mailer = \Mockery::mock();
        $mailer->shouldReceive('to')
            ->once()
            ->with('peserta@example.test')
            ->andReturnSelf();
        $mailer->shouldReceive('send')
            ->once()
            ->andThrow(new \RuntimeException(
                'Connection failed for smtp://user:private-password@smtp.example.test'
            ));

        Mail::shouldReceive('mailer')
            ->once()
            ->with('smtp')
            ->andReturn($mailer);
        Log::shouldReceive('error')
            ->once()
            ->withArgs(function (string $message, array $context): bool {
                $logged = json_encode($context);

                return str_contains($message, 'gagal dikirim')
                    && ! str_contains($logged, 'private-password')
                    && ! str_contains($logged, 'peserta@example.test');
            });

        $admin = new Petugas;
        $admin->id_petugas = 9;
        $admin->role = 'Admin UPT TIKP';

        $this->actingAs($admin, 'petugas')
            ->post(route('admin-upt.surat-penerimaan.kirim-ulang-notifikasi', 22))
            ->assertRedirect(route('admin-upt.surat-penerimaan.create', 22))
            ->assertSessionHas(
                'warning',
                'Pengiriman ulang email gagal. Surat tetap diterbitkan dan status peserta tetap Diterima. Periksa konfigurasi SMTP atau alamat email peserta, lalu coba lagi.'
            );

        $this->assertDatabaseCount('surat_penerimaan', 1);
        $this->assertDatabaseHas('pengajuan', [
            'id_pengajuan' => 22,
            'status_pengajuan' => 'Diterima',
        ]);
        Storage::disk('public')->assertExists('surat-penerimaan/surat-peserta.pdf');
    }

    public function test_smtp_failure_during_publication_keeps_the_issued_receipt_and_accepted_status(): void
    {
        Storage::fake('public');
        DB::table('peserta_magang')->insert([
            'id_peserta' => 8,
            'nama' => 'Peserta Uji',
            'email' => 'peserta@example.test',
        ]);
        DB::table('pengajuan')->insert([
            'id_pengajuan' => 22,
            'id_peserta' => 8,
            'tujuan_magang' => 'UPT TIKP',
            'status_pengajuan' => 'Menunggu',
        ]);
        DB::table('jadwal_wawancara')->insert([
            'id_jadwal' => 2,
            'id_pengajuan' => 22,
            'status_pelaksanaan' => 'Dijadwalkan',
        ]);

        $mailer = \Mockery::mock();
        $mailer->shouldReceive('to')
            ->once()
            ->with('peserta@example.test')
            ->andReturnSelf();
        $mailer->shouldReceive('send')
            ->once()
            ->andThrow(new \RuntimeException('SMTP host unavailable'));
        Mail::shouldReceive('mailer')
            ->once()
            ->with('smtp')
            ->andReturn($mailer);

        $admin = new Petugas;
        $admin->id_petugas = 9;
        $this->actingAs($admin, 'petugas');

        $request = Request::create('/admin-upt/surat-penerimaan/22/kelola', 'POST', [
            'kandidat_layak' => '1',
            'nomor_surat' => '001/UPT/2026',
            'tanggal_terbit' => '2026-12-03',
            'pejabat_penandatangan' => 'Kepala UPT',
            'kirim_notifikasi' => '1',
        ], [], [
            'file_surat' => UploadedFile::fake()->createWithContent(
                'Surat Penerimaan Resmi.pdf',
                "%PDF-1.4\n% Test PDF\n"
            ),
        ]);

        $response = app(AdminUptSuratPenerimaanController::class)->store($request, 22);

        $this->assertSame(
            'Surat Penerimaan berhasil diterbitkan dan status peserta tetap Diterima, tetapi email notifikasi gagal dikirim. Periksa konfigurasi SMTP atau alamat email peserta; surat tidak perlu diterbitkan ulang.',
            session('warning')
        );
        $this->assertNull(session('success'));
        $this->assertSame(1, DB::table('surat_penerimaan')->count());
        $this->assertDatabaseHas('pengajuan', [
            'id_pengajuan' => 22,
            'status_pengajuan' => 'Diterima',
        ]);
        Storage::disk('public')->assertExists(
            DB::table('surat_penerimaan')->value('file_path')
        );
        $this->assertSame(302, $response->getStatusCode());
    }

    private function createIssuedReceiptFixture(): void
    {
        DB::table('peserta_magang')->insert([
            'id_peserta' => 8,
            'nama' => 'Peserta Uji',
            'email' => 'peserta@example.test',
        ]);
        DB::table('pengajuan')->insert([
            'id_pengajuan' => 22,
            'id_peserta' => 8,
            'tujuan_magang' => 'UPT TIKP',
            'status_pengajuan' => 'Diterima',
        ]);
        DB::table('hasil_seleksi')->insert([
            'id_pengajuan' => 22,
            'id_petugas_input' => 9,
            'keputusan_pimpinan' => 'Disetujui / ACC',
            'status' => 'Diterima',
            'tanggal_penetapan' => '2026-12-03',
        ]);
        DB::table('surat_penerimaan')->insert([
            'id_pengajuan' => 22,
            'nomor_surat' => '001/UPT/2026',
            'tanggal_terbit' => '2026-12-03',
            'pejabat_penandatangan' => 'Kepala UPT',
            'id_petugas_unggah' => 9,
            'file_path' => 'surat-penerimaan/surat-peserta.pdf',
            'nama_berkas' => 'Surat Penerimaan Resmi.pdf',
            'tanggal_unggah' => now(),
        ]);
        Storage::disk('public')->put(
            'surat-penerimaan/surat-peserta.pdf',
            "%PDF-1.4\n"
        );
    }
}
