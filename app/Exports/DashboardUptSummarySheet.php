<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DashboardUptSummarySheet implements FromArray, WithColumnWidths, WithEvents, WithTitle
{
    public function __construct(private readonly array $data)
    {
    }

    public function array(): array
    {
        $periode = $this->data['periodeTerpilih']?->nama_periode
            ?? 'Tidak ada periode terpilih';

        $rows = [
            ['REKAP OPERASIONAL MAGANG UPT TIKP'],
            ['Periode', $periode],
            ['Filter Jenjang', $this->data['jenjang']],
            ['Tanggal Ekspor', $this->data['tanggalEkspor']],
            [''],
            ['RINGKASAN STATISTIK'],
            ['Metrik', 'Jumlah'],
            ['Berkas Masuk Pusat', $this->data['totalPengajuan']],
            ['Antrean Wawancara (Terverifikasi)', $this->data['antreanWawancara']],
            ['Sedang Proses Wawancara', $this->data['jadwalWawancara']],
            ['Peserta Diterima', $this->data['pesertaDiterima']],
            ['Ditolak / Gugur', $this->data['pesertaDitolak']],
            ['Persentase Diterima (%)', $this->data['persentaseDiterima'] . '%'],
            [''],
            ['KOMPOSISI JENJANG PENDIDIKAN'],
            ['Jenjang', 'Jumlah Peserta'],
            ['MAHASISWA', $this->data['komposisiJenjang']['MAHASISWA'] ?? 0],
            ['SMK', $this->data['komposisiJenjang']['SMK'] ?? 0],
            [''],
            ['DISTRIBUSI PER BAGIAN / SEKSI UPT TIKP'],
            ['Sub-Unit Penempatan', 'Total Pendaftar'],
        ];

        foreach ($this->data['distribusiBidang'] as $bidang) {
            $rows[] = [
                $bidang->nama_sub_unit ?? 'Belum Ditentukan',
                (int) ($bidang->total_pendaftar ?? 0),
            ];
        }

        return $rows;
    }

    public function title(): string
    {
        return 'Ringkasan UPT';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 46,
            'B' => 24,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastDistributionRow = max(
                    21,
                    21 + count($this->data['distribusiBidang'])
                );

                $sheet->mergeCells('A1:B1');
                foreach (['A6:B6', 'A15:B15', 'A20:B20'] as $range) {
                    $sheet->mergeCells($range);
                    $sheet->getStyle($range)->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'color' => ['rgb' => '1F1F1F'],
                        ],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'D9EAF7'],
                        ],
                    ]);
                }

                $sheet->getStyle('A1:B1')->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'size' => 16,
                        'color' => ['rgb' => 'FFFFFF'],
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '1F4E78'],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(30);
                $sheet->getStyle('A2:A4')->getFont()->setBold(true);

                foreach (['A7:B7', 'A16:B16', 'A21:B21'] as $range) {
                    $sheet->getStyle($range)->applyFromArray([
                        'font' => [
                            'bold' => true,
                            'color' => ['rgb' => 'FFFFFF'],
                        ],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => '2F75B5'],
                        ],
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical' => Alignment::VERTICAL_CENTER,
                            'wrapText' => true,
                        ],
                    ]);
                }

                $grid = [
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'D9E1F2'],
                        ],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                ];

                foreach ([
                    'A7:B13',
                    'A16:B18',
                    "A21:B{$lastDistributionRow}",
                ] as $range) {
                    $sheet->getStyle($range)->applyFromArray($grid);
                }

                $sheet->getStyle('B8:B12')->getNumberFormat()->setFormatCode('0');
                $sheet->getStyle('B17:B18')->getNumberFormat()->setFormatCode('0');
                if ($lastDistributionRow >= 22) {
                    $sheet->getStyle("B22:B{$lastDistributionRow}")
                        ->getNumberFormat()
                        ->setFormatCode('0');
                }

                $sheet->getStyle('B8:B13')->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('B17:B18')->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                if ($lastDistributionRow >= 22) {
                    $sheet->getStyle("B22:B{$lastDistributionRow}")->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }
                $sheet->getStyle('A2:B4')->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->setAutoFilter("A21:B{$lastDistributionRow}");
            },
        ];
    }
}
