<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class DashboardUptExport implements Export, WithMultipleSheets
{
    public function __construct(
        private readonly array $data,
        private readonly array $applicationRows
    ) {
    }

    public function sheets(): array
    {
        return [
            new DashboardUptSummarySheet($this->data),
            new DashboardUptApplicationsSheet($this->data, $this->applicationRows),
        ];
    }
}
