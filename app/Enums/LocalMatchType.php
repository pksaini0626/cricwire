<?php

namespace App\Enums;

enum LocalMatchType: string
{
    case BOX_CRICKET = 'box_cricket';
    case LIMITED_OVERS = 'limited_overs';
    case TEST_MATCH = 'test_match';
    case PAIR_CRICKET = 'pair_cricket';
    case THE_HUNDRED = 'the_hundred';

    public function label(): string
    {
        return match ($this) {
            self::BOX_CRICKET => 'Box Cricket',
            self::LIMITED_OVERS => 'Limited Overs',
            self::TEST_MATCH => 'Test Match',
            self::PAIR_CRICKET => 'Pair Cricket',
            self::THE_HUNDRED => 'The Hundred',
        };
    }

    public function maxOvers(?int $selectedOvers = null, ?int $pairsCount = null, ?int $oversPerPair = null): ?int
    {
        return match ($this) {
            self::BOX_CRICKET => $selectedOvers ?? 6,
            self::LIMITED_OVERS => $selectedOvers ?? 20,
            self::TEST_MATCH => null,
            self::PAIR_CRICKET => ($pairsCount && $oversPerPair) ? ($pairsCount * $oversPerPair) : ($selectedOvers ?? 12),
            self::THE_HUNDRED => null,
        };
    }

    public function maxBalls(): ?int
    {
        return $this === self::THE_HUNDRED ? 100 : null;
    }

    public function maxInningsPerTeam(): int
    {
        return $this === self::TEST_MATCH ? 2 : 1;
    }

    public function hasOverLimit(): bool
    {
        return !in_array($this, [self::TEST_MATCH, self::THE_HUNDRED], true);
    }

    public function usesBalls(): bool
    {
        return $this === self::THE_HUNDRED;
    }

    public static function limitedOversPresets(): array
    {
        return [
            5 => '5 Overs',
            6 => '6 Overs',
            8 => '8 Overs',
            10 => '10 Overs',
            12 => '12 Overs',
            15 => '15 Overs',
            20 => '20 Overs (T20)',
            50 => '50 Overs (ODI)',
        ];
    }

    public static function oversValidationRules(string $matchType): array
    {
        return match ($matchType) {
            self::TEST_MATCH->value => ['nullable', 'prohibited'],
            self::BOX_CRICKET->value => ['required', 'integer', 'min:4', 'max:8'],
            self::LIMITED_OVERS->value => ['required', 'integer', 'min:5', 'max:50'],
            self::PAIR_CRICKET->value => ['nullable', 'integer'],
            self::THE_HUNDRED->value => ['nullable', 'prohibited'],
            default => ['nullable'],
        };
    }

    /**
     * Format overs display: e.g. "45.2 overs" for Test, "12.3 / 15 overs" for limited-overs.
     * After 19.6 it becomes 20.0, never 19.7.
     */
    public function formatOvers(int $completedOvers, int $ballsInCurrentOver, ?int $selectedOvers = null): string
    {
        if ($this === self::THE_HUNDRED) {
            $totalBalls = ($completedOvers * 6) + $ballsInCurrentOver;
            return $this->formatBalls($totalBalls);
        }

        $normalizedOvers = $completedOvers + intdiv($ballsInCurrentOver, 6);
        $normalizedBalls = $ballsInCurrentOver % 6;
        $current = "{$normalizedOvers}.{$normalizedBalls}";

        if ($this === self::TEST_MATCH) {
            return "{$current} overs";
        }

        $max = $this->maxOvers($selectedOvers);

        return $max !== null ? "{$current} / {$max} overs" : "{$current} overs";
    }

    public function formatBalls(int $ballsBowled): string
    {
        $left = max(0, 100 - $ballsBowled);
        return "{$left} balls left ({$ballsBowled} balls bowled)";
    }
}
