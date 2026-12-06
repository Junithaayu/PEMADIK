<?php

namespace Tests\Feature;

use App\Models\PesertaMagang;
use App\Models\Petugas;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AdminUptRiwayatProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'sertifikat_magang',
            'laporan_akhir',
            'surat_penerimaan',
            'penilaian',
            'dokumen',
            'hasil_seleksi',
            'pengajuan',
            'periode_penerimaan',
            'peserta_magang',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('peserta_magang', function (Blueprint $table) {
            $table->increments('id_peserta');
            $table->string('nama');
            $table->string('nik')->nullable();
            $table->string('email')->nullable();
            $table->string('no_telepon')->nullable();
            $table->string('nama_instansi')->nullable();
            $table->string('jenjang_pendidikan')->nullable();
            $table->string('nomor_induk')->nullable();
            $table->string('jurusan')->nullable();
            $table->string('alamat')->nullable();
            $table->string('kelurahan')->nullable();
            $table->string('kecamatan')->nullable();
            $table->string('kabupaten_kota')->nullable();
            $table->string('provinsi')->nullable();
        });

        Schema::create('periode_penerimaan', function (Blueprint $table) {
            $table->increments('id_periode');
            $table->string('nama_periode');
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
        });

        Schema::create('pengajuan', function (Blueprint $table) {
            $table->increments('id_pengajuan');
            $table->unsignedInteger('id_peserta');
            $table->unsignedInteger('id_periode')->nullable();
            $table->string('tujuan_magang');
            $table->string('sub_unit_penempatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->dateTime('tanggal_pengajuan')->nullable();
            $table->string('status_pengajuan')->nullable();
        });

        Schema::create('hasil_seleksi', function (Blueprint $table) {
            $table->increments('id_hasil');
            $table->unsignedInteger('id_pengajuan');
            $table->string('keputusan_pimpinan');
            $table->string('status')->nullable();
            $table->date('tanggal_penetapan')->nullable();
        });

        Schema::create('penilaian', function (Blueprint $table) {
            $table->increments('id_penilaian');
            $table->unsignedInteger('id_pengajuan');
            $table->unsignedInteger('id_petugas_input')->nullable();
            $table->decimal('nilai_akhir', 5, 2)->nullable();
            $table->string('predikat')->nullable();
            $table->text('catatan_penilai')->nullable();
            $table->dateTime('tanggal_input')->nullable();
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
            $table->string('file_path')->nullable();
            $table->string('nama_berkas')->nullable();
        });

        Schema::create('laporan_akhir', function (Blueprint $table) {
            $table->increments('id_laporan');
            $table->unsignedInteger('id_pengajuan');
            $table->string('nama_berkas')->nullable();
            $table->string('file_path')->nullable();
            $table->unsignedInteger('ukuran_berkas')->nullable();
            $table->dateTime('tanggal_unggah')->nullable();
        });

        Schema::create('sertifikat_magang', function (Blueprint $table) {
            $table->increments('id_sertifikat');
            $table->unsignedInteger('id_pengajuan');
            $table->string('nomor_sertifikat')->nullable();
            $table->date('tanggal_terbit')->nullable();
            $table->string('file_path')->nullable();
        });
    }

    protected function tearDown(): void
    {
        foreach ([
            'sertifikat_magang',
            'laporan_akhir',
            'surat_penerimaan',
            'penilaian',
            'dokumen',
            'hasil_seleksi',
            'pengajuan',
            'periode_penerimaan',
            'peserta_magang',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_riwayat_links_to_profile_with_selected_application_data_and_documents(): void
    {
        $this->authenticateAdminUpt();
        $this->seedAcceptedApplication();
        DB::table('peserta_magang')->insert([
            'id_peserta' => 13,
            'nama' => 'Peserta Kedua',
            'nik' => '2234567890123456',
            'email' => 'peserta.kedua@example.test',
            'no_telepon' => '08123456780',
            'nama_instansi' => 'Sekolah Contoh',
            'jenjang_pendidikan' => 'SMK',
            'jurusan' => 'Rekayasa Perangkat Lunak',
        ]);
        DB::table('pengajuan')->insert([
            'id_pengajuan' => 42,
            'id_peserta' => 13,
            'id_periode' => 4,
            'tujuan_magang' => 'UPT TIKP',
            'status_pengajuan' => 'Diterima',
        ]);
        DB::table('hasil_seleksi')->insert([
            'id_hasil' => 2,
            'id_pengajuan' => 42,
            'keputusan_pimpinan' => 'Disetujui / ACC',
            'status' => 'Diterima',
        ]);
        DB::table('surat_penerimaan')->insert([
            'id_surat' => 62,
            'id_pengajuan' => 42,
            'nomor_surat' => '002/UPT/2026',
            'tanggal_terbit' => '2026-01-06',
            'file_path' => 'surat/surat-kedua.pdf',
            'nama_berkas' => 'Surat Penerimaan Kedua.pdf',
        ]);

        Storage::fake('private');
        Storage::fake('public');
        Storage::disk('private')->put('laporan/laporan.pdf', "%PDF-1.4\n% Laporan\n");
        Storage::disk('public')->put('surat/surat.pdf', "%PDF-1.4\n% Surat\n");
        Storage::disk('public')->put('sertifikat/sertifikat.pdf', "%PDF-1.4\n% Sertifikat\n");

        $uploadedDocuments = [
            [
                'id_dokumen' => 51,
                'jenis_dokumen' => 'CV',
                'file_path' => 'dokumen/cv.pdf',
                'nama_berkas' => 'CV Peserta.pdf',
            ],
            [
                'id_dokumen' => 52,
                'jenis_dokumen' => 'Surat Pengantar',
                'file_path' => 'dokumen/surat-pengantar.pdf',
                'nama_berkas' => 'Surat Pengantar.pdf',
            ],
            [
                'id_dokumen' => 53,
                'jenis_dokumen' => 'Proposal',
                'file_path' => 'dokumen/proposal.pdf',
                'nama_berkas' => 'Proposal.pdf',
            ],
            [
                'id_dokumen' => 54,
                'jenis_dokumen' => 'Transkrip Nilai / Rapor',
                'file_path' => 'dokumen/transkrip.pdf',
                'nama_berkas' => 'Transkrip Nilai.pdf',
            ],
        ];

        foreach ($uploadedDocuments as $document) {
            Storage::disk('private')->put(
                $document['file_path'],
                "%PDF-1.4\n% {$document['jenis_dokumen']}\n"
            );
        }

        DB::table('dokumen')->insert(array_map(function ($document) {
            return $document + [
                'id_pengajuan' => 41,
                'tanggal_unggah' => '2026-01-03 10:00:00',
            ];
        }, $uploadedDocuments));
        DB::table('surat_penerimaan')->insert([
            'id_surat' => 61,
            'id_pengajuan' => 41,
            'nomor_surat' => '001/UPT/2026',
            'tanggal_terbit' => '2026-01-05',
            'file_path' => 'surat/surat.pdf',
            'nama_berkas' => 'Surat Penerimaan.pdf',
        ]);
        DB::table('laporan_akhir')->insert([
            'id_laporan' => 71,
            'id_pengajuan' => 41,
            'nama_berkas' => 'Laporan Akhir.pdf',
            'file_path' => 'laporan/laporan.pdf',
            'tanggal_unggah' => '2026-12-30 10:00:00',
        ]);
        DB::table('sertifikat_magang')->insert([
            'id_sertifikat' => 81,
            'id_pengajuan' => 41,
            'nomor_sertifikat' => 'SERT/001/2026',
            'tanggal_terbit' => '2026-07-01',
            'file_path' => 'sertifikat/sertifikat.pdf',
        ]);

        $historyResponse = $this->get(route('admin-upt.riwayat'))
            ->assertOk()
            ->assertSee(route('admin-upt.riwayat.profil', 41, false), false);
        $this->assertMatchesRegularExpression(
            '~<a href="'.preg_quote(route('admin-upt.riwayat.profil', 41, false), '~')
                .'"[^>]*class="person-avatar"[^>]*>\\s*PU\\s*</a>~',
            $historyResponse->getContent()
        );
        $this->assertMatchesRegularExpression(
            '~<a href="'.preg_quote(route('admin-upt.riwayat.profil', 42, false), '~')
                .'"[^>]*class="person-avatar"[^>]*>\\s*PK\\s*</a>~',
            $historyResponse->getContent()
        );
        $historyResponse->assertDontSee('Profil Peserta')
            ->assertSee('Lihat Dokumen');

        $profileResponse = $this->get(route('admin-upt.riwayat.profil', 41));

        $profileResponse
            ->assertOk()
            ->assertSee('Profil Peserta')
            ->assertSee('Peserta UPT')
            ->assertSee('Periode magang')
            ->assertSee('Teknologi Informasi')
            ->assertSee('1 Desember 2026')
            ->assertSee('31 Januari 2027')
            ->assertSee('30 Desember 2026')
            ->assertSee('5 Januari 2026')
            ->assertSee('CV Peserta.pdf')
            ->assertSee('Surat Pengantar.pdf')
            ->assertSee('Proposal.pdf')
            ->assertSee('Transkrip Nilai.pdf')
            ->assertSee('001/UPT/2026')
            ->assertSee('Laporan Akhir.pdf')
            ->assertSee('SERT/001/2026')
            ->assertSee(route('admin-upt.riwayat', [], false), false);
        $this->assertMatchesRegularExpression(
            '/\.back-link\s*\{[^}]*align-items:\s*center;[^}]*white-space:\s*nowrap;/s',
            $profileResponse->getContent()
        );

        $this->get(route('admin-upt.riwayat.profil', 42))
            ->assertOk()
            ->assertSee('Peserta Kedua')
            ->assertDontSee('Peserta UPT');

        foreach ($uploadedDocuments as $document) {
            $url = route('admin-upt.riwayat.dokumen', [
                'id' => 41,
                'jenis' => 'dokumen',
                'dokumen' => $document['id_dokumen'],
            ]);

            $this->get($url)->assertOk()
                ->assertHeader('content-type', 'application/pdf');

            $profileResponse->assertSee(route('admin-upt.riwayat.dokumen', [
                'id' => 41,
                'jenis' => 'dokumen',
                'dokumen' => $document['id_dokumen'],
            ], false), false);
        }

        foreach ([
            ['jenis' => 'laporan-akhir', 'dokumen' => 71],
            ['jenis' => 'sertifikat', 'dokumen' => 81],
        ] as $file) {
            $this->get(route('admin-upt.riwayat.dokumen', [
                'id' => 41,
                'jenis' => $file['jenis'],
                'dokumen' => $file['dokumen'],
            ]))->assertOk()
                ->assertHeader('content-type', 'application/pdf');

            $profileResponse->assertSee(route('admin-upt.riwayat.dokumen', [
                'id' => 41,
                'jenis' => $file['jenis'],
                'dokumen' => $file['dokumen'],
            ], false), false);
        }

        $this->get(route('admin-upt.surat-penerimaan.file', 61))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $profileResponse->assertSee(route('admin-upt.surat-penerimaan.file', 61, false), false);
    }

    public function test_profile_and_document_routes_cannot_access_other_or_non_archive_applications(): void
    {
        $this->authenticateAdminUpt();
        $this->seedAcceptedApplication();
        DB::table('pengajuan')->insert([
            'id_pengajuan' => 42,
            'id_peserta' => 12,
            'id_periode' => 4,
            'tujuan_magang' => 'Dinas Pusat',
            'status_pengajuan' => 'Diterima',
        ]);
        DB::table('hasil_seleksi')->insert([
            'id_hasil' => 2,
            'id_pengajuan' => 42,
            'keputusan_pimpinan' => 'Disetujui / ACC',
            'status' => 'Diterima',
        ]);
        DB::table('dokumen')->insert([
            'id_dokumen' => 52,
            'id_pengajuan' => 42,
            'jenis_dokumen' => 'CV',
            'file_path' => 'dokumen/cv-luar-upt.pdf',
        ]);

        $this->get(route('admin-upt.riwayat.profil', 42))
            ->assertNotFound();

        $this->get(route('admin-upt.riwayat.dokumen', [
            'id' => 41,
            'jenis' => 'dokumen',
            'dokumen' => 52,
        ]))->assertNotFound();
    }

    public function test_admin_upt_can_preview_a_submitted_report_only_for_its_accepted_application(): void
    {
        $this->authenticateAdminUpt();
        $this->seedAcceptedApplication();

        Storage::fake('private');
        $reportPath = 'laporan-akhir/41/laporan.pdf';
        Storage::disk('private')->put($reportPath, "%PDF-1.4\n% Laporan peserta\n");

        DB::table('laporan_akhir')->insert([
            'id_laporan' => 72,
            'id_pengajuan' => 41,
            'nama_berkas' => 'Laporan Akhir.pdf',
            'file_path' => $reportPath,
            'tanggal_unggah' => '2026-07-01 10:00:00',
        ]);

        $this->get(route('admin-upt.sertifikat'))
            ->assertOk()
            ->assertSee(route('admin-upt.sertifikat.laporan', 41, false), false)
            ->assertSee('Lihat Laporan');

        $response = $this->get(route('admin-upt.sertifikat.laporan', 41));
        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith(
            'inline;',
            $response->headers->get('content-disposition')
        );

        DB::table('pengajuan')->insert([
            'id_pengajuan' => 42,
            'id_peserta' => 13,
            'id_periode' => 4,
            'tujuan_magang' => 'Dinas Pusat',
            'status_pengajuan' => 'Diterima',
        ]);
        DB::table('hasil_seleksi')->insert([
            'id_hasil' => 2,
            'id_pengajuan' => 42,
            'keputusan_pimpinan' => 'Disetujui / ACC',
            'status' => 'Diterima',
        ]);
        DB::table('laporan_akhir')->insert([
            'id_laporan' => 73,
            'id_pengajuan' => 42,
            'nama_berkas' => 'Laporan di luar UPT.pdf',
            'file_path' => $reportPath,
            'tanggal_unggah' => '2026-07-01 10:00:00',
        ]);

        $this->get(route('admin-upt.sertifikat.laporan', 42))
            ->assertNotFound();
    }

    public function test_participant_report_submission_is_available_to_admin_upt_for_review(): void
    {
        $this->seedAcceptedApplication();
        DB::table('pengajuan')
            ->where('id_pengajuan', 41)
            ->update(['tanggal_selesai' => now()->subDay()->toDateString()]);

        Storage::fake('private');
        $peserta = new PesertaMagang;
        $peserta->forceFill(['id_peserta' => 12]);

        $this->actingAs($peserta, 'peserta')
            ->from(route('peserta.surat-keterangan'))
            ->post(route('peserta.surat-keterangan.laporan'), [
                'file' => UploadedFile::fake()->create(
                    'Laporan Akhir.pdf',
                    1,
                    'application/pdf'
                ),
            ])
            ->assertRedirect(route('peserta.surat-keterangan'))
            ->assertSessionHas(
                'success',
                'Laporan akhir berhasil dikirim ke Admin UPT TIKP.'
            );

        $report = DB::table('laporan_akhir')
            ->where('id_pengajuan', 41)
            ->first();

        $this->assertNotNull($report);
        Storage::disk('private')->assertExists($report->file_path);

        $this->authenticateAdminUpt();
        $this->get(route('admin-upt.sertifikat'))
            ->assertOk()
            ->assertSee(route('admin-upt.sertifikat.laporan', 41, false), false)
            ->assertSee('Lihat Laporan');

        $this->get(route('admin-upt.sertifikat.laporan', 41))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_upt_history_export_is_a_formatted_workbook_with_all_archive_columns(): void
    {
        $this->authenticateAdminUpt();
        $this->seedAcceptedApplication();

        DB::table('surat_penerimaan')->insert([
            'id_surat' => 81,
            'id_pengajuan' => 41,
            'nomor_surat' => '001/UPT-TIKP/2026',
            'tanggal_terbit' => '2026-12-05',
            'file_path' => 'surat/41.pdf',
            'nama_berkas' => 'Surat Penerimaan.pdf',
        ]);

        $this->get(route('admin-upt.riwayat'))
            ->assertOk()
            ->assertSee('Ekspor Ringkasan (Excel)')
            ->assertSee(route('admin-upt.riwayat.export'), false);

        $response = $this->get(route('admin-upt.riwayat.export', [
            'periode' => 4,
        ]))->assertOk();

        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('content-type')
        );
        $file = $response->baseResponse->getFile();
        $this->assertNotNull($file);

        $workbook = IOFactory::load($file->getPathname());
        $sheet = $workbook->getActiveSheet();

        $this->assertSame('RIWAYAT DOKUMEN MAGANG UPT TIKP', $sheet->getCell('A1')->getValue());
        $this->assertSame('Nama Kandidat', $sheet->getCell('C6')->getValue());
        $this->assertSame(41, $sheet->getCell('B7')->getValue());
        $this->assertSame('Peserta UPT', $sheet->getCell('C7')->getValue());
        $this->assertSame('Surat Penerimaan Magang', $sheet->getCell('H7')->getValue());
        $this->assertSame('001/UPT-TIKP/2026', $sheet->getCell('I7')->getValue());
        $this->assertSame('05 Des 2026', $sheet->getCell('J7')->getValue());
        $this->assertSame('A6:K7', $sheet->getAutoFilter()->getRange());
        $this->assertSame('A7', $sheet->getFreezePane());
        $this->assertSame('2F75B5', $sheet->getStyle('A6')->getFill()->getStartColor()->getRGB());
        $this->assertTrue($sheet->getStyle('A6')->getFont()->getBold());

        $workbook->disconnectWorksheets();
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

    private function seedAcceptedApplication(): void
    {
        DB::table('peserta_magang')->insert([
            'id_peserta' => 12,
            'nama' => 'Peserta UPT',
            'nik' => '1234567890123456',
            'email' => 'peserta@example.test',
            'no_telepon' => '08123456789',
            'nama_instansi' => 'Universitas Contoh',
            'jenjang_pendidikan' => 'MAHASISWA',
            'nomor_induk' => 'NIM-01',
            'jurusan' => 'Informatika',
            'alamat' => 'Jl. Contoh',
        ]);
        DB::table('periode_penerimaan')->insert([
            'id_periode' => 4,
            'nama_periode' => 'Periode Desember 2026–Januari 2027',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
        ]);
        DB::table('pengajuan')->insert([
            'id_pengajuan' => 41,
            'id_peserta' => 12,
            'id_periode' => 4,
            'tujuan_magang' => 'UPT TIKP',
            'sub_unit_penempatan' => 'Teknologi Informasi',
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2027-01-31',
            'tanggal_pengajuan' => '2025-12-01 10:00:00',
            'status_pengajuan' => 'Diterima',
        ]);
        DB::table('hasil_seleksi')->insert([
            'id_hasil' => 1,
            'id_pengajuan' => 41,
            'keputusan_pimpinan' => 'Disetujui / ACC',
            'status' => 'Diterima',
            'tanggal_penetapan' => '2026-01-04',
        ]);
    }
}
