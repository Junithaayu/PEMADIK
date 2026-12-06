<?php

namespace Tests\Feature;

use App\Exports\DashboardUptExport;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class AdminUptDashboardExcelExportTest extends TestCase
{
    public function test_upt_dashboard_export_is_a_formatted_workbook_with_all_exported_data(): void
    {
        $data = [
            'periodeTerpilih' => (object) ['nama_periode' => 'Periode Uji'],
            'tanggalEkspor' => '05 Des 2026 16:00 WIB',
            'jenjang' => 'SEMUA',
            'totalPengajuan' => 1,
            'antreanWawancara' => 1,
            'jadwalWawancara' => 0,
            'pesertaDiterima' => 1,
            'pesertaDitolak' => 0,
            'persentaseDiterima' => 100,
            'komposisiJenjang' => [
                'MAHASISWA' => 1,
                'SMK' => 0,
            ],
            'distribusiBidang' => collect([
                (object) [
                    'nama_sub_unit' => 'Seksi Data',
                    'total_pendaftar' => 1,
                ],
            ]),
        ];
        $applicationRows = [[
            1,
            'Peserta Uji',
            'peserta@example.test',
            'MAHASISWA',
            'Universitas Uji',
            'Seksi Data',
            'Diterima',
            'Diterima',
            '05 Des 2026',
        ]];

        $contents = Excel::raw(
            new DashboardUptExport($data, $applicationRows),
            ExcelWriter::XLSX
        );

        $this->assertStringStartsWith("PK\x03\x04", $contents);

        $temporaryFile = tempnam(sys_get_temp_dir(), 'pemadik-upt-export-');
        if ($temporaryFile === false) {
            $this->fail('Could not create a temporary workbook for validation.');
        }

        try {
            file_put_contents($temporaryFile, $contents);
            $workbook = IOFactory::load($temporaryFile);

            $this->assertSame(2, $workbook->getSheetCount());

            $summary = $workbook->getSheetByName('Ringkasan UPT');
            $applications = $workbook->getSheetByName('Daftar Pengajuan');

            $this->assertNotNull($summary);
            $this->assertNotNull($applications);
            $this->assertSame('REKAP OPERASIONAL MAGANG UPT TIKP', $summary->getCell('A1')->getValue());
            $this->assertSame(1, $summary->getCell('B8')->getValue());
            $this->assertSame('Seksi Data', $summary->getCell('A22')->getValue());
            $this->assertSame('A21:B22', $summary->getAutoFilter()->getRange());

            $this->assertSame('DAFTAR PENGAJUAN UPT TIKP', $applications->getCell('A1')->getValue());
            $this->assertSame([
                'No.',
                'Nama Peserta',
                'Email',
                'Jenjang',
                'Instansi',
                'Sub-Unit Penempatan',
                'Status Pengajuan',
                'Keputusan Akhir',
                'Tanggal Pengajuan',
            ], $applications->rangeToArray('A6:I6')[0]);
            $this->assertSame('peserta@example.test', $applications->getCell('C7')->getValue());
            $this->assertSame('05 Des 2026', $applications->getCell('I7')->getValue());
            $this->assertSame('A6:I7', $applications->getAutoFilter()->getRange());
            $this->assertSame('A7', $applications->getFreezePane());
            $this->assertTrue($applications->getStyle('A6')->getFont()->getBold());
            $this->assertSame('2F75B5', $applications->getStyle('A6')->getFill()->getStartColor()->getRGB());
            $this->assertSame(34.0, $applications->getColumnDimension('C')->getWidth());

            $workbook->disconnectWorksheets();
        } finally {
            unlink($temporaryFile);
        }
    }

    public function test_upt_dashboard_export_opens_when_there_are_no_results(): void
    {
        $data = [
            'periodeTerpilih' => null,
            'tanggalEkspor' => '05 Des 2026 16:00 WIB',
            'jenjang' => 'SEMUA',
            'totalPengajuan' => 0,
            'antreanWawancara' => 0,
            'jadwalWawancara' => 0,
            'pesertaDiterima' => 0,
            'pesertaDitolak' => 0,
            'persentaseDiterima' => 0,
            'komposisiJenjang' => [
                'MAHASISWA' => 0,
                'SMK' => 0,
            ],
            'distribusiBidang' => collect(),
        ];

        $contents = Excel::raw(
            new DashboardUptExport($data, []),
            ExcelWriter::XLSX
        );
        $temporaryFile = tempnam(sys_get_temp_dir(), 'pemadik-upt-empty-');
        if ($temporaryFile === false) {
            $this->fail('Could not create a temporary workbook for validation.');
        }

        try {
            file_put_contents($temporaryFile, $contents);
            $workbook = IOFactory::load($temporaryFile);

            $this->assertSame('A21:B21', $workbook->getSheetByName('Ringkasan UPT')->getAutoFilter()->getRange());
            $this->assertSame('A6:I6', $workbook->getSheetByName('Daftar Pengajuan')->getAutoFilter()->getRange());
            $this->assertSame('A7', $workbook->getSheetByName('Daftar Pengajuan')->getFreezePane());

            $workbook->disconnectWorksheets();
        } finally {
            unlink($temporaryFile);
        }
    }
}
