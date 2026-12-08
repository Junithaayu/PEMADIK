<?php

namespace Tests\Feature;

use App\Models\PesertaMagang;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfilePasswordUpdateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('peserta_magang');
        Schema::create('peserta_magang', function (Blueprint $table) {
            $table->increments('id_peserta');
            $table->string('password');
        });

        DB::table('peserta_magang')->insert([
            'id_peserta' => 1,
            'password' => Hash::make('CurrentPass1!'),
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('peserta_magang');

        parent::tearDown();
    }

    public function test_profile_shows_the_same_password_requirements_as_registration(): void
    {
        $this->actingAs($this->participant(), 'peserta')
            ->get(route('peserta.profil'))
            ->assertOk()
            ->assertSee('Minimal 8 karakter.')
            ->assertSee('Mengandung huruf besar dan kecil.')
            ->assertSee('Mengandung angka.')
            ->assertSee('Mengandung karakter khusus (contoh: !, @, #, $).')
            ->assertSee('data-password-rule="length"', false)
            ->assertSee('data-password-rule="case"', false)
            ->assertSee('data-password-rule="number"', false)
            ->assertSee('data-password-rule="special"', false);
    }

    public function test_profile_accepts_a_password_that_meets_all_registration_requirements(): void
    {
        $this->actingAs($this->participant(), 'peserta')
            ->post(route('peserta.profil.password'), [
                'current_password' => 'CurrentPass1!',
                'password' => 'ProfilePass2!',
                'password_confirmation' => 'ProfilePass2!',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check(
            'ProfilePass2!',
            DB::table('peserta_magang')->where('id_peserta', 1)->value('password')
        ));
    }

    #[DataProvider('passwordsMissingRequirements')]
    public function test_profile_rejects_passwords_missing_registration_requirements(string $password): void
    {
        $this->actingAs($this->participant(), 'peserta')
            ->from(route('peserta.profil'))
            ->post(route('peserta.profil.password'), [
                'current_password' => 'CurrentPass1!',
                'password' => $password,
                'password_confirmation' => $password,
            ])
            ->assertRedirect(route('peserta.profil'))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(
            'CurrentPass1!',
            DB::table('peserta_magang')->where('id_peserta', 1)->value('password')
        ));
    }

    public static function passwordsMissingRequirements(): array
    {
        return [
            'minimum length' => ['Short1!'],
            'uppercase letter' => ['lowercase1!'],
            'lowercase letter' => ['UPPERCASE1!'],
            'number' => ['NoNumbers!'],
            'special character' => ['NoSymbol1'],
        ];
    }

    public function test_profile_requires_the_password_confirmation_to_match(): void
    {
        $this->actingAs($this->participant(), 'peserta')
            ->from(route('peserta.profil'))
            ->post(route('peserta.profil.password'), [
                'current_password' => 'CurrentPass1!',
                'password' => 'ProfilePass2!',
                'password_confirmation' => 'DifferentPass2!',
            ])
            ->assertRedirect(route('peserta.profil'))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check(
            'CurrentPass1!',
            DB::table('peserta_magang')->where('id_peserta', 1)->value('password')
        ));
    }

    private function participant(): PesertaMagang
    {
        return PesertaMagang::findOrFail(1);
    }
}
