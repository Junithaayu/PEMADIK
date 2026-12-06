<?php

namespace Tests\Feature;

use Carbon\Carbon;
use Tests\TestCase;

class DateLocaleTest extends TestCase
{
    public function test_application_and_carbon_use_indonesian_month_names(): void
    {
        $this->assertSame('id', config('app.locale'));

        $monthNames = array_map(
            fn (int $month) => Carbon::create(2026, $month, 5)->translatedFormat('F'),
            range(1, 12)
        );

        $this->assertSame([
            'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni',
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember',
        ], $monthNames);
    }
}
