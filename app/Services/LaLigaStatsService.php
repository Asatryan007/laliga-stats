<?php

namespace App\Services;

use App\DTO\TeamStatisticsDTO;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class LaLigaStatsService
{
    private const COMPLETED_MATCH_STATUSES = ['FT', 'AET', 'PEN'];

    public function __construct(
        private readonly ApiFootballService $apiFootballService,
    ) {
    }

    public function getCompletedFixtures(): Collection
    {
        return $this->apiFootballService
            ->getLeagueFixtures(
                (int) config('api-football.league_id', 140),
                (int) config('api-football.season', 2024),
            )
            ->filter(fn (array $fixture): bool => $this->isCompletedFixture($fixture))
            ->values();
    }

    /**
     * @param  callable|null  $progressCallback  fn(array $fixture, int $processed, int $total): void
     * @return array{
     *     yellow_cards: \Illuminate\Support\Collection<int, TeamStatisticsDTO>,
     *     corners: \Illuminate\Support\Collection<int, TeamStatisticsDTO>
     * }
     */
    public function generateStatistics(Collection $fixtures, ?callable $progressCallback = null): array
    {
        $aggregated = [];
        $processed = 0;
        $total = $fixtures->count();

        foreach ($fixtures as $fixture) {
            $processed++;

            $statistics = $this->loadFixtureStatistics((int) data_get($fixture, 'fixture.id'));

            if ($statistics === null) {
                $progressCallback?->__invoke($fixture, $processed, $total);

                continue;
            }

            $homeTeam = $this->extractTeamStatisticPayload($statistics, 0);
            $awayTeam = $this->extractTeamStatisticPayload($statistics, 1);

            if ($homeTeam === null || $awayTeam === null) {
                Log::warning('Skipping fixture because required statistics are missing.', [
                    'fixture_id' => data_get($fixture, 'fixture.id'),
                ]);

                $progressCallback?->__invoke($fixture, $processed, $total);

                continue;
            }

            $this->recordTeamStats($aggregated, $homeTeam);
            $this->recordTeamStats($aggregated, $awayTeam);

            $progressCallback?->__invoke($fixture, $processed, $total);
        }

        $teamStatistics = collect($aggregated)
            ->map(fn (array $team): TeamStatisticsDTO => new TeamStatisticsDTO(
                teamId: $team['team_id'],
                teamName: $team['team_name'],
                matchesPlayed: $team['matches_played'],
                totalYellowCards: $team['total_yellow_cards'],
                totalCorners: $team['total_corners'],
            ));

        return [
            'yellow_cards' => $teamStatistics
                ->sort(function (TeamStatisticsDTO $left, TeamStatisticsDTO $right): int {
                    $averageComparison = $right->averageYellowCardsPerMatch() <=> $left->averageYellowCardsPerMatch();

                    if ($averageComparison !== 0) {
                        return $averageComparison;
                    }

                    $yellowCardsComparison = $right->totalYellowCards <=> $left->totalYellowCards;

                    if ($yellowCardsComparison !== 0) {
                        return $yellowCardsComparison;
                    }

                    return strnatcasecmp($left->teamName, $right->teamName);
                })
                ->values(),
            'corners' => $teamStatistics
                ->sort(function (TeamStatisticsDTO $left, TeamStatisticsDTO $right): int {
                    $cornersComparison = $right->totalCorners <=> $left->totalCorners;

                    if ($cornersComparison !== 0) {
                        return $cornersComparison;
                    }

                    $matchesComparison = $right->matchesPlayed <=> $left->matchesPlayed;

                    if ($matchesComparison !== 0) {
                        return $matchesComparison;
                    }

                    return strnatcasecmp($left->teamName, $right->teamName);
                })
                ->values(),
        ];
    }

    private function isCompletedFixture(array $fixture): bool
    {
        return in_array(
            data_get($fixture, 'fixture.status.short'),
            self::COMPLETED_MATCH_STATUSES,
            true,
        );
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    private function loadFixtureStatistics(int $fixtureId): ?array
    {
        try {
            $statistics = $this->apiFootballService->getFixtureStatistics($fixtureId);
        } catch (RuntimeException $exception) {
            Log::warning('Skipping fixture after statistics request failure.', [
                'fixture_id' => $fixtureId,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }

        if (count($statistics) < 2) {
            Log::warning('Skipping fixture because team statistics payload is incomplete.', [
                'fixture_id' => $fixtureId,
                'teams_in_payload' => count($statistics),
            ]);

            return null;
        }

        return $statistics;
    }

    /**
     * @param  array<int, array<string, mixed>>  $statistics
     * @return array<string, int|string>|null
     */
    private function extractTeamStatisticPayload(array $statistics, int $index): ?array
    {
        $teamStatistics = $statistics[$index] ?? null;

        if (! is_array($teamStatistics)) {
            return null;
        }

        $yellowCards = $this->extractStatisticValue((array) data_get($teamStatistics, 'statistics', []), 'Yellow Cards');
        $corners = $this->extractStatisticValue((array) data_get($teamStatistics, 'statistics', []), 'Corner Kicks');

        if ($yellowCards === null || $corners === null) {
            return null;
        }

        return [
            'team_id' => (int) data_get($teamStatistics, 'team.id'),
            'team_name' => (string) data_get($teamStatistics, 'team.name'),
            'yellow_cards' => $yellowCards,
            'corners' => $corners,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $statistics
     */
    private function extractStatisticValue(array $statistics, string $type): ?int
    {
        $match = collect($statistics)->first(
            fn (array $stat): bool => data_get($stat, 'type') === $type
        );

        if ($match === null) {
            return null;
        }

        $value = data_get($match, 'value');

        if ($value === null || $value === '') {
            return 0;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return (int) $value;
        }

        if (is_string($value) && preg_match('/-?\d+/', $value, $matches) === 1) {
            return (int) $matches[0];
        }

        return null;
    }

    /**
     * @param  array<int, array<string, int|string>>  $aggregated
     * @param  array<string, int|string>  $teamPayload
     */
    private function recordTeamStats(array &$aggregated, array $teamPayload): void
    {
        $teamId = (int) $teamPayload['team_id'];

        if (! array_key_exists($teamId, $aggregated)) {
            $aggregated[$teamId] = [
                'team_id' => $teamId,
                'team_name' => (string) $teamPayload['team_name'],
                'matches_played' => 0,
                'total_yellow_cards' => 0,
                'total_corners' => 0,
            ];
        }

        $aggregated[$teamId]['matches_played']++;
        $aggregated[$teamId]['total_yellow_cards'] += (int) $teamPayload['yellow_cards'];
        $aggregated[$teamId]['total_corners'] += (int) $teamPayload['corners'];
    }
}
