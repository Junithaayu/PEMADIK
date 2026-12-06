<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminUptWawancaraController;
use App\Models\Petugas;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AdminUptWawancaraTimeTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'jadwal_wawancara',
            'dokumen',
            'pengajuan',
            'peserta_magang',
            'periode_penerimaan',
            'petugas',
        ] as $table) {
            Schema::dropIfExists($table);
        }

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
            $table->string('email')->nullable();
            $table->string('jenjang_pendidikan')->nullable();
            $table->string('nama_instansi')->nullable();
            $table->string('jurusan')->nullable();
            $table->string('no_telepon')->nullable();
        });

        Schema::create('pengajuan', function (Blueprint $table) {
            $table->increments('id_pengajuan');
            $table->unsignedInteger('id_peserta');
            $table->unsignedInteger('id_periode');
            $table->string('tujuan_magang');
            $table->string('sub_unit_penempatan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->dateTime('tanggal_pengajuan')->nullable();
            $table->string('status_pengajuan');
            $table->text('form_administrasi')->nullable();
        });

        Schema::create('dokumen', function (Blueprint $table) {
            $table->increments('id_dokumen');
            $table->unsignedInteger('id_pengajuan');
            $table->string('jenis_dokumen');
            $table->string('file_path');
            $table->string('nama_berkas')->nullable();
            $table->dateTime('tanggal_unggah')->nullable();
        });

        Schema::create('jadwal_wawancara', function (Blueprint $table) {
            $table->increments('id_jadwal');
            $table->unsignedInteger('id_pengajuan');
            $table->unsignedInteger('id_petugas');
            $table->date('tanggal');
            $table->time('waktu');
            $table->text('catatan_instruksi')->nullable();
            $table->string('status_kehadiran');
            $table->dateTime('tanggal_konfirmasi')->nullable();
            $table->string('status_pelaksanaan');
        });
    }

    protected function tearDown(): void
    {
        foreach ([
            'jadwal_wawancara',
            'dokumen',
            'pengajuan',
            'peserta_magang',
            'periode_penerimaan',
            'petugas',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_schedule_form_uses_a_24_hour_text_input(): void
    {
        $this->authenticateAdmin();
        $this->seedEligibleApplication();

        $view = app(AdminUptWawancaraController::class)->create(1);
        $view->with('errors', new ViewErrorBag());
        $html = $view->render();

        $this->assertStringContainsString('WAKTU SESI (24 JAM, WIB)', $html);
        $this->assertStringContainsString('type="text"', $html);
        $this->assertStringContainsString('placeholder="HH:mm"', $html);
        $this->assertStringContainsString(
            'pattern="([01][0-9]|2[0-3]):[0-5][0-9]"',
            $html
        );
        $this->assertStringNotContainsString('type="time"', $html);
    }

    public function test_selected_24_hour_time_is_stored_and_displayed_without_conversion(): void
    {
        $this->authenticateAdmin();
        $this->seedEligibleApplication();

        app(AdminUptWawancaraController::class)->store(
            Request::create('/admin-upt/wawancara/1/jadwal', 'POST', [
                'tanggal' => '2026-12-10',
                'waktu' => '14:30',
            ]),
            1
        );

        $storedTime = (string) DB::table('jadwal_wawancara')
            ->where('id_pengajuan', 1)
            ->value('waktu');

        $this->assertSame('14:30', substr($storedTime, 0, 5));
        $this->assertDatabaseHas('pengajuan', [
            'id_pengajuan' => 1,
            'status_pengajuan' => 'Wawancara',
        ]);

        $html = app(AdminUptWawancaraController::class)
            ->detail(1)
            ->render();

        $this->assertStringContainsString('Pukul 14:30 WIB', $html);
    }

    public function test_schedule_rejects_twelve_hour_time_input(): void
    {
        $this->authenticateAdmin();

        $this->expectException(ValidationException::class);

        app(AdminUptWawancaraController::class)->store(
            Request::create('/admin-upt/wawancara/1/jadwal', 'POST', [
                'tanggal' => '2026-12-10',
                'waktu' => '02:30 PM',
            ]),
            1
        );
    }

    private function authenticateAdmin(): void
    {
        $admin = new Petugas();
        $admin->id_petugas = 9;
        $admin->nama = 'Admin UPT';

        $this->actingAs($admin, 'petugas');
    }

    private function seedEligibleApplication(): void
    {
        DB::table('petugas')->insert([
            'id_petugas' => 9,
            'nama' => 'Admin UPT',
        ]);
        DB::table('periode_penerimaan')->insert([
            'id_periode' => 1,
            'nama_periode' => 'Juli–Desember 2026',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
        ]);
        DB::table('peserta_magang')->insert([
            'id_peserta' => 1,
            'nama' => 'Peserta Uji',
            'email' => 'peserta@example.test',
            'jenjang_pendidikan' => 'MAHASISWA',
            'nama_instansi' => 'Universitas Uji',
            'jurusan' => 'Informatika',
            'no_telepon' => '08123456789',
        ]);
        DB::table('pengajuan')->insert([
            'id_pengajuan' => 1,
            'id_peserta' => 1,
            'id_periode' => 1,
            'tujuan_magang' => 'UPT TIKP',
            'sub_unit_penempatan' => 'Teknologi Informasi',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
            'tanggal_pengajuan' => '2026-12-01 10:00:00',
            'status_pengajuan' => 'Terverifikasi',
            'form_administrasi' => '{}',
        ]);
    }
}
