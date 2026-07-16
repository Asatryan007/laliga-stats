<?php

return [
    'base_url' => env('API_FOOTBALL_URL', 'https://v3.football.api-sports.io'),
    'key' => env('API_FOOTBALL_KEY', ''),
    'league_id' => (int) env('API_FOOTBALL_LEAGUE_ID', 140),
    'season' => (int) env('API_FOOTBALL_SEASON', 2024),
    'timeout' => (int) env('API_FOOTBALL_TIMEOUT', 30),
    'retry_times' => (int) env('API_FOOTBALL_RETRY_TIMES', 3),
    'retry_sleep_ms' => (int) env('API_FOOTBALL_RETRY_SLEEP_MS', 1000),
    'cache_store' => env('API_FOOTBALL_CACHE_STORE', 'file'),
    'cache_ttl' => (int) env('API_FOOTBALL_CACHE_TTL', 21600),
];
