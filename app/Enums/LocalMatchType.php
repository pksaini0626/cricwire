<?php

namespace App\Enums;

use Illuminate\Validation\Rule;

enum LocalMatchType: string
{
    case TEST = 'test';
    case T20 = 't20';
    case ODI = 'odi';
    case LOCAL = 'local';

    public function label(): string
    {
        return match ($this) {
            self::TEST => 'Test Match',
            self::T20 => 'T20',
            self::ODI => 'One Day',
            self::LOCAL => 'Local Tournament Match',
        };
    }

    /**
     * Fixed or default max overs; null for unlimited (Test).
     */
    public function maxOvers(?int $selectedOvers = null): ?int
    {
        return match ($this) {
            self::TEST => null,
            self::T20 => 20,
            self::ODI => 50,
            self::LOCAL => $selectedOvers,
        };
    }

    public function maxInningsPerTeam(): int
    {
        return $this === self::TEST ? 2 : 1;
    }

    public function hasOverLimit(): bool
    {
        return $this !== self::TEST;
    }

    public static function allowedLocalOvers(): array
    {
        return range(5, 15);
    }

    public static function oversValidationRules(string $matchType): array
    {
        return match ($matchType) {
            self::TEST->value => ['nullable', 'prohibited'],
            self::T20->value => ['required', 'integer', Rule::in([20])],
            self::ODI->value => ['required', 'integer', Rule::in([50])],
            self::LOCAL->value => ['required', 'integer', 'min:5', 'max:15'],
            default => ['nullable'],
        };
    }

    /**
     * Format overs display: e.g. "45.2 overs" for Test, "12.3 / 20 overs" for limited-overs.
     */
    public function formatOvers(int $completedOvers, int $ballsInCurrentOver, ?int $selectedOvers = null): string
    {
        $normalizedOvers = $completedOvers + intdiv($ballsInCurrentOver, 6);
        $normalizedBalls = $ballsInCurrentOver % 6;
        $current = "{$normalizedOvers}.{$normalizedBalls}";

        if ($this === self::TEST) {
            return "{$current} overs";
        }

        $max = $this->maxOvers($selectedOvers);

        return $max !== null ? "{$current} / {$max} overs" : "{$current} overs";
    }
}
