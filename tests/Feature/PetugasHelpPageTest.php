<?php

namespace Tests\Feature;

use App\Models\Petugas;
use Tests\TestCase;

class PetugasHelpPageTest extends TestCase
{
    public function test_each_staff_role_can_open_the_embedded_admin_guide(): void
    {
        $roleRoutes = [
            'Admin UPT TIKP' => 'admin-upt.bantuan',
            'Admin Pusat' => 'admin-pusat.bantuan',
            'Kepala UPT TIKP' => 'kepala-upt.bantuan',
            'Kepala Dinas' => 'kepala-dinas.bantuan',
        ];

        foreach ($roleRoutes as $role => $routeName) {
            $petugas = new Petugas;
            $petugas->id_petugas = 1;
            $petugas->nama = 'Petugas Contoh';
            $petugas->role = $role;

            $this->actingAs($petugas, 'petugas')
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('Petugas Contoh')
                ->assertSee('Panduan Admin dan Pimpinan PEMADIK')
                ->assertSee(asset('documents/Bantuan_PEMADIK_Admin.pdf').'#toolbar=1&navpanes=0', false);
        }

        $this->assertFileExists(public_path('documents/Bantuan_PEMADIK_Admin.pdf'));
    }

    public function test_staff_cannot_open_another_roles_help_page(): void
    {
        $petugas = new Petugas;
        $petugas->id_petugas = 1;
        $petugas->nama = 'Admin Pusat';
        $petugas->role = 'Admin Pusat';

        $this->actingAs($petugas, 'petugas')
            ->get(route('admin-upt.bantuan'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_from_staff_help_page(): void
    {
        $this->get(route('admin-pusat.bantuan'))
            ->assertRedirect(route('petugas.login'));
    }
}
