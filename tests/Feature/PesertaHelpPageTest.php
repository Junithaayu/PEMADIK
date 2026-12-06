<?php

namespace Tests\Feature;

use App\Models\PesertaMagang;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PesertaHelpPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('pengajuan');
        Schema::dropIfExists('peserta_magang');

        Schema::create('peserta_magang', function (Blueprint $table) {
            $table->increments('id_peserta');
            $table->string('nama');
        });

        Schema::create('pengajuan', function (Blueprint $table) {
            $table->increments('id_pengajuan');
            $table->unsignedInteger('id_peserta');
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('pengajuan');
        Schema::dropIfExists('peserta_magang');

        parent::tearDown();
    }

    public function test_guest_is_redirected_from_participant_help_page(): void
    {
        $this->get(route('peserta.bantuan'))
            ->assertRedirect(route('login'));
    }

    public function test_participant_help_page_embeds_the_guide_in_the_participant_layout(): void
    {
        $participant = new PesertaMagang;
        $participant->id_peserta = 7;
        $participant->nama = 'Peserta Contoh';

        $this->actingAs($participant, 'peserta')
            ->get(route('peserta.bantuan'))
            ->assertOk()
            ->assertSee('Portal Magang Dinas Pendidikan')
            ->assertSee('Peserta Contoh')
            ->assertSee(route('peserta.bantuan'), false)
            ->assertSee(asset('documents/Bantuan_PEMADIK_Peserta.pdf').'#toolbar=1&navpanes=0', false)
            ->assertSee('title="Panduan Peserta PEMADIK"', false);

        $this->assertFileExists(public_path('documents/Bantuan_PEMADIK_Peserta.pdf'));
    }
}
