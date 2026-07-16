<?php

namespace App\Console\Commands;

use App\DTO\TeamStatisticsDTO;
use App\Exports\LaLigaStatisticsWorkbookExport;
use App\Services\LaLigaStatsService;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use RuntimeException;

class GenerateLaLigaStats extends Command
{
    protected $signature = 'laliga:stats';

    protected $description = 'Generate La Liga 2024 yellow card and corner statistics.';

    public function __construct(
        private readonly LaLigaStatsService $laLigaStatsService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $fixtures = $this->laLigaStatsService->getCompletedFixtures();
        } catch (RuntimeException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($fixtures->isEmpty()) {
            $this->components->warn('No completed La Liga fixtures were found for season 2024.');

            return self::SUCCESS;
        }

        $this->line(sprintf('Found %d completed fixtures. Fetching per-fixture statistics...', $fixtures->count()));
        $this->output->progressStart($fixtures->count());

        $results = $this->laLigaStatsService->generateStatistics(
            $fixtures,
            fn () => $this->output->progressAdvance(),
        );

        $this->output->progressFinish();
        $this->newLine();

        /** @var Collection<int, TeamStatisticsDTO> $yellowCards */
        $yellowCards = $results['yellow_cards'];
        /** @var Collection<int, TeamStatisticsDTO> $corners */
        $corners = $results['corners'];

        $this->renderYellowCardsTable($yellowCards);
        $this->newLine();
        $this->renderCornersTable($corners);

        Excel::store(
            new LaLigaStatisticsWorkbookExport($yellowCards, $corners),
            'laliga_statistics.xlsx',
            'local',
        );

        $this->newLine();
        $this->line('Export saved to storage/app/laliga_statistics.xlsx');

        return self::SUCCESS;
    }

    private function renderYellowCardsTable(Collection $teams): void
    {
        $this->table(
            ['Rank', 'Team', 'Matches Played', 'Total Yellow Cards', 'Average Yellow Cards'],
            $teams->values()->map(fn (TeamStatisticsDTO $team, int $index): array => [
                $index + 1,
                $team->teamName,
                $team->matchesPlayed,
                $team->totalYellowCards,
                number_format($team->averageYellowCardsPerMatch(), 2),
            ])->all(),
        );
    }

    private function renderCornersTable(Collection $teams): void
    {
        $this->table(
            ['Rank', 'Team', 'Matches Played', 'Total Corners'],
            $teams->values()->map(fn (TeamStatisticsDTO $team, int $index): array => [
                $index + 1,
                $team->teamName,
                $team->matchesPlayed,
                $team->totalCorners,
            ])->all(),
        );
    }
}
