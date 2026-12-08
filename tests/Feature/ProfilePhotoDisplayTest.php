<?php

namespace Tests\Feature;

use App\Models\PesertaMagang;
use App\Models\Petugas;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoDisplayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('dokumen');
        Schema::dropIfExists('pengajuan');
        Schema::dropIfExists('peserta_magang');

        Schema::create('peserta_magang', function (Blueprint $table) {
            $table->increments('id_peserta');
            $table->string('nama');
            $table->string('email')->nullable();
            $table->string('foto_profil')->nullable();
            $table->string('jenjang_pendidikan')->nullable();
            $table->string('nama_instansi')->nullable();
        });

        Schema::create('pengajuan', function (Blueprint $table) {
            $table->increments('id_pengajuan');
            $table->unsignedInteger('id_peserta');
            $table->unsignedInteger('id_periode')->nullable();
            $table->string('tujuan_magang');
            $table->string('status_pengajuan');
            $table->dateTime('tanggal_pengajuan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
        });

        Schema::create('dokumen', function (Blueprint $table) {
            $table->increments('id_dokumen');
            $table->unsignedInteger('id_pengajuan');
            $table->string('jenis_dokumen');
            $table->string('file_path');
            $table->string('nama_berkas')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('dokumen');
        Schema::dropIfExists('pengajuan');
        Schema::dropIfExists('peserta_magang');

        parent::tearDown();
    }

    public function test_participant_profile_uses_uploaded_photo_and_falls_back_when_the_file_is_missing(): void
    {
        Storage::fake('public');
        $path = 'foto-profil-peserta/peserta-7.png';
        Storage::disk('public')->put($path, 'test image');

        $peserta = new PesertaMagang;
        $peserta->id_peserta = 7;
        $peserta->nama = 'Nia Peserta';
        $peserta->foto_profil = $path;

        $this->actingAs($peserta, 'peserta')
            ->get(route('peserta.profil'))
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($path), false)
            ->assertSee('class="photo-fallback"', false)
            ->assertSee('this.nextElementSibling.style.display=', false);

        $this->assertStringStartsWith('/storage/', Storage::disk('public')->url($path));

        $peserta->foto_profil = 'foto-profil-peserta/hilang.png';

        $this->actingAs($peserta, 'peserta')
            ->get(route('peserta.profil'))
            ->assertOk()
            ->assertDontSee('foto-profil-peserta/hilang.png');
    }

    public function test_admin_upt_schedule_uses_the_selected_participants_photo_and_falls_back_if_missing(): void
    {
        Storage::fake('public');
        $path = 'foto-profil-peserta/peserta-7.png';
        Storage::disk('public')->put($path, 'test image');

        DB::table('peserta_magang')->insert([
            'id_peserta' => 7,
            'nama' => 'Nia Peserta',
            'email' => 'nia@example.test',
            'foto_profil' => $path,
        ]);
        DB::table('pengajuan')->insert([
            'id_pengajuan' => 51,
            'id_peserta' => 7,
            'tujuan_magang' => 'UPT TIKP',
            'status_pengajuan' => 'Terverifikasi',
        ]);

        $admin = new Petugas;
        $admin->id_petugas = 9;
        $admin->role = 'Admin UPT TIKP';
        $admin->nama = 'Admin UPT';

        $response = $this->actingAs($admin, 'petugas')
            ->get(route('admin-upt.wawancara.atur-jadwal', 51));

        $response
            ->assertOk()
            ->assertSee(Storage::disk('public')->url($path), false)
            ->assertSee('this.parentElement.textContent=', false);

        $this->assertStringStartsWith('/storage/', Storage::disk('public')->url($path));

        Storage::disk('public')->delete($path);

        $this->get(route('admin-upt.wawancara.atur-jadwal', 51))
            ->assertOk()
            ->assertDontSee('foto-profil-peserta/peserta-7.png');
    }

    public function test_newly_uploaded_profile_photo_is_available_on_the_profile_page(): void
    {
        Storage::fake('public');

        DB::table('peserta_magang')->insert([
            'id_peserta' => 8,
            'nama' => 'Nia Peserta',
        ]);
        $peserta = PesertaMagang::findOrFail(8);

        $this->actingAs($peserta, 'peserta')
            ->post(route('peserta.profil.foto'), [
                'foto_profil' => UploadedFile::fake()->image('foto.png'),
            ])
            ->assertRedirect();

        $peserta->refresh();
        Storage::disk('public')->assertExists($peserta->foto_profil);
        $fotoUrl = Storage::disk('public')->url($peserta->foto_profil);

        auth('peserta')->logout();
        $peserta = PesertaMagang::findOrFail(8);

        $this->actingAs($peserta, 'peserta')
            ->get(route('peserta.profil'))
            ->assertOk()
            ->assertSee($fotoUrl, false);

        $dashboard = view('peserta.dashboard', [
            'pengajuan' => null,
            'jadwalWawancara' => null,
            'hasilSeleksi' => null,
            'sudahDikirim' => false,
        ])->render();

        $this->assertStringContainsString($fotoUrl, $dashboard);
    }

    public function test_replacing_a_profile_photo_removes_the_old_file_after_saving_the_new_one(): void
    {
        Storage::fake('public');
        $oldPath = 'foto-profil-peserta/peserta-9-lama.png';
        Storage::disk('public')->put($oldPath, 'old photo');

        DB::table('peserta_magang')->insert([
            'id_peserta' => 9,
            'nama' => 'Nia Peserta',
            'foto_profil' => $oldPath,
        ]);
        $peserta = PesertaMagang::findOrFail(9);

        $this->actingAs($peserta, 'peserta')
            ->post(route('peserta.profil.foto'), [
                'foto_profil' => UploadedFile::fake()->image('foto-baru.png'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Foto profil berhasil diperbarui.');

        $peserta->refresh();

        $this->assertNotSame($oldPath, $peserta->foto_profil);
        Storage::disk('public')->assertExists($peserta->foto_profil);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_failed_profile_photo_database_update_preserves_the_old_photo(): void
    {
        Storage::fake('public');
        $oldPath = 'foto-profil-peserta/peserta-10-lama.png';
        Storage::disk('public')->put($oldPath, 'old photo');

        DB::table('peserta_magang')->insert([
            'id_peserta' => 10,
            'nama' => 'Nia Peserta',
            'foto_profil' => $oldPath,
        ]);
        $peserta = PesertaMagang::findOrFail(10);

        PesertaMagang::saving(function (PesertaMagang $model) use ($oldPath): ?bool {
            if ($model->id_peserta === 10 && $model->foto_profil !== $oldPath) {
                return false;
            }

            return null;
        });

        $this->actingAs($peserta, 'peserta')
            ->post(route('peserta.profil.foto'), [
                'foto_profil' => UploadedFile::fake()->image('foto-gagal.png'),
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('foto_profil');

        $this->assertSame(
            $oldPath,
            DB::table('peserta_magang')->where('id_peserta', 10)->value('foto_profil')
        );
        Storage::disk('public')->assertExists($oldPath);
        $this->assertSame([$oldPath], Storage::disk('public')->allFiles('foto-profil-peserta'));
    }
}
