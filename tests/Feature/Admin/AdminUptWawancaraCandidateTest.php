<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\AdminUptWawancaraController;
use App\Models\Petugas;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Tests\TestCase;

class AdminUptWawancaraCandidateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('jadwal_wawancara');
        Schema::dropIfExists('dokumen');
        Schema::dropIfExists('hasil_seleksi');
        Schema::dropIfExists('laporan_akhir');
        Schema::dropIfExists('sertifikat_magang');
        Schema::dropIfExists('surat_penerimaan');
        Schema::dropIfExists('pengajuan');
        Schema::dropIfExists('peserta_magang');
        Schema::dropIfExists('periode_penerimaan');
        Schema::dropIfExists('petugas');

        Schema::create('petugas', function (Blueprint $table) {
            $table->increments('id_petugas');
            $table->string('nama');
        });

        Schema::create('periode_penerimaan', function (Blueprint $table) {
            $table->increments('id_periode');
            $table->string('nama_periode');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
        });

        Schema::create('peserta_magang', function (Blueprint $table) {
            $table->increments('id_peserta');
            $table->string('nama');
            $table->string('jenjang_pendidikan')->nullable();
            $table->string('nama_instansi')->nullable();
        });

        Schema::create('pengajuan', function (Blueprint $table) {
            $table->increments('id_pengajuan');
            $table->unsignedInteger('id_peserta');
            $table->unsignedInteger('id_periode');
            $table->string('tujuan_magang');
            $table->string('status_pengajuan');
            $table->dateTime('tanggal_pengajuan');
        });

        Schema::create('dokumen', function (Blueprint $table) {
            $table->increments('id_dokumen');
            $table->unsignedInteger('id_pengajuan');
            $table->string('jenis_dokumen');
            $table->string('file_path')->nullable();
            $table->string('nama_berkas')->nullable();
            $table->dateTime('tanggal_unggah')->nullable();
        });

        Schema::create('hasil_seleksi', function (Blueprint $table) {
            $table->increments('id_hasil');
            $table->unsignedInteger('id_pengajuan');
            $table->string('keputusan_pimpinan');
        });

        Schema::create('surat_penerimaan', function (Blueprint $table) {
            $table->increments('id_surat');
            $table->unsignedInteger('id_pengajuan');
        });

        Schema::create('laporan_akhir', function (Blueprint $table) {
            $table->increments('id_laporan');
            $table->unsignedInteger('id_pengajuan');
        });

        Schema::create('sertifikat_magang', function (Blueprint $table) {
            $table->increments('id_sertifikat');
            $table->unsignedInteger('id_pengajuan');
        });

        Schema::create('jadwal_wawancara', function (Blueprint $table) {
            $table->increments('id_jadwal');
            $table->unsignedInteger('id_pengajuan');
            $table->unsignedInteger('id_petugas')->nullable();
            $table->string('status_pelaksanaan');
            $table->string('status_kehadiran')->nullable();
            $table->date('tanggal')->nullable();
            $table->time('waktu')->nullable();
            $table->text('catatan_instruksi')->nullable();
        });

        $this->seedPeriodsAndCandidates();
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('jadwal_wawancara');
        Schema::dropIfExists('dokumen');
        Schema::dropIfExists('hasil_seleksi');
        Schema::dropIfExists('laporan_akhir');
        Schema::dropIfExists('sertifikat_magang');
        Schema::dropIfExists('surat_penerimaan');
        Schema::dropIfExists('pengajuan');
        Schema::dropIfExists('peserta_magang');
        Schema::dropIfExists('periode_penerimaan');
        Schema::dropIfExists('petugas');

        parent::tearDown();
    }

    public function test_default_candidate_list_includes_verified_candidates_across_periods(): void
    {
        $view = $this->queryCandidates(['status' => 'MENUNGGU_JADWAL']);
        $candidates = $view->getData()['daftarPeserta']->getCollection();

        $this->assertSame(
            [10, 13],
            $candidates->pluck('id_pengajuan')->sort()->values()->all()
        );
        $this->assertSame(
            ['Ahmad Fauzan Abdillah', 'Jackson'],
            $candidates->pluck('peserta.nama')->sort()->values()->all()
        );
        $this->assertNull($view->getData()['periodeId']);
    }

    public function test_admin_can_still_filter_candidates_by_a_specific_period(): void
    {
        $view = $this->queryCandidates([
            'periode' => '3',
            'status' => 'MENUNGGU_JADWAL',
        ]);
        $candidates = $view->getData()['daftarPeserta']->getCollection();

        $this->assertSame([13], $candidates->pluck('id_pengajuan')->all());
        $this->assertSame(['Jackson'], $candidates->pluck('peserta.nama')->all());
        $this->assertSame('3', (string) $view->getData()['periodeId']);
    }

    public function test_candidate_avatars_link_to_upt_history_profiles_and_documents_are_not_shown_in_the_table(): void
    {
        Storage::fake('private');
        $path = 'dokumen-magang/10/cv.pdf';
        Storage::disk('private')->put($path, "%PDF-1.4\n% CV peserta\n");
        DB::table('dokumen')->insert([
            'id_dokumen' => 51,
            'id_pengajuan' => 10,
            'jenis_dokumen' => 'CV',
            'file_path' => $path,
            'nama_berkas' => 'CV peserta.pdf',
            'tanggal_unggah' => now(),
        ]);

        $admin = new Petugas;
        $admin->forceFill([
            'id_petugas' => 9,
            'nama' => 'Admin UPT',
            'role' => 'Admin UPT TIKP',
        ]);
        $this->actingAs($admin, 'petugas');

        $response = $this->get(route('admin-upt.wawancara'))
            ->assertOk()
            ->assertDontSee('Dokumen:')
            ->assertDontSee('CV');

        foreach ([10 => 'AF', 13 => 'J'] as $id => $initials) {
            $profileUrl = route('admin-upt.riwayat.profil', [
                'id' => $id,
                'from' => 'wawancara',
            ]);

            $this->assertMatchesRegularExpression(
                '~<a\s+class="candidate-avatar"\s+href="'.preg_quote($profileUrl, '~')
                    .'".*?>.*?'.preg_quote($initials, '~').'.*?</a>~s',
                $response->getContent()
            );
        }

        foreach ([
            10 => 'Ahmad Fauzan Abdillah',
            13 => 'Jackson',
        ] as $id => $participantName) {
            $this->get(route('admin-upt.riwayat.profil', [
                'id' => $id,
                'from' => 'wawancara',
            ]))
                ->assertOk()
                ->assertSee('Kembali ke Seleksi Wawancara')
                ->assertSee($participantName);
        }

        $this->assertStringNotContainsString(
            route('admin-upt.riwayat.dokumen', [
                'id' => 10,
                'jenis' => 'dokumen',
                'dokumen' => 51,
            ], false),
            $response->getContent()
        );
    }

    public function test_interview_detail_buttons_preview_each_private_document_from_its_own_application(): void
    {
        Storage::fake('private');
        $this->actingAs($this->adminUpt(), 'petugas');

        DB::table('petugas')->insert([
            'id_petugas' => 9,
            'nama' => 'Admin UPT',
        ]);
        DB::table('pengajuan')->where('id_pengajuan', 10)
            ->update(['status_pengajuan' => 'Wawancara']);
        DB::table('jadwal_wawancara')->insert([
            'id_jadwal' => 22,
            'id_pengajuan' => 10,
            'id_petugas' => 9,
            'status_pelaksanaan' => 'Dijadwalkan',
            'tanggal' => '2026-12-10',
            'waktu' => '09:00:00',
        ]);

        $documents = [
            ['id_dokumen' => 51, 'jenis_dokumen' => 'Surat Pengantar', 'file_path' => 'dokumen/10/surat.pdf'],
            ['id_dokumen' => 52, 'jenis_dokumen' => 'Proposal', 'file_path' => 'dokumen/10/proposal.pdf'],
            ['id_dokumen' => 53, 'jenis_dokumen' => 'CV', 'file_path' => 'dokumen/10/cv.pdf'],
            ['id_dokumen' => 54, 'jenis_dokumen' => 'Transkrip Nilai / Rapor', 'file_path' => 'dokumen/10/transkrip.pdf'],
        ];

        foreach ($documents as $document) {
            $content = "%PDF-1.4\n% {$document['jenis_dokumen']}\n";
            Storage::disk('private')->put($document['file_path'], $content);
            DB::table('dokumen')->insert($document + [
                'id_pengajuan' => 10,
                'tanggal_unggah' => now(),
            ]);
        }

        DB::table('dokumen')->insert([
            'id_dokumen' => 55,
            'id_pengajuan' => 13,
            'jenis_dokumen' => 'CV',
            'file_path' => 'dokumen/13/cv.pdf',
            'tanggal_unggah' => now(),
        ]);
        Storage::disk('private')->put('dokumen/13/cv.pdf', "%PDF-1.4\n% milik pengajuan 13\n");
        DB::table('dokumen')->insert([
            'id_dokumen' => 56,
            'id_pengajuan' => 10,
            'jenis_dokumen' => 'Dokumen Belum Tersedia',
            'file_path' => null,
            'tanggal_unggah' => null,
        ]);
        DB::table('dokumen')->insert([
            'id_dokumen' => 57,
            'id_pengajuan' => 10,
            'jenis_dokumen' => 'File Tidak Tersedia',
            'file_path' => 'dokumen/10/file-tidak-ada.pdf',
            'tanggal_unggah' => now(),
        ]);

        $detailResponse = $this->get(route('admin-upt.wawancara.detail', 10))
            ->assertOk()
            ->assertDontSee('Belum ada dokumen pada pengajuan ini.')
            ->assertSee('Belum tersedia')
            ->assertDontSee(route('admin-upt.riwayat.dokumen', [
                'id' => 10,
                'jenis' => 'dokumen',
                'dokumen' => 56,
            ]), false)
            ->assertDontSee(route('admin-upt.riwayat.dokumen', [
                'id' => 10,
                'jenis' => 'dokumen',
                'dokumen' => 57,
            ]), false);

        foreach ($documents as $document) {
            $url = route('admin-upt.riwayat.dokumen', [
                'id' => 10,
                'jenis' => 'dokumen',
                'dokumen' => $document['id_dokumen'],
            ]);
            $detailResponse->assertSee($url, false)
                ->assertSee('Buka Dokumen');

            $documentResponse = $this->get($url)
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf')
                ->assertStreamedContent("%PDF-1.4\n% {$document['jenis_dokumen']}\n");

            $this->assertStringStartsWith(
                'inline;',
                $documentResponse->headers->get('content-disposition')
            );
        }

        $this->get(route('admin-upt.riwayat.dokumen', [
            'id' => 10,
            'jenis' => 'dokumen',
            'dokumen' => 55,
        ]))->assertNotFound();
    }

    private function adminUpt(): Petugas
    {
        $admin = new Petugas;
        $admin->forceFill([
            'id_petugas' => 9,
            'nama' => 'Admin UPT',
            'role' => 'Admin UPT TIKP',
        ]);

        return $admin;
    }

    private function queryCandidates(array $query): View
    {
        $request = Request::create('/admin-upt/seleksi-wawancara', 'GET', $query);
        $this->app->instance('request', $request);

        return app(AdminUptWawancaraController::class)->index($request);
    }

    private function seedPeriodsAndCandidates(): void
    {
        DB::table('periode_penerimaan')->insert([
            [
                'id_periode' => 1,
                'nama_periode' => 'Januari–Juni 2027',
                'tanggal_mulai' => '2027-01-01',
                'tanggal_selesai' => '2027-06-30',
            ],
            [
                'id_periode' => 3,
                'nama_periode' => 'Juli–Desember 2026',
                'tanggal_mulai' => '2026-07-01',
                'tanggal_selesai' => '2026-12-31',
            ],
        ]);

        DB::table('peserta_magang')->insert([
            ['id_peserta' => 3, 'nama' => 'Ahmad Fauzan Abdillah', 'jenjang_pendidikan' => 'MAHASISWA'],
            ['id_peserta' => 6, 'nama' => 'Jackson', 'jenjang_pendidikan' => 'MAHASISWA'],
            ['id_peserta' => 8, 'nama' => 'Belum Terverifikasi', 'jenjang_pendidikan' => 'MAHASISWA'],
            ['id_peserta' => 9, 'nama' => 'Tujuan Lain', 'jenjang_pendidikan' => 'MAHASISWA'],
        ]);

        DB::table('pengajuan')->insert([
            [
                'id_pengajuan' => 10,
                'id_peserta' => 3,
                'id_periode' => 1,
                'tujuan_magang' => 'UPT TIKP',
                'status_pengajuan' => 'Terverifikasi',
                'tanggal_pengajuan' => '2026-12-01 02:13:35',
            ],
            [
                'id_pengajuan' => 13,
                'id_peserta' => 6,
                'id_periode' => 3,
                'tujuan_magang' => 'UPT TIKP',
                'status_pengajuan' => 'Terverifikasi',
                'tanggal_pengajuan' => '2026-12-02 17:01:53',
            ],
            [
                'id_pengajuan' => 15,
                'id_peserta' => 8,
                'id_periode' => 1,
                'tujuan_magang' => 'UPT TIKP',
                'status_pengajuan' => 'Diajukan',
                'tanggal_pengajuan' => '2026-12-02 17:01:53',
            ],
            [
                'id_pengajuan' => 16,
                'id_peserta' => 9,
                'id_periode' => 1,
                'tujuan_magang' => 'Dinas Pusat',
                'status_pengajuan' => 'Terverifikasi',
                'tanggal_pengajuan' => '2026-12-02 17:01:53',
            ],
        ]);
    }
}
