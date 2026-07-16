<?php

namespace App\Exports;

use App\DTO\TeamStatisticsDTO;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class YellowCardsExport implements FromArray, ShouldAutoSize, WithHeadings, WithTitle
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
                'Total Yellow Cards' => $team->totalYellowCards,
                'Average Yellow Cards' => round($team->averageYellowCardsPerMatch(), 2),
            ])
            ->all();
    }

    public function headings(): array
    {
        return [
            'Rank',
            'Team',
            'Matches Played',
            'Total Yellow Cards',
            'Average Yellow Cards',
        ];
    }

    public function title(): string
    {
        return 'Average Yellow Cards by Team';
    }
}
