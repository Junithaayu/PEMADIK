<?php

namespace Tests\Feature;

use App\Models\Dokumen;
use App\Models\Pengajuan;
use App\Models\PesertaMagang;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PesertaDraftApplicationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('dokumen');
        Schema::dropIfExists('pengajuan');
        Schema::dropIfExists('periode_penerimaan');
        Schema::dropIfExists('peserta_magang');

        Schema::create('peserta_magang', function (Blueprint $table) {
            $table->increments('id_peserta');
            $table->string('nama');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('jenjang_pendidikan')->nullable();
            $table->string('foto_profil')->nullable();
            $table->dateTime('created_at')->nullable();
        });

        Schema::create('periode_penerimaan', function (Blueprint $table) {
            $table->increments('id_periode');
            $table->string('nama_periode');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('status_periode')->default('Berjalan');
        });

        Schema::create('pengajuan', function (Blueprint $table) {
            $table->increments('id_pengajuan');
            $table->unsignedInteger('id_peserta');
            $table->unsignedInteger('id_periode');
            $table->string('tujuan_magang');
            $table->string('sub_unit_penempatan')->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->text('form_administrasi')->nullable();
            $table->dateTime('tanggal_pengajuan');
            $table->string('status_pengajuan')->default('Diajukan');
            $table->unsignedInteger('id_petugas_verifikator')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->dateTime('tanggal_verifikasi')->nullable();
        });

        Schema::create('dokumen', function (Blueprint $table) {
            $table->increments('id_dokumen');
            $table->unsignedInteger('id_pengajuan');
            $table->string('jenis_dokumen');
            $table->string('file_path');
            $table->string('nama_berkas')->nullable();
            $table->dateTime('tanggal_unggah')->nullable();
        });
    }

    public function test_participant_can_save_edit_and_resume_a_draft_hidden_from_admin_queries(): void
    {
        $peserta = $this->createPeserta();
        $this->actingAs($peserta, 'peserta');

        $this->post(route('peserta.pengajuan.store'), $this->formData())
            ->assertRedirect(route('peserta.dokumen.index'));

        $draft = Pengajuan::withoutGlobalScope('submitted')->firstOrFail();
        $this->assertSame(Pengajuan::STATUS_DRAFT, $draft->status_pengajuan);
        $this->assertSame(0, Pengajuan::query()->count());

        auth('peserta')->logout();
        $this->actingAs($peserta, 'peserta');
        $this->get(route('peserta.pengajuan.create'))
            ->assertOk()
            ->assertSee('value="2030-01-01"', false)
            ->assertSee('value="2030-03-01"', false);

        $this->post(route('peserta.pengajuan.store'), $this->formData([
            'tanggal_mulai' => '2030-02-01',
            'tanggal_selesai' => '2030-04-01',
        ]))->assertRedirect(route('peserta.dokumen.index'));

        $this->assertSame(
            1,
            Pengajuan::withoutGlobalScope('submitted')->count()
        );
        $draftTerbarui = Pengajuan::withoutGlobalScope('submitted')->findOrFail(
            $draft->id_pengajuan
        );
        $this->assertSame('2030-02-01', $draftTerbarui->tanggal_mulai->toDateString());
        $this->assertSame('2030-04-01', $draftTerbarui->tanggal_selesai->toDateString());
        $this->assertSame(Pengajuan::STATUS_DRAFT, $draftTerbarui->status_pengajuan);

        $this->post(route('peserta.dokumen.draft'))
            ->assertRedirect(route('peserta.dashboard'));
        $this->assertSame(0, Pengajuan::query()->count());
    }

    public function test_failed_submission_keeps_the_draft_available(): void
    {
        $peserta = $this->createPeserta();
        $this->actingAs($peserta, 'peserta');
        $this->post(route('peserta.pengajuan.store'), $this->formData());

        $this->post(route('peserta.dokumen.kirim'))
            ->assertRedirect(route('peserta.dokumen.index'))
            ->assertSessionHas('error');

        $this->assertSame(1, Pengajuan::withoutGlobalScope('submitted')->count());
        $this->assertSame(0, Pengajuan::query()->count());
    }

    public function test_participant_can_open_documents_attached_to_their_draft(): void
    {
        Storage::fake('private');
        $peserta = $this->createPeserta();
        $this->actingAs($peserta, 'peserta');
        $this->post(route('peserta.pengajuan.store'), $this->formData());
        $draft = Pengajuan::withoutGlobalScope('submitted')->firstOrFail();
        $path = "dokumen-magang/{$draft->id_pengajuan}/cv.pdf";
        Storage::disk('private')->put($path, 'draft document');
        $dokumen = Dokumen::create([
            'id_pengajuan' => $draft->id_pengajuan,
            'jenis_dokumen' => 'CV',
            'file_path' => $path,
            'nama_berkas' => 'cv.pdf',
            'tanggal_unggah' => now(),
        ]);

        $this->get(route('peserta.dokumen.lihat', $dokumen->id_dokumen))
            ->assertOk();
        Storage::disk('private')->assertExists($path);
    }

    public function test_participant_without_an_application_can_open_documents_page_without_upload_actions(): void
    {
        $peserta = $this->createPeserta();
        $this->actingAs($peserta, 'peserta');

        $this->get(route('peserta.dokumen.index'))
            ->assertOk()
            ->assertSee('Belum ada pengajuan')
            ->assertSee('Mulai Pengajuan')
            ->assertSee('href="'.route('peserta.dokumen.index').'" class="nav-link active"', false)
            ->assertDontSee('name="file"', false)
            ->assertDontSee('id="formKirimPengajuan"', false);

        $this->post(route('peserta.dokumen.store'))
            ->assertRedirect(route('peserta.pengajuan.create'))
            ->assertSessionHas('error', 'Pengajuan magang belum tersedia.');
    }

    public function test_successful_submission_promotes_the_draft_and_preserves_existing_submissions(): void
    {
        Storage::fake('private');
        $peserta = $this->createPeserta();
        $this->actingAs($peserta, 'peserta');
        $this->post(route('peserta.pengajuan.store'), $this->formData());
        $draft = Pengajuan::withoutGlobalScope('submitted')->firstOrFail();

        foreach ([
            'Surat Pengantar',
            'Proposal',
            'CV',
            'Transkrip Nilai / Rapor',
        ] as $index => $jenis) {
            $path = "dokumen-magang/{$draft->id_pengajuan}/{$index}.pdf";
            Storage::disk('private')->put($path, 'test document');
            Dokumen::create([
                'id_pengajuan' => $draft->id_pengajuan,
                'jenis_dokumen' => $jenis,
                'file_path' => $path,
                'nama_berkas' => "{$index}.pdf",
                'tanggal_unggah' => now(),
            ]);
        }

        $this->post(route('peserta.dokumen.kirim'))
            ->assertRedirect(route('peserta.dashboard'));

        $this->assertDatabaseHas('pengajuan', [
            'id_pengajuan' => $draft->id_pengajuan,
            'status_pengajuan' => 'Diajukan',
        ]);
        $this->assertSame(1, Pengajuan::query()->count());

        DB::table('pengajuan')->insert([
            'id_peserta' => $peserta->id_peserta,
            'id_periode' => $draft->id_periode,
            'tujuan_magang' => 'UPT TIKP',
            'tanggal_mulai' => '2029-01-01',
            'tanggal_selesai' => '2029-03-01',
            'tanggal_pengajuan' => now(),
            'status_pengajuan' => 'Terverifikasi',
        ]);

        $this->assertSame(2, Pengajuan::query()->count());
    }

    public function test_migration_adds_draft_status_and_keeps_existing_status_values(): void
    {
        $peserta = $this->createPeserta();
        DB::table('periode_penerimaan')->insert([
            'nama_periode' => 'Periode uji',
            'tanggal_mulai' => '2030-01-01',
            'tanggal_selesai' => '2030-06-30',
            'status_periode' => 'Berjalan',
        ]);
        DB::table('pengajuan')->insert([
            'id_peserta' => $peserta->id_peserta,
            'id_periode' => 1,
            'tujuan_magang' => 'UPT TIKP',
            'tanggal_mulai' => '2030-01-01',
            'tanggal_selesai' => '2030-03-01',
            'tanggal_pengajuan' => now(),
            'status_pengajuan' => 'Diajukan',
        ]);

        $migration = require database_path(
            'migrations/2026_12_08_120000_add_draft_status_to_pengajuan_table.php'
        );
        $migration->up();

        DB::table('pengajuan')->insert([
            'id_peserta' => $peserta->id_peserta,
            'id_periode' => 1,
            'tujuan_magang' => 'UPT TIKP',
            'tanggal_mulai' => '2030-02-01',
            'tanggal_selesai' => '2030-04-01',
            'tanggal_pengajuan' => now(),
            'status_pengajuan' => Pengajuan::STATUS_DRAFT,
        ]);

        $this->assertDatabaseHas('pengajuan', ['status_pengajuan' => 'Diajukan']);
        $this->assertDatabaseHas('pengajuan', ['status_pengajuan' => 'Draft']);
    }

    private function createPeserta(): PesertaMagang
    {
        return PesertaMagang::create([
            'nama' => 'Peserta Uji',
            'email' => 'peserta@example.test',
            'password' => 'password',
            'jenjang_pendidikan' => 'MAHASISWA',
        ]);
    }

    private function formData(array $overrides = []): array
    {
        return array_merge([
            'tujuan_magang' => 'UPT TIKP',
            'tanggal_mulai' => '2030-01-01',
            'tanggal_selesai' => '2030-03-01',
        ], $overrides);
    }
}
