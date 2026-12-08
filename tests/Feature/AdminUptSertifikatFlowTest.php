<?php

namespace Tests\Feature;

use App\Models\Petugas;
use App\Models\PesertaMagang;
use App\Mail\SertifikatMagangDiterbitkan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminUptSertifikatFlowTest extends TestCase
{
    private const APPLICATION_ID = 41;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'sertifikat_magang',
            'notifikasi',
            'penilaian',
            'logbook',
            'laporan_akhir',
            'hasil_seleksi',
            'pengajuan',
            'peserta_magang',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('peserta_magang', function (Blueprint $table) {
            $table->increments('id_peserta');
            $table->string('nama');
            $table->string('nama_instansi')->nullable();
            $table->string('email')->nullable();
        });

        Schema::create('pengajuan', function (Blueprint $table) {
            $table->increments('id_pengajuan');
            $table->unsignedInteger('id_peserta');
            $table->string('tujuan_magang');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
        });

        Schema::create('hasil_seleksi', function (Blueprint $table) {
            $table->increments('id_hasil');
            $table->unsignedInteger('id_pengajuan')->unique();
            $table->string('status');
            $table->string('keputusan_pimpinan');
        });

        Schema::create('laporan_akhir', function (Blueprint $table) {
            $table->increments('id_laporan');
            $table->unsignedInteger('id_pengajuan')->unique();
            $table->string('nama_berkas');
            $table->string('file_path');
            $table->unsignedInteger('ukuran_berkas')->nullable();
            $table->dateTime('tanggal_unggah');
        });

        Schema::create('logbook', function (Blueprint $table) {
            $table->increments('id_logbook');
            $table->unsignedInteger('id_pengajuan')->unique();
            $table->string('nama_berkas');
            $table->string('file_path');
            $table->unsignedInteger('ukuran_berkas')->nullable();
            $table->dateTime('tanggal_unggah');
        });

        Schema::create('penilaian', function (Blueprint $table) {
            $table->increments('id_penilaian');
            $table->unsignedInteger('id_pengajuan')->unique();
            $table->unsignedInteger('id_petugas_input');
            $table->decimal('nilai_akhir', 5, 2);
            $table->string('predikat');
            $table->text('catatan_penilai')->nullable();
            $table->dateTime('tanggal_input');
        });

        Schema::create('sertifikat_magang', function (Blueprint $table) {
            $table->increments('id_sertifikat');
            $table->unsignedInteger('id_pengajuan')->unique();
            $table->string('nomor_sertifikat');
            $table->date('tanggal_terbit');
            $table->string('pejabat_penandatangan');
            $table->unsignedInteger('id_petugas_unggah');
            $table->string('file_path');
            $table->unsignedInteger('ukuran_berkas')->nullable();
            $table->dateTime('tanggal_unggah')->nullable();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->increments('id_notifikasi');
            $table->unsignedInteger('id_pengajuan')->nullable();
            $table->unsignedInteger('id_peserta')->nullable();
            $table->unsignedInteger('id_petugas')->nullable();
            $table->string('email_tujuan');
            $table->string('jenis_notifikasi');
            $table->text('isi_pesan')->nullable();
            $table->dateTime('tanggal_kirim')->nullable();
            $table->string('status_kirim')->nullable();
        });

        DB::table('peserta_magang')->insert([
            'id_peserta' => 12,
            'nama' => 'Peserta UPT',
            'nama_instansi' => 'Universitas Contoh',
            'email' => 'peserta@example.test',
        ]);
        DB::table('pengajuan')->insert([
            'id_pengajuan' => self::APPLICATION_ID,
            'id_peserta' => 12,
            'tujuan_magang' => 'UPT TIKP',
            'tanggal_mulai' => '2026-12-07',
            'tanggal_selesai' => '2027-02-08',
        ]);
        DB::table('hasil_seleksi')->insert([
            'id_pengajuan' => self::APPLICATION_ID,
            'status' => 'Diterima',
            'keputusan_pimpinan' => 'Disetujui / ACC',
        ]);
        DB::table('laporan_akhir')->insert([
            'id_pengajuan' => self::APPLICATION_ID,
            'nama_berkas' => 'Laporan Akhir.pdf',
            'file_path' => 'laporan-akhir/41/laporan.pdf',
            'ukuran_berkas' => 100,
            'tanggal_unggah' => now(),
        ]);

        Storage::fake('private');
        Storage::disk('private')->put('laporan-akhir/41/laporan.pdf', "%PDF-1.4\n");
    }

    protected function tearDown(): void
    {
        foreach ([
            'sertifikat_magang',
            'notifikasi',
            'penilaian',
            'logbook',
            'laporan_akhir',
            'hasil_seleksi',
            'pengajuan',
            'peserta_magang',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_admin_upt_can_open_management_and_issue_certificate_for_application_id(): void
    {
        $this->authenticateAdminUpt();

        $this->get(route('admin-upt.sertifikat.kelola', self::APPLICATION_ID))
            ->assertOk()
            ->assertSee('Peserta UPT')
            ->assertSee('value="Agus Hariyono, S.Pd., M.Pd."', false)
            ->assertSee('07 Des 2026 – 08 Feb 2027 (2 bulan)')
            ->assertSee(route('admin-upt.sertifikat.terbitkan', self::APPLICATION_ID, false), false)
            ->assertSee(route('admin-upt.sertifikat.nilai', self::APPLICATION_ID, false), false)
            ->assertSee('class="button button-primary publish" type="submit" disabled', false)
            ->assertSee('Opsional');

        $this->post(route('admin-upt.sertifikat.nilai', self::APPLICATION_ID), [
            'nilai_akhir' => 92.5,
            'predikat' => 'A (Sangat Baik)',
            'catatan_penilai' => 'Pekerjaan tersusun dengan baik.',
        ])->assertRedirect(route('admin-upt.sertifikat.kelola', self::APPLICATION_ID));

        $this->get(route('admin-upt.sertifikat.kelola', self::APPLICATION_ID))
            ->assertOk()
            ->assertDontSee('class="button button-primary publish" type="submit" disabled', false);

        $this->assertDatabaseHas('penilaian', [
            'id_pengajuan' => self::APPLICATION_ID,
            'nilai_akhir' => 92.5,
            'predikat' => 'A (Sangat Baik)',
            'id_petugas_input' => 9,
        ]);

        $this->post(route('admin-upt.sertifikat.terbitkan', self::APPLICATION_ID), [
            'nomor_sertifikat' => 'SERT/001/2026',
            'tanggal_terbit' => '2026-12-07',
            'pejabat_penandatangan' => 'Agus Hariyono, S.Pd., M.Pd.',
            'file_sertifikat' => UploadedFile::fake()->createWithContent(
                'sertifikat.pdf',
                "%PDF-1.4\n% Sertifikat peserta\n"
            ),
        ])->assertRedirect(route('admin-upt.sertifikat'))
            ->assertSessionHas('success', 'Sertifikat berhasil diterbitkan.');

        $sertifikat = DB::table('sertifikat_magang')
            ->where('id_pengajuan', self::APPLICATION_ID)
            ->first();

        $this->assertNotNull($sertifikat);
        $this->assertSame('SERT/001/2026', $sertifikat->nomor_sertifikat);
        $this->assertSame('Agus Hariyono, S.Pd., M.Pd.', $sertifikat->pejabat_penandatangan);
        $this->assertSame(9, (int) $sertifikat->id_petugas_unggah);
        Storage::disk('private')->assertExists($sertifikat->file_path);
        $this->assertStringStartsWith(
            '%PDF-1.4',
            Storage::disk('private')->get($sertifikat->file_path)
        );

        $this->get(route('admin-upt.sertifikat.lihat', self::APPLICATION_ID))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_certificate_cannot_be_issued_until_final_score_is_saved(): void
    {
        $this->authenticateAdminUpt();

        $this->post(route('admin-upt.sertifikat.terbitkan', self::APPLICATION_ID), [
            'nomor_sertifikat' => 'SERT/001/2026',
            'tanggal_terbit' => '2026-12-07',
            'pejabat_penandatangan' => 'Kepala UPT TIKP',
            'file_sertifikat' => UploadedFile::fake()->createWithContent(
                'sertifikat.pdf',
                "%PDF-1.4\n% Sertifikat peserta\n"
            ),
        ])->assertSessionHasErrors('nilai_akhir');

        $this->assertDatabaseCount('sertifikat_magang', 0);
        $this->assertSame(
            ['laporan-akhir/41/laporan.pdf'],
            Storage::disk('private')->allFiles()
        );
    }

    public function test_final_score_must_be_within_range_and_use_an_existing_predicate(): void
    {
        $this->authenticateAdminUpt();

        $this->from(route('admin-upt.sertifikat.kelola', self::APPLICATION_ID))
            ->post(route('admin-upt.sertifikat.nilai', self::APPLICATION_ID), [
                'nilai_akhir' => 101,
                'predikat' => 'A (Sangat Baik)',
            ])
            ->assertSessionHasErrors('nilai_akhir');

        $this->from(route('admin-upt.sertifikat.kelola', self::APPLICATION_ID))
            ->post(route('admin-upt.sertifikat.nilai', self::APPLICATION_ID), [
                'nilai_akhir' => -1,
                'predikat' => 'D (Kurang)',
            ])
            ->assertSessionHasErrors('nilai_akhir');

        $this->from(route('admin-upt.sertifikat.kelola', self::APPLICATION_ID))
            ->post(route('admin-upt.sertifikat.nilai', self::APPLICATION_ID), [
                'nilai_akhir' => 80,
                'predikat' => 'Unggul',
            ])
            ->assertSessionHasErrors('predikat');

        $this->assertDatabaseCount('penilaian', 0);

        $this->post(route('admin-upt.sertifikat.nilai', self::APPLICATION_ID), [
            'nilai_akhir' => 0,
            'predikat' => 'D (Kurang)',
        ])->assertRedirect(route('admin-upt.sertifikat.kelola', self::APPLICATION_ID));

        $this->post(route('admin-upt.sertifikat.nilai', self::APPLICATION_ID), [
            'nilai_akhir' => 100,
            'predikat' => 'B (Baik)',
        ])->assertRedirect(route('admin-upt.sertifikat.kelola', self::APPLICATION_ID));

        $this->assertDatabaseHas('penilaian', [
            'id_pengajuan' => self::APPLICATION_ID,
            'nilai_akhir' => 100,
            'predikat' => 'B (Baik)',
        ]);
    }

    public function test_admin_upt_can_view_and_download_the_uploaded_logbook(): void
    {
        $this->authenticateAdminUpt();
        DB::table('logbook')->insert([
            'id_pengajuan' => self::APPLICATION_ID,
            'nama_berkas' => 'Logbook Peserta.pdf',
            'file_path' => 'logbook/41/logbook.pdf',
            'ukuran_berkas' => 100,
            'tanggal_unggah' => now(),
        ]);
        Storage::disk('private')->put('logbook/41/logbook.pdf', "%PDF-1.4\n");

        $this->get(route('admin-upt.sertifikat.dokumen', [
            self::APPLICATION_ID,
            'logbook',
            'lihat',
        ]))->assertOk()->assertHeader('content-type', 'application/pdf');

        $this->get(route('admin-upt.sertifikat.dokumen', [
            self::APPLICATION_ID,
            'logbook',
            'unduh',
        ]))->assertOk()->assertHeader('content-disposition', 'attachment; filename="Logbook Peserta.pdf"');
    }

    public function test_certificate_notification_is_sent_and_recorded_when_requested(): void
    {
        Mail::fake();
        $this->authenticateAdminUpt();
        $this->post(route('admin-upt.sertifikat.nilai', self::APPLICATION_ID), [
            'nilai_akhir' => 88,
            'predikat' => 'B (Baik)',
        ]);

        $this->post(route('admin-upt.sertifikat.terbitkan', self::APPLICATION_ID), [
            'nomor_sertifikat' => 'SERT/001/2026',
            'tanggal_terbit' => '2026-12-07',
            'pejabat_penandatangan' => 'Kepala UPT TIKP',
            'file_sertifikat' => UploadedFile::fake()->createWithContent(
                'sertifikat.pdf',
                "%PDF-1.4\n% Sertifikat peserta\n"
            ),
            'kirim_notifikasi' => '1',
        ])->assertRedirect(route('admin-upt.sertifikat'));

        Mail::assertSent(
            SertifikatMagangDiterbitkan::class,
            function (SertifikatMagangDiterbitkan $mail): bool {
                $url = route(
                    'peserta.surat-penerimaan.file',
                    self::APPLICATION_ID
                );

                $this->assertSame($url, $mail->urlSuratPenerimaan);
                $this->assertStringContainsString(
                    'href="'.$url.'"',
                    $mail->render()
                );
                $this->assertStringContainsString(
                    'Buka Surat Penerimaan (PDF)',
                    $mail->render()
                );

                return true;
            }
        );
        $this->assertDatabaseHas('notifikasi', [
            'id_pengajuan' => self::APPLICATION_ID,
            'email_tujuan' => 'peserta@example.test',
            'jenis_notifikasi' => 'Sertifikat Tersedia',
            'status_kirim' => 'Terkirim',
        ]);
    }

    public function test_participant_can_preview_issued_certificate_from_own_portal(): void
    {
        $participant = new PesertaMagang;
        $participant->id_peserta = 12;
        $this->actingAs($participant, 'peserta');

        DB::table('sertifikat_magang')->insert([
            'id_pengajuan' => self::APPLICATION_ID,
            'nomor_sertifikat' => 'SERT/001/2026',
            'tanggal_terbit' => '2026-12-07',
            'pejabat_penandatangan' => 'Kepala UPT TIKP',
            'id_petugas_unggah' => 9,
            'file_path' => 'sertifikat-magang/41/sertifikat.pdf',
            'ukuran_berkas' => 100,
            'tanggal_unggah' => now(),
        ]);
        Storage::disk('private')->put('sertifikat-magang/41/sertifikat.pdf', "%PDF-1.4\n");

        $this->get(route('peserta.surat-keterangan.lihat', 'sertifikat').'?preview=1')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'inline; filename=sertifikat.pdf');

        $this->get(route('peserta.surat-keterangan.lihat', 'sertifikat'))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=sertifikat.pdf');
    }

    public function test_certificate_routes_are_restricted_to_admin_upt(): void
    {
        $adminPusat = new Petugas;
        $adminPusat->id_petugas = 8;
        $adminPusat->role = 'Admin Pusat';
        $this->actingAs($adminPusat, 'petugas');

        $this->get(route('admin-upt.sertifikat.kelola', self::APPLICATION_ID))
            ->assertForbidden();
    }

    public function test_certificate_management_requires_an_accepted_upt_application_with_a_report(): void
    {
        $this->authenticateAdminUpt();

        $this->get(route('admin-upt.sertifikat.kelola', 999))
            ->assertNotFound();

        DB::table('laporan_akhir')
            ->where('id_pengajuan', self::APPLICATION_ID)
            ->delete();

        $this->get(route('admin-upt.sertifikat.kelola', self::APPLICATION_ID))
            ->assertNotFound();

        $this->post(route('admin-upt.sertifikat.terbitkan', self::APPLICATION_ID), [
            'nomor_sertifikat' => 'SERT/001/2026',
            'tanggal_terbit' => '2026-12-07',
            'pejabat_penandatangan' => 'Kepala UPT TIKP',
            'file_sertifikat' => UploadedFile::fake()->createWithContent(
                'sertifikat.pdf',
                "%PDF-1.4\n"
            ),
        ])->assertNotFound();

        DB::table('laporan_akhir')->insert([
            'id_pengajuan' => self::APPLICATION_ID,
            'nama_berkas' => 'Laporan Akhir.pdf',
            'file_path' => 'laporan-akhir/41/laporan.pdf',
            'ukuran_berkas' => 100,
            'tanggal_unggah' => now(),
        ]);

        DB::table('hasil_seleksi')
            ->where('id_pengajuan', self::APPLICATION_ID)
            ->update(['status' => 'Ditolak']);

        $this->post(route('admin-upt.sertifikat.terbitkan', self::APPLICATION_ID), [
            'nomor_sertifikat' => 'SERT/001/2026',
            'tanggal_terbit' => '2026-12-07',
            'pejabat_penandatangan' => 'Kepala UPT TIKP',
            'file_sertifikat' => UploadedFile::fake()->createWithContent(
                'sertifikat.pdf',
                "%PDF-1.4\n"
            ),
        ])->assertNotFound();

        $this->assertDatabaseCount('sertifikat_magang', 0);
    }

    public function test_certificate_upload_validates_pdf_and_five_megabyte_limit(): void
    {
        $this->authenticateAdminUpt();
        $this->post(route('admin-upt.sertifikat.nilai', self::APPLICATION_ID), [
            'nilai_akhir' => 80,
            'predikat' => 'B (Baik)',
        ]);

        $validData = [
            'nomor_sertifikat' => 'SERT/001/2026',
            'tanggal_terbit' => '2026-12-07',
            'pejabat_penandatangan' => 'Kepala UPT TIKP',
        ];

        $this->from(route('admin-upt.sertifikat.kelola', self::APPLICATION_ID))
            ->post(route('admin-upt.sertifikat.terbitkan', self::APPLICATION_ID), $validData + [
                'file_sertifikat' => UploadedFile::fake()->create('sertifikat.txt', 1, 'text/plain'),
            ])
            ->assertSessionHasErrors('file_sertifikat');

        $this->from(route('admin-upt.sertifikat.kelola', self::APPLICATION_ID))
            ->post(route('admin-upt.sertifikat.terbitkan', self::APPLICATION_ID), $validData + [
                'file_sertifikat' => UploadedFile::fake()->create('sertifikat.pdf', 5121, 'application/pdf'),
            ])
            ->assertSessionHasErrors('file_sertifikat');

        $this->assertDatabaseCount('sertifikat_magang', 0);
        $this->assertSame(
            ['laporan-akhir/41/laporan.pdf'],
            Storage::disk('private')->allFiles()
        );
    }

    public function test_certificate_cannot_be_issued_more_than_once(): void
    {
        $this->authenticateAdminUpt();
        $this->post(route('admin-upt.sertifikat.nilai', self::APPLICATION_ID), [
            'nilai_akhir' => 80,
            'predikat' => 'B (Baik)',
        ]);
        DB::table('sertifikat_magang')->insert([
            'id_pengajuan' => self::APPLICATION_ID,
            'nomor_sertifikat' => 'SERT/001/2026',
            'tanggal_terbit' => '2026-12-07',
            'pejabat_penandatangan' => 'Kepala UPT TIKP',
            'id_petugas_unggah' => 9,
            'file_path' => 'sertifikat-magang/41/existing.pdf',
            'ukuran_berkas' => 100,
            'tanggal_unggah' => now(),
        ]);
        Storage::disk('private')->put('sertifikat-magang/41/existing.pdf', "%PDF-1.4\n");

        $this->post(route('admin-upt.sertifikat.terbitkan', self::APPLICATION_ID), [
            'nomor_sertifikat' => 'SERT/002/2026',
            'tanggal_terbit' => '2026-12-08',
            'pejabat_penandatangan' => 'Kepala UPT TIKP',
            'file_sertifikat' => UploadedFile::fake()->createWithContent(
                'sertifikat-baru.pdf',
                "%PDF-1.4\n"
            ),
        ])->assertSessionHasErrors('file_sertifikat');

        $this->assertDatabaseCount('sertifikat_magang', 1);
        $this->assertSame(
            ['laporan-akhir/41/laporan.pdf', 'sertifikat-magang/41/existing.pdf'],
            Storage::disk('private')->allFiles()
        );
    }

    private function authenticateAdminUpt(): void
    {
        $admin = new Petugas;
        $admin->id_petugas = 9;
        $admin->role = 'Admin UPT TIKP';
        $admin->nama = 'Admin Contoh';
        $admin->unit_kerja = 'UPT TIKP';

        $this->actingAs($admin, 'petugas');
    }
}
