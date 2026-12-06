<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithFreezePane;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class FormattedReportSheet implements FromArray, WithColumnFormatting, WithColumnWidths, WithEvents, WithFreezePane, WithTitle
{
    public function __construct(
        private readonly string $reportTitle,
        private readonly string $sheetTitle,
        private readonly array $metadataRows,
        private readonly array $headings,
        private readonly array $dataRows,
        private readonly array $widths,
        private readonly array $centerColumns = [],
        private readonly array $numberColumns = [],
        private readonly ?int $tableHeaderHeight = null,
        private readonly bool $autoFitDataRows = false
    ) {}

    public function array(): array
    {
        return array_merge(
            [[$this->reportTitle]],
            $this->metadataRows,
            [['']],
            [$this->headings],
            $this->dataRows
        );
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }

    public function freezePane(): string
    {
        return 'A'.($this->headerRow() + 1);
    }

    public function columnFormats(): array
    {
        $formats = [];

        foreach (range(1, count($this->headings)) as $index) {
            $column = Coordinate::stringFromColumnIndex($index);
            $formats[$column] = in_array($column, $this->numberColumns, true)
                ? '0'
                : '@';
        }

        return $formats;
    }

    public function columnWidths(): array
    {
        return $this->widths;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastColumn = Coordinate::stringFromColumnIndex(count($this->headings));
                $headerRow = $this->headerRow();
                $lastRow = max($headerRow, $sheet->getHighestRow());

                $sheet->mergeCells("A1:{$lastColumn}1");
                $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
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

                if ($this->metadataRows !== []) {
                    $lastMetadataRow = count($this->metadataRows) + 1;
                    $sheet->getStyle("A2:A{$lastMetadataRow}")->getFont()->setBold(true);
                    $sheet->getStyle("A2:B{$lastMetadataRow}")->getAlignment()
                        ->setVertical(Alignment::VERTICAL_CENTER);
                }

                $tableRange = "A{$headerRow}:{$lastColumn}{$lastRow}";
                $sheet->getStyle($tableRange)->applyFromArray([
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
                ]);
                $sheet->getStyle("A{$headerRow}:{$lastColumn}{$headerRow}")->applyFromArray([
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
                if ($this->tableHeaderHeight !== null) {
                    $sheet->getRowDimension($headerRow)
                        ->setRowHeight($this->tableHeaderHeight);
                }

                if ($lastRow > $headerRow) {
                    $firstDataRow = $headerRow + 1;
                    foreach ($this->centerColumns as $column) {
                        $sheet->getStyle("{$column}{$firstDataRow}:{$column}{$lastRow}")
                            ->getAlignment()
                            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    }

                    if ($this->autoFitDataRows) {
                        for ($row = $firstDataRow; $row <= $lastRow; $row++) {
                            $sheet->getRowDimension($row)->setRowHeight(-1);
                        }
                    }
                }

                $sheet->setAutoFilter($tableRange);
            },
        ];
    }

    private function headerRow(): int
    {
        return count($this->metadataRows) + 3;
    }
}
