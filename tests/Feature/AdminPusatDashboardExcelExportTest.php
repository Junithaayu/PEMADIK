<?php

namespace Tests\Feature;

use App\Exports\DashboardAdminPusatExport;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Tests\TestCase;

class AdminPusatDashboardExcelExportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['pengajuan', 'periode_penerimaan', 'peserta_magang'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('peserta_magang', function (Blueprint $table) {
            $table->increments('id_peserta');
            $table->string('nama');
            $table->string('email')->nullable();
            $table->string('no_telepon')->nullable();
            $table->string('jenjang_pendidikan')->nullable();
            $table->string('nama_instansi')->nullable();
            $table->string('jurusan')->nullable();
            $table->string('nomor_induk')->nullable();
        });

        Schema::create('periode_penerimaan', function (Blueprint $table) {
            $table->increments('id_periode');
            $table->string('nama_periode');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
        });

        Schema::create('pengajuan', function (Blueprint $table) {
            $table->increments('id_pengajuan');
            $table->unsignedInteger('id_peserta')->nullable();
            $table->unsignedInteger('id_periode')->nullable();
            $table->string('tujuan_magang')->nullable();
            $table->string('sub_unit_penempatan')->nullable();
            $table->dateTime('tanggal_pengajuan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_selesai')->nullable();
            $table->string('status_pengajuan')->nullable();
        });
    }

    protected function tearDown(): void
    {
        foreach (['pengajuan', 'periode_penerimaan', 'peserta_magang'] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_admin_pusat_export_uses_upt_report_format_and_preserves_filtered_data(): void
    {
        DB::table('periode_penerimaan')->insert([
            'id_periode' => 1,
            'nama_periode' => 'Periode Uji',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-31',
        ]);
        DB::table('peserta_magang')->insert([
            [
                'id_peserta' => 1,
                'nama' => 'Peserta Mahasiswa',
                'email' => 'mahasiswa@example.test',
                'no_telepon' => '08123456789',
                'jenjang_pendidikan' => 'MAHASISWA',
                'nama_instansi' => 'Universitas Uji',
                'jurusan' => 'Informatika',
                'nomor_induk' => 'NIM-001',
            ],
            [
                'id_peserta' => 2,
                'nama' => 'Peserta SMK',
                'email' => 'smk@example.test',
                'no_telepon' => '08123456788',
                'jenjang_pendidikan' => 'SMK',
                'nama_instansi' => 'SMK Uji',
                'jurusan' => 'Multimedia',
                'nomor_induk' => 'NIS-002',
            ],
        ]);
        DB::table('pengajuan')->insert([
            [
                'id_pengajuan' => 1,
                'id_peserta' => 1,
                'id_periode' => 1,
                'tujuan_magang' => 'Dinas Pusat',
                'sub_unit_penempatan' => 'Seksi Data',
                'tanggal_pengajuan' => '2026-12-05 10:30:00',
                'tanggal_mulai' => '2026-12-10',
                'tanggal_selesai' => '2026-12-20',
                'status_pengajuan' => 'Diajukan',
            ],
            [
                'id_pengajuan' => 2,
                'id_peserta' => 2,
                'id_periode' => 1,
                'tujuan_magang' => 'UPT TIKP',
                'sub_unit_penempatan' => 'Seksi Layanan',
                'tanggal_pengajuan' => '2026-12-04 10:30:00',
                'tanggal_mulai' => '2026-12-10',
                'tanggal_selesai' => '2026-12-20',
                'status_pengajuan' => 'Ditolak',
            ],
        ]);

        $contents = Excel::raw(
            new DashboardAdminPusatExport(1, 'MAHASISWA'),
            ExcelWriter::XLSX
        );

        $this->assertStringStartsWith("PK\x03\x04", $contents);

        $temporaryFile = tempnam(sys_get_temp_dir(), 'pemadik-admin-pusat-');
        if ($temporaryFile === false) {
            $this->fail('Could not create a temporary workbook for validation.');
        }

        try {
            file_put_contents($temporaryFile, $contents);
            $workbook = IOFactory::load($temporaryFile);

            $this->assertSame(4, $workbook->getSheetCount());

            $summary = $workbook->getSheetByName('Ringkasan Statistik');
            $applications = $workbook->getSheetByName('Data Pengajuan');
            $composition = $workbook->getSheetByName('Komposisi Jenjang');
            $status = $workbook->getSheetByName('Status Verifikasi');

            $this->assertNotNull($summary);
            $this->assertNotNull($applications);
            $this->assertNotNull($composition);
            $this->assertNotNull($status);

            $this->assertSame('RINGKASAN PEMERIKSAAN BERKAS ADMIN PUSAT', $summary->getCell('A1')->getValue());
            $this->assertSame('Periode Uji', $summary->getCell('B2')->getValue());
            $this->assertSame('MAHASISWA', $summary->getCell('B3')->getValue());
            $this->assertStringContainsString('WIB', $summary->getCell('B4')->getValue());
            $this->assertSame(['Indikator', 'Jumlah'], $summary->rangeToArray('A6:B6')[0]);
            $this->assertSame('Total Pengajuan', $summary->getCell('A7')->getValue());
            $this->assertSame(1, $summary->getCell('B7')->getValue());
            $this->assertSame('A6:B10', $summary->getAutoFilter()->getRange());
            $this->assertSame('A7', $summary->getFreezePane());
            $this->assertSame('A6:B9', $composition->getAutoFilter()->getRange());
            $this->assertSame('A7', $composition->getFreezePane());
            $this->assertSame('A6:B11', $status->getAutoFilter()->getRange());
            $this->assertSame('A7', $status->getFreezePane());

            $this->assertSame([
                'ID Pengajuan',
                'Nama Peserta',
                'Email',
                'Nomor Telepon',
                'Jenjang Pendidikan',
                'Asal Instansi',
                'Jurusan',
                'Nomor Induk',
                'Periode',
                'Tujuan Magang',
                'Sub Unit Penempatan',
                'Tanggal Pengajuan',
                'Tanggal Mulai',
                'Tanggal Selesai',
                'Status Pengajuan',
            ], $applications->rangeToArray('A6:O6')[0]);
            $this->assertSame('mahasiswa@example.test', $applications->getCell('C7')->getValue());
            $this->assertSame('05 Des 2026 10:30 WIB', $applications->getCell('L7')->getValue());
            $this->assertSame('10 Des 2026', $applications->getCell('M7')->getValue());
            $this->assertSame(null, $applications->getCell('C8')->getValue());
            $this->assertSame('A6:O7', $applications->getAutoFilter()->getRange());
            $this->assertSame('A7', $applications->getFreezePane());
            $this->assertSame(34.0, $applications->getColumnDimension('C')->getWidth());
            $this->assertTrue($applications->getStyle('A6')->getAlignment()->getWrapText());
            $this->assertSame(-1.0, $applications->getRowDimension(7)->getRowHeight());

            foreach ([$summary, $applications, $composition, $status] as $sheet) {
                $this->assertTrue($sheet->getStyle('A6')->getFont()->getBold());
                $this->assertSame('2F75B5', $sheet->getStyle('A6')->getFill()->getStartColor()->getRGB());
                $this->assertSame(Border::BORDER_THIN, $sheet->getStyle('A6')->getBorders()->getTop()->getBorderStyle());
            }

            $this->assertSame(32.0, $summary->getRowDimension(6)->getRowHeight());

            $workbook->disconnectWorksheets();
        } finally {
            unlink($temporaryFile);
        }
    }
}
