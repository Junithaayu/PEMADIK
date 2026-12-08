<?php

namespace Tests\Feature;

use App\Models\HasilSeleksi;
use App\Models\JadwalWawancara;
use App\Models\Pengajuan;
use App\Models\PesertaMagang;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PesertaDashboardProgressTest extends TestCase
{
    public function test_verified_application_completes_document_verification_and_waits_for_interview_schedule(): void
    {
        $html = $this->renderDashboard('Terverifikasi');

        $this->assertStep($html, 'Verifikasi Berkas', 'done', 'Selesai');
        $this->assertStep($html, 'Wawancara', 'current', 'Menunggu Penjadwalan');
        $this->assertStep($html, 'Pengumuman Kelulusan', 'pending', 'Menunggu Pengumuman Resmi');
        $this->assertStringNotContainsString('src="/storage/', $html);
        $this->assertStringContainsString('<circle cx="12" cy="8" r="3.5"></circle>', $html);
    }

    public function test_dashboard_displays_the_logged_in_participants_profile_photo(): void
    {
        Storage::fake('public');
        $path = 'foto-profil-peserta/dashboard-peserta.png';
        Storage::disk('public')->put($path, 'test image');

        $html = $this->renderDashboard('Terverifikasi', null, null, $path);

        $this->assertStringContainsString('src="/storage/'.$path.'"', $html);
        $this->assertStringContainsString('class="avatar-fallback"', $html);
        $this->assertStringContainsString('this.nextElementSibling.style.display=', $html);
    }

    public function test_active_interview_schedule_does_not_mark_interview_complete(): void
    {
        $schedule = new JadwalWawancara([
            'tanggal' => '2026-12-10',
            'waktu' => '10:00:00',
            'status_kehadiran' => 'Terkonfirmasi',
            'status_pelaksanaan' => 'Dijadwalkan',
        ]);

        $html = $this->renderDashboard('Wawancara', $schedule);
        $interviewStep = $this->stepMarkup($html, 'Wawancara');

        $this->assertStringContainsString('Kamis, 10 Desember 2026', $html);
        $this->assertStringContainsString('- 10:00 WIB', $html);
        $this->assertStringContainsString('class="step current', $interviewStep);
        $this->assertStringNotContainsString('class="step done', $interviewStep);
        $this->assertStringContainsString('Jadwal Wawancara Telah Ditentukan', $interviewStep);
        $this->assertStep($html, 'Pengumuman Kelulusan', 'pending', 'Menunggu Pengumuman Resmi');
    }

    public function test_verification_rejection_does_not_mark_selection_result_announced(): void
    {
        $html = $this->renderDashboard('Ditolak');

        $this->assertStep($html, 'Verifikasi Berkas', 'fail', 'Tidak Lolos');
        $this->assertStep($html, 'Pengumuman Kelulusan', 'pending', 'Menunggu Pengumuman Resmi');
    }

    public function test_draft_status_is_shown_as_unsubmitted_with_resume_and_edit_actions(): void
    {
        auth('peserta')->setUser(new PesertaMagang([
            'nama' => 'Peserta Uji',
            'jenjang_pendidikan' => 'MAHASISWA',
        ]));

        $html = view('peserta.dashboard', [
            'pengajuan' => new Pengajuan([
                'status_pengajuan' => 'Draft',
                'tujuan_magang' => 'UPT TIKP',
            ]),
            'sudahDikirim' => false,
        ])->render();

        $this->assertStringContainsString('Status Draft', $html);
        $this->assertStringContainsString('belum dikirim ke admin', $html);
        $this->assertStringContainsString('Lanjutkan draft', $html);
        $this->assertStringContainsString('Edit data pengajuan', $html);
    }

    public function test_documents_menu_is_clickable_before_an_application_exists(): void
    {
        auth('peserta')->setUser(new PesertaMagang([
            'nama' => 'Peserta Uji',
            'jenjang_pendidikan' => 'MAHASISWA',
        ]));

        $html = view('peserta.dashboard', [
            'pengajuan' => null,
            'sudahDikirim' => false,
        ])->render();

        $this->assertStringContainsString(
            'href="'.route('peserta.dokumen.index').'" class="nav-link"',
            $html
        );
        $this->assertStringNotContainsString('<span class="nav-link is-disabled"', $html);
    }

    #[DataProvider('publishedResults')]
    public function test_official_selection_result_completes_the_final_step(string $result): void
    {
        $html = $this->renderDashboard(
            $result,
            null,
            new HasilSeleksi(['status' => $result])
        );

        $this->assertStep($html, 'Verifikasi Berkas', 'done', 'Selesai');
        $this->assertStep($html, 'Wawancara', 'done', 'Wawancara Selesai');
        $this->assertStep($html, 'Pengumuman Kelulusan', 'done', 'Sudah Diumumkan');
    }

    public static function publishedResults(): array
    {
        return [
            'accepted' => ['Diterima'],
            'rejected after interview' => ['Ditolak'],
        ];
    }

    private function renderDashboard(
        string $status,
        ?JadwalWawancara $schedule = null,
        ?HasilSeleksi $result = null,
        ?string $fotoProfil = null
    ): string {
        auth('peserta')->setUser(new PesertaMagang([
            'nama' => 'Peserta Uji',
            'jenjang_pendidikan' => 'MAHASISWA',
            'foto_profil' => $fotoProfil,
        ]));

        return view('peserta.dashboard', [
            'pengajuan' => new Pengajuan([
                'status_pengajuan' => $status,
                'tujuan_magang' => 'UPT TIKP',
            ]),
            'jadwalWawancara' => $schedule,
            'hasilSeleksi' => $result,
            'sudahDikirim' => true,
        ])->render();
    }

    private function assertStep(string $html, string $name, string $status, string $label): void
    {
        $markup = $this->stepMarkup($html, $name);

        if ($status === 'pending') {
            $this->assertStringContainsString('class="step "', $markup);
        } else {
            $this->assertStringContainsString('class="step '.$status, $markup);
        }

        $this->assertStringContainsString('<span class="step-sub">'.$label.'</span>', $markup);
    }

    private function stepMarkup(string $html, string $name): string
    {
        $namePosition = strpos($html, '<span class="step-name">'.$name.'</span>');
        $this->assertNotFalse($namePosition, 'Stepper label was not rendered: '.$name);

        $start = strrpos(substr($html, 0, $namePosition), '<li class="step ');
        $end = strpos($html, '</li>', $namePosition);
        $this->assertNotFalse($start, 'Stepper item was not rendered: '.$name);
        $this->assertNotFalse($end, 'Stepper item was not closed: '.$name);

        return substr($html, $start, $end + strlen('</li>') - $start);
    }
}
