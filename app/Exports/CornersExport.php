<?php

namespace App\Exports;

use App\DTO\TeamStatisticsDTO;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class CornersExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
{
    public function __construct(
        private readonly Collection $teams,
    ) {
    }

    public function array(): array
    {
        return $this->teams
            ->values()
            ->map(fn (TeamStatisticsDTO $team, int $index): array => [
                'Rank' => $index + 1,
                'Team' => $team->teamName,
                'Matches Played' => $team->matchesPlayed,
                'Total Corners' => $team->totalCorners,
            ])
            ->all();
    }

    public function headings(): array
    {
        return [
            'Rank',
            'Team',
            'Matches Played',
            'Total Corners',
        ];
    }

    public function title(): string
    {
        return 'Total Corners by Team';
    }
}
