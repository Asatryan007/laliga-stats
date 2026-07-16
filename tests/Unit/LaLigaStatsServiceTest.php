<?php

namespace Tests\Unit;

use App\Services\ApiFootballService;
use App\Services\LaLigaStatsService;
use Illuminate\Support\Collection;
use Tests\TestCase;

class LaLigaStatsServiceTest extends TestCase
{
    public function test_it_calculates_yellow_card_and_corner_statistics(): void
    {
        $apiFootballService = new class extends ApiFootballService
        {
            public function getLeagueFixtures(int $leagueId, int $season): Collection
            {
                return collect([
                    ['fixture' => ['id' => 1, 'status' => ['short' => 'FT']]],
                    ['fixture' => ['id' => 2, 'status' => ['short' => 'FT']]],
                    ['fixture' => ['id' => 3, 'status' => ['short' => 'PST']]],
                ]);
            }

            public function getFixtureStatistics(int $fixtureId): array
            {
                return match ($fixtureId) {
                    1 => [
                        [
                            'team' => ['id' => 1, 'name' => 'Real Madrid'],
                            'statistics' => [
                                ['type' => 'Yellow Cards', 'value' => 3],
                                ['type' => 'Corner Kicks', 'value' => 7],
                            ],
                        ],
                        [
                            'team' => ['id' => 2, 'name' => 'Barcelona'],
                            'statistics' => [
                                ['type' => 'Yellow Cards', 'value' => 5],
                                ['type' => 'Corner Kicks', 'value' => 4],
                            ],
                        ],
                    ],
                    2 => [
                        [
                            'team' => ['id' => 2, 'name' => 'Barcelona'],
                            'statistics' => [
                                ['type' => 'Yellow Cards', 'value' => 2],
                                ['type' => 'Corner Kicks', 'value' => 6],
                            ],
                        ],
                        [
                            'team' => ['id' => 3, 'name' => 'Atletico Madrid'],
                            'statistics' => [
                                ['type' => 'Yellow Cards', 'value' => 4],
                                ['type' => 'Corner Kicks', 'value' => 3],
                            ],
                        ],
                    ],
                    default => [],
                };
            }
        };

        $service = new LaLigaStatsService($apiFootballService);

        $fixtures = $service->getCompletedFixtures();
        $results = $service->generateStatistics($fixtures);

        $yellowCards = $results['yellow_cards'];
        $corners = $results['corners'];

        $this->assertCount(3, $yellowCards);
        $this->assertSame('Atletico Madrid', $yellowCards->first()->teamName);
        $this->assertSame(4, $yellowCards->first()->totalYellowCards);
        $this->assertSame(4.0, $yellowCards->first()->averageYellowCardsPerMatch());

        $this->assertSame('Barcelona', $corners->first()->teamName);
        $this->assertSame(10, $corners->first()->totalCorners);
        $this->assertSame(2, $corners->first()->matchesPlayed);
    }
}
