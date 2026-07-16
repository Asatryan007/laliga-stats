<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class LaLigaStatisticsWorkbookExport implements WithMultipleSheets
{
    public function __construct(
        private readonly Collection $yellowCards,
        private readonly Collection $corners,
    ) {
    }

    public function sheets(): array
    {
        return [
            new YellowCardsExport($this->yellowCards),
            new CornersExport($this->corners),
        ];
    }
}
