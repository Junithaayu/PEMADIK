<?php

namespace Tests\Feature\Admin;

use App\Models\Petugas;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AdminPusatRiwayatTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['hasil_seleksi', 'dokumen', 'pengajuan', 'periode_penerimaan', 'peserta_magang'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('peserta_magang', function (Blueprint $table) {
            $table->increments('id_peserta');
            $table->string('nama');
            $table->string('nama_instansi')->nullable();
            $table->string('jenjang_pendidikan')->nullable();
            $table->string('jurusan')->nullable();
        });

        Schema::create('periode_penerimaan', function (Blueprint $table) {
            $table->increments('id_periode');
            $table->string('nama_periode');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
        });

        Schema::create('pengajuan', function (Blueprint $table) {
            $table->increments('id_pengajuan');
            $table->unsignedInteger('id_peserta');
            $table->unsignedInteger('id_periode');
            $table->string('tujuan_magang');
            $table->string('sub_unit_penempatan')->nullable();
            $table->dateTime('tanggal_pengajuan');
            $table->string('status_pengajuan');
            $table->unsignedInteger('id_petugas_verifikator')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->dateTime('tanggal_verifikasi')->nullable();
        });

        Schema::create('hasil_seleksi', function (Blueprint $table) {
            $table->increments('id_hasil_seleksi');
            $table->unsignedInteger('id_pengajuan')->unique();
        });

        Schema::create('dokumen', function (Blueprint $table) {
            $table->increments('id_dokumen');
            $table->unsignedInteger('id_pengajuan');
            $table->string('jenis_dokumen');
            $table->string('file_path');
            $table->dateTime('tanggal_unggah')->nullable();
        });
    }

    protected function tearDown(): void
    {
        foreach (['hasil_seleksi', 'dokumen', 'pengajuan', 'periode_penerimaan', 'peserta_magang'] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_history_shows_only_reviewed_upt_applications_across_all_periods_by_default(): void
    {
        $this->authenticateAdminPusat();
        $this->seedApplications();

        $this->get(route('admin-pusat.riwayat'))
            ->assertOk()
            ->assertViewHas('periodeTerpilih', null)
            ->assertViewHas('totalBerkas', 5)
            ->assertViewHas('diteruskanKeUpt', 4)
            ->assertViewHas('menungguVerifikasi', 2)
            ->assertViewHas('ditolak', 1)
            ->assertSee('12 Des 2025')
            ->assertSee('UPT Diteruskan')
            ->assertSee('UPT Wawancara')
            ->assertSee('UPT Diterima')
            ->assertSee('UPT Ditolak Pusat')
            ->assertSee('UPT Ditolak Seleksi')
            ->assertDontSee('Pengajuan UPT Belum Diperiksa')
            ->assertDontSee('Dinas Pusat Tidak Masuk')
            ->assertSee('Semua Periode')
            ->assertSee(route('admin-pusat.riwayat.export'), false);
    }

    public function test_history_export_is_a_formatted_workbook_with_filtered_centre_decisions(): void
    {
        $this->authenticateAdminPusat();
        $this->seedApplications();

        $response = $this->get(route('admin-pusat.riwayat.export', [
            'periode' => 1,
            'status' => 'Ditolak',
        ]))->assertOk();

        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('content-type')
        );
        $file = $response->baseResponse->getFile();
        $this->assertNotNull($file);

        $workbook = IOFactory::load($file->getPathname());
        $sheet = $workbook->getActiveSheet();

        $this->assertSame('RIWAYAT VERIFIKASI ADMIN PUSAT', $sheet->getCell('A1')->getValue());
        $this->assertSame('ID Pengajuan', $sheet->getCell('B6')->getValue());
        $this->assertSame(1, $sheet->getCell('A7')->getValue());
        $this->assertSame(103, $sheet->getCell('B7')->getValue());
        $this->assertSame('UPT Ditolak Pusat', $sheet->getCell('C7')->getValue());
        $this->assertSame('Ditolak oleh Admin Pusat', $sheet->getCell('K7')->getValue());
        $this->assertSame('A6:N7', $sheet->getAutoFilter()->getRange());
        $this->assertSame('A7', $sheet->getFreezePane());
        $this->assertSame('2F75B5', $sheet->getStyle('A6')->getFill()->getStartColor()->getRGB());
        $this->assertTrue($sheet->getStyle('A6')->getFont()->getBold());

        $workbook->disconnectWorksheets();

        $allResponse = $this->get(route('admin-pusat.riwayat.export'))
            ->assertOk();
        $allWorkbook = IOFactory::load(
            $allResponse->baseResponse->getFile()->getPathname()
        );
        $allSheet = $allWorkbook->getActiveSheet();
        $decisions = [];
        $applicationIds = [];
        for ($row = 7; $row <= $allSheet->getHighestRow(); $row++) {
            $decisions[] = $allSheet->getCell("K{$row}")->getValue();
            $applicationIds[] = $allSheet->getCell("B{$row}")->getValue();
        }

        $this->assertSame(5, count($decisions));
        $this->assertContains('Diteruskan ke UPT TIKP', $decisions);
        $this->assertContains('Ditolak oleh Admin Pusat', $decisions);
        $this->assertNotContains(107, $applicationIds);

        $allWorkbook->disconnectWorksheets();
    }

    public function test_history_filter_and_status_tabs_use_the_selected_period_and_status_values(): void
    {
        $this->authenticateAdminPusat();
        $this->seedApplications();

        $this->get(route('admin-pusat.riwayat', ['periode' => 1]))
            ->assertOk()
            ->assertViewHas('periodeTerpilih', 1)
            ->assertViewHas('totalBerkas', 3)
            ->assertViewHas('diteruskanKeUpt', 2)
            ->assertViewHas('menungguVerifikasi', 1)
            ->assertViewHas('ditolak', 1)
            ->assertSee('UPT Diteruskan')
            ->assertSee('UPT Ditolak Pusat')
            ->assertSee('UPT Ditolak Seleksi')
            ->assertDontSee('Pengajuan UPT Belum Diperiksa')
            ->assertDontSee('Dinas Pusat Tidak Masuk')
            ->assertSee('Status saat ini: Ditolak oleh UPT TIKP');

        $this->get(route('admin-pusat.riwayat', [
            'periode' => 1,
            'status' => 'diteruskan',
        ]))
            ->assertOk()
            ->assertViewHas('totalBerkas', 3)
            ->assertViewHas('daftarRiwayat', fn ($riwayat) => $riwayat->total() === 2)
            ->assertSee('UPT Diteruskan')
            ->assertSee('UPT Ditolak Seleksi')
            ->assertDontSee('UPT Ditolak Pusat');

        $this->get(route('admin-pusat.riwayat', [
            'periode' => 1,
            'status' => 'Ditolak',
        ]))
            ->assertOk()
            ->assertViewHas('daftarRiwayat', fn ($riwayat) => $riwayat->total() === 1)
            ->assertSee('UPT Ditolak Pusat')
            ->assertSee('Ditolak oleh Admin Pusat')
            ->assertDontSee('UPT Ditolak Seleksi');
    }

    public function test_history_summarizes_verification_notes_without_changing_stored_rejection_reasons(): void
    {
        $this->authenticateAdminPusat();
        $this->seedApplications();

        $catatanLengkap = 'Berkas administrasi lengkap dan valid. Surat pengantar dan proposal sesuai ketentuan durasi magang di UPT TIKP. Direkomendasikan untuk tahap wawancara teknis di unit.';
        $alasanPenolakan = 'Dokumen Tidak Lengkap. Data Tidak Sesuai. Mohon perbaiki data sesuai dokumen resmi yang dilampirkan sebelum mendaftar kembali.';

        DB::table('pengajuan')->where('id_pengajuan', 102)->update([
            'catatan_verifikasi' => $catatanLengkap,
        ]);
        DB::table('pengajuan')->where('id_pengajuan', 103)->update([
            'catatan_verifikasi' => $alasanPenolakan,
        ]);

        $response = $this->get(route('admin-pusat.riwayat'))
            ->assertOk()
            ->assertSeeText('Berkas Lengkap & Valid')
            ->assertSeeText('Dokumen Tidak Lengkap. Data Tidak Sesuai.')
            ->assertSee('title="'.$catatanLengkap.'"', false)
            ->assertSee('title="'.$alasanPenolakan.'"', false)
            ->assertDontSeeText($catatanLengkap)
            ->assertDontSeeText($alasanPenolakan);

        $this->assertSame(
            $catatanLengkap,
            DB::table('pengajuan')->where('id_pengajuan', 102)->value('catatan_verifikasi')
        );
        $this->assertSame(
            $alasanPenolakan,
            DB::table('pengajuan')->where('id_pengajuan', 103)->value('catatan_verifikasi')
        );
    }

    private function authenticateAdminPusat(): void
    {
        $admin = new Petugas;
        $admin->id_petugas = 9;
        $admin->role = 'Admin Pusat';
        $admin->nama = 'Admin Pusat';

        $this->actingAs($admin, 'petugas');
    }

    private function seedApplications(): void
    {
        DB::table('periode_penerimaan')->insert([
            [
                'id_periode' => 1,
                'nama_periode' => 'Periode Awal',
                'tanggal_mulai' => '2025-01-01',
                'tanggal_selesai' => '2025-06-30',
            ],
            [
                'id_periode' => 2,
                'nama_periode' => 'Periode Terbaru',
                'tanggal_mulai' => '2025-07-01',
                'tanggal_selesai' => '2025-12-31',
            ],
        ]);

        $applications = [
            [101, 1, 'UPT TIKP', 'Diajukan', 'Pengajuan UPT Belum Diperiksa'],
            [102, 2, 'UPT TIKP', 'Terverifikasi', 'UPT Diteruskan'],
            [103, 3, 'UPT TIKP', 'Ditolak', 'UPT Ditolak Pusat'],
            [104, 4, 'UPT TIKP', 'Wawancara', 'UPT Wawancara'],
            [105, 5, 'UPT TIKP', 'Diterima', 'UPT Diterima'],
            [106, 6, 'UPT TIKP', 'Ditolak', 'UPT Ditolak Seleksi'],
            [107, 7, 'Dinas Pusat', 'Terverifikasi', 'Dinas Pusat Tidak Masuk'],
            [108, 8, 'UPT TIKP', 'Diajukan', 'Pengajuan UPT Belum Diperiksa Periode Baru'],
        ];

        foreach ($applications as [$id, $idPeserta, $tujuan, $status, $nama]) {
            DB::table('peserta_magang')->insert([
                'id_peserta' => $idPeserta,
                'nama' => $nama,
                'nama_instansi' => 'Instansi Contoh',
                'jenjang_pendidikan' => 'MAHASISWA',
                'jurusan' => 'Administrasi',
            ]);

            DB::table('pengajuan')->insert([
                'id_pengajuan' => $id,
                'id_peserta' => $idPeserta,
                'id_periode' => $id <= 103 || $id === 106 ? 1 : 2,
                'tujuan_magang' => $tujuan,
                'tanggal_pengajuan' => '2025-01-10 10:00:00',
                'status_pengajuan' => $status,
                'id_petugas_verifikator' => in_array($id, [101, 108], true) ? null : 9,
                'tanggal_verifikasi' => in_array($id, [101, 108], true) ? null : '2025-12-12 10:00:00',
            ]);
        }

        DB::table('hasil_seleksi')->insert([
            'id_pengajuan' => 106,
        ]);
    }
}
