<?php

namespace Tests\Feature;

use App\DTO\TeamStatisticsDTO;
use App\Services\LaLigaStatsService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Mockery;
use Tests\TestCase;

class GenerateLaLigaStatsCommandTest extends TestCase
{
    public function test_command_renders_tables_and_stores_workbook(): void
    {
        Excel::fake();

        $service = Mockery::mock(LaLigaStatsService::class);

        $service->shouldReceive('getCompletedFixtures')
            ->once()
            ->andReturn(collect([
                ['fixture' => ['id' => 101, 'status' => ['short' => 'FT']]],
            ]));

        $service->shouldReceive('generateStatistics')
            ->once()
            ->andReturn([
                'yellow_cards' => new Collection([
                    new TeamStatisticsDTO(1, 'Barcelona', 2, 7, 10),
                ]),
                'corners' => new Collection([
                    new TeamStatisticsDTO(1, 'Barcelona', 2, 7, 10),
                ]),
            ]);

        $this->app->instance(LaLigaStatsService::class, $service);

        $this->artisan('laliga:stats')
            ->expectsOutput('Found 1 completed fixtures. Fetching per-fixture statistics...')
            ->expectsTable(
                ['Rank', 'Team', 'Matches Played', 'Total Yellow Cards', 'Average Yellow Cards'],
                [
                    [1, 'Barcelona', 2, 7, '3.50'],
                ]
            )
            ->expectsTable(
                ['Rank', 'Team', 'Matches Played', 'Total Corners'],
                [
                    [1, 'Barcelona', 2, 10],
                ]
            )
            ->expectsOutput('Export saved to storage/app/laliga_statistics.xlsx')
            ->assertSuccessful();

        Excel::assertStored('laliga_statistics.xlsx', 'local');
    }

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }
}
