<?php

namespace App\DTO;

final readonly class TeamStatisticsDTO
{
    public function __construct(
        public int $teamId,
        public string $teamName,
        public int $matchesPlayed,
        public int $totalYellowCards,
        public int $totalCorners,
    ) {
    }

    public function averageYellowCardsPerMatch(): float
    {
        if ($this->matchesPlayed === 0) {
            return 0.0;
        }

        return $this->totalYellowCards / $this->matchesPlayed;
    }
}
