<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ApiFootballService
{
    public function getLeagueFixtures(int $leagueId, int $season): Collection
    {
        $response = $this->request('/fixtures', [
            'league' => $leagueId,
            'season' => $season,
        ], cacheKey: "fixtures.{$leagueId}.{$season}");

        return collect($response['response'] ?? []);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getFixtureStatistics(int $fixtureId): array
    {
        $response = $this->request('/fixtures/statistics', [
            'fixture' => $fixtureId,
        ], cacheKey: "fixture-statistics.{$fixtureId}");

        return $response['response'] ?? [];
    }

    /**
     * @return array<string, mixed>
     */
    protected function request(string $endpoint, array $query, string $cacheKey): array
    {
        $ttl = (int) config('api-football.cache_ttl', 3600);
        $store = (string) config('api-football.cache_store', 'file');

        return Cache::store($store)->remember(
            $cacheKey,
            now()->addSeconds($ttl),
            fn (): array => $this->sendRequest($endpoint, $query),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function sendRequest(string $endpoint, array $query): array
    {
        $baseUrl = rtrim((string) config('api-football.base_url'), '/');
        $apiKey = (string) config('api-football.key');

        if ($baseUrl === '' || $apiKey === '') {
            throw new RuntimeException('API-Football credentials are not configured.');
        }

        try {
            return Http::baseUrl($baseUrl)
                ->timeout((int) config('api-football.timeout', 30))
                ->retry(
                    (int) config('api-football.retry_times', 3),
                    (int) config('api-football.retry_sleep_ms', 1000),
                    function (\Exception $exception, $request) {
                        if (! $exception instanceof RequestException) {
                            return $exception instanceof ConnectionException;
                        }

                        $status = $exception->response?->status();

                        return in_array($status, [429, 500, 502, 503, 504], true);
                    },
                    throw: false,
                )
                ->withHeaders([
                    'x-apisports-key' => $apiKey,
                ])
                ->get($endpoint, $query)
                ->throw()
                ->json();
        } catch (RequestException|ConnectionException $exception) {
            Log::error('API-Football request failed.', [
                'endpoint' => $endpoint,
                'query' => $query,
                'message' => $exception->getMessage(),
                'status' => $exception instanceof RequestException ? $exception->response?->status() : null,
            ]);

            throw new RuntimeException(
                sprintf('API-Football request failed for [%s].', $endpoint),
                previous: $exception,
            );
        }
    }
}
