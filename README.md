# La Liga 2024 Statistics

Laravel 12 console application that downloads 2024 La Liga fixture data from API-Football v3, calculates team yellow-card and corner statistics, prints ranked tables, and exports a two-sheet Excel workbook.

## Requirements

- PHP 8.2+ in this workspace. Your original requirement said PHP 8.3+, but the current environment is PHP 8.2.32.
- Composer
- API-Football v3 API key

## Installation

1. Install dependencies:

   ```bash
   composer install
   ```

2. Copy the environment file if needed:

   ```bash
   cp .env.example .env
   ```

3. Set your API-Football credentials in `.env`:

   ```dotenv
   API_FOOTBALL_URL=https://v3.football.api-sports.io
   API_FOOTBALL_KEY=your_api_key_here
   API_FOOTBALL_LEAGUE_ID=140
   API_FOOTBALL_SEASON=2024
   ```

4. Generate an app key if this is a fresh environment:

   ```bash
   php artisan key:generate
   ```

## Run the statistics command

```bash
php artisan laliga:stats
```

The command:

- fetches all 2024 La Liga fixtures
- keeps only completed matches
- downloads per-fixture statistics
- aggregates yellow cards and corners for home and away teams
- prints both ranked tables in the console
- exports an Excel workbook to `storage/app/laliga_statistics.xlsx`

## Excel output

The workbook contains two sheets:

1. `Average Yellow Cards by Team`
2. `Total Corners by Team`

## Architecture

- `App\Services\ApiFootballService` handles HTTP access, retries, caching, and API error logging.
- `App\Services\LaLigaStatsService` handles fixture filtering, statistics extraction, aggregation, and ranking.
- `App\DTO\TeamStatisticsDTO` is the data contract for computed team statistics.
- `App\Console\Commands\GenerateLaLigaStats` orchestrates the workflow and console output.
- `App\Exports\*` contains Excel sheet exports and the workbook export wrapper.

## Caching

API responses are cached through Laravel Cache using the `file` cache store by default:

```dotenv
API_FOOTBALL_CACHE_STORE=file
API_FOOTBALL_CACHE_TTL=21600
```

That avoids repeated API calls and does not depend on the default database cache driver.

## Tests

Run:

```bash
php artisan test
```

Included tests cover:

- statistics aggregation and ranking
- command output and workbook export dispatch

## Assumptions

- La Liga uses the official API-Football league ID `140`.
- The target season is `2024`.
- Only fixtures with status `FT`, `AET`, or `PEN` are treated as completed.
- If a fixture is missing either `Yellow Cards` or `Corner Kicks` statistics for either team, that fixture is skipped and logged.
- Yellow-card averages are shown to two decimal places in console and Excel output.
