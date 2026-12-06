<?php

namespace Tests\Feature;

use App\Http\Controllers\Kepala\KepalaUptDashboardController;
use App\Models\Petugas;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class KepalaDashboardDateLocaleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'surat_penerimaan',
            'kuota_periode',
            'hasil_seleksi',
            'pengajuan',
            'peserta_magang',
            'periode_penerimaan',
            'petugas',
        ] as $table) {
            Schema::dropIfExists($table);
        }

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
            $table->string('sub_unit_penempatan')->nullable();
            $table->string('status_pengajuan');
        });

        Schema::create('hasil_seleksi', function (Blueprint $table) {
            $table->increments('id_hasil');
            $table->unsignedInteger('id_pengajuan');
            $table->unsignedInteger('id_petugas_input')->nullable();
            $table->string('keputusan_pimpinan');
            $table->string('status');
            $table->date('tanggal_penetapan');
        });

        Schema::create('kuota_periode', function (Blueprint $table) {
            $table->increments('id_kuota');
            $table->unsignedInteger('id_periode');
            $table->string('unit_tujuan');
            $table->string('sub_unit');
            $table->unsignedInteger('kuota_penerimaan');
        });

        Schema::create('surat_penerimaan', function (Blueprint $table) {
            $table->increments('id_surat');
            $table->unsignedInteger('id_pengajuan');
            $table->unsignedInteger('id_petugas_unggah')->nullable();
            $table->date('tanggal_terbit')->nullable();
        });

        Schema::create('petugas', function (Blueprint $table) {
            $table->increments('id_petugas');
            $table->string('nama');
        });
    }

    protected function tearDown(): void
    {
        foreach ([
            'surat_penerimaan',
            'kuota_periode',
            'hasil_seleksi',
            'pengajuan',
            'peserta_magang',
            'periode_penerimaan',
            'petugas',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_kepala_upt_dashboard_displays_result_dates_in_indonesian(): void
    {
        DB::table('periode_penerimaan')->insert([
            'id_periode' => 1,
            'nama_periode' => 'Juli–Desember 2026',
            'tanggal_mulai' => '2026-07-01',
            'tanggal_selesai' => '2026-12-31',
        ]);
        DB::table('peserta_magang')->insert([
            'id_peserta' => 1,
            'nama' => 'Peserta Uji',
            'jenjang_pendidikan' => 'MAHASISWA',
            'nama_instansi' => 'Universitas Uji',
        ]);
        DB::table('pengajuan')->insert([
            'id_pengajuan' => 1,
            'id_peserta' => 1,
            'id_periode' => 1,
            'tujuan_magang' => 'UPT TIKP',
            'status_pengajuan' => 'Diterima',
        ]);
        DB::table('hasil_seleksi')->insert([
            'id_hasil' => 1,
            'id_pengajuan' => 1,
            'keputusan_pimpinan' => 'Disetujui / ACC',
            'status' => 'Diterima',
            'tanggal_penetapan' => '2026-12-05',
        ]);

        $kepala = new Petugas();
        $kepala->nama = 'Kepala UPT';
        $this->actingAs($kepala, 'petugas');

        $view = app(KepalaUptDashboardController::class)
            ->index(Request::create('/kepala/upt/dashboard'));

        $this->assertStringContainsString('5 Des 2026', $view->render());
    }
}
