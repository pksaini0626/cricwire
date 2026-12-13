<?php

namespace App\Support;

class LocalMatchConfig
{
    public const PRESET_OVERS = [5, 6, 8, 10, 12, 15, 20, 50];

    public const MATCH_TYPES = [
        'Box Cricket',
        'Limited Overs',
        'Test Match',
        'Pair Cricket',
        'The Hundred',
        'T20',
        'ODI',
    ];

    public static function defaultsFor(string $matchType, bool $isTournament = false): array
    {
        return match ($matchType) {
            'Test Match' => [
                'max_overs' => null,
                'max_balls' => null,
                'pairs_count' => null,
                'overs_per_pair' => null,
                'innings_per_team' => 2,
                'fixed_overs' => true,
            ],
            'T20' => [
                'max_overs' => 20,
                'max_balls' => null,
                'pairs_count' => null,
                'overs_per_pair' => null,
                'innings_per_team' => 1,
                'fixed_overs' => true,
            ],
            'ODI' => [
                'max_overs' => 50,
                'max_balls' => null,
                'pairs_count' => null,
                'overs_per_pair' => null,
                'innings_per_team' => 1,
                'fixed_overs' => true,
            ],
            'Box Cricket' => [
                'max_overs' => 6,
                'min_overs' => 4,
                'max_overs_limit' => 8,
                'max_balls' => null,
                'pairs_count' => null,
                'overs_per_pair' => null,
                'innings_per_team' => 1,
                'fixed_overs' => false,
            ],
            'Pair Cricket' => [
                'max_overs' => null,
                'max_balls' => null,
                'pairs_count' => 4,
                'min_pairs' => 2,
                'max_pairs' => 6,
                'overs_per_pair' => 3,
                'min_overs_per_pair' => 2,
                'max_overs_per_pair' => 5,
                'innings_per_team' => 1,
                'fixed_overs' => false,
            ],
            'The Hundred' => [
                'max_overs' => null,
                'max_balls' => 100,
                'pairs_count' => null,
                'overs_per_pair' => null,
                'innings_per_team' => 1,
                'fixed_overs' => true,
            ],
            default => [ // Limited Overs
                'max_overs' => $isTournament ? 10 : 20,
                'min_overs' => 5,
                'max_overs_limit' => $isTournament ? 15 : 50,
                'max_balls' => null,
                'pairs_count' => null,
                'overs_per_pair' => null,
                'innings_per_team' => 1,
                'fixed_overs' => false,
            ],
        };
    }
}
