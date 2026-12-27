<?php

namespace App\Services;

use App\Models\User;

class ProfileCompletionService
{
    public const DEFAULT_AVATAR_PATH = 'images/default-avatar.png';

    /**
     * Determine whether the user has an uploaded/custom profile photo
     * (excluding null, empty, and the default fallback avatar).
     */
    public static function hasUploadedPhoto(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        $avatar = trim((string) ($user->avatar ?? ''));
        if ($avatar === '') {
            return false;
        }

        return !str_contains($avatar, 'default-avatar.png')
            && !str_contains($avatar, 'default-avatar.svg');
    }

    /**
     * Resolve display avatar URL for a user, falling back to the default avatar PNG.
     */
    public static function avatarUrl(?User $user): string
    {
        if (self::hasUploadedPhoto($user)) {
            $avatar = trim((string) $user->avatar);
            if (str_starts_with($avatar, 'http://') || str_starts_with($avatar, 'https://')) {
                return $avatar;
            }
            if (str_starts_with($avatar, '/')) {
                return asset(ltrim($avatar, '/'));
            }
            return asset('storage/' . ltrim($avatar, '/'));
        }

        return asset(self::DEFAULT_AVATAR_PATH);
    }

    /**
     * Calculate profile completion percentage and next missing item.
     *
     * Core items (7 total):
     * 1. Uploaded photo
     * 2. Username
     * 3. Playing role
     * 4. Location (state + district/city together)
     * 5. Contact number (whatsapp_number)
     * 6. Age
     * 7. Playing style (conditional on playing role)
     *
     * @return array{percentage: int, completed: int, total: int, is_complete: bool, missing: array<int, string>, next_missing: ?string}
     */
    public function calculate(?User $user): array
    {
        if (!$user) {
            return [
                'percentage' => 0,
                'completed' => 0,
                'total' => 7,
                'is_complete' => false,
                'missing' => ['Add your profile photo'],
                'next_missing' => 'Add your profile photo',
            ];
        }

        $role = strtolower(trim((string) ($user->playing_role ?? '')));
        $hasBattingStyle = trim((string) ($user->batting_style ?? '')) !== '';
        $hasBowlingStyle = trim((string) ($user->bowling_style ?? '')) !== '';

        $styleComplete = match ($role) {
            'batsman', 'wicket_keeper' => $hasBattingStyle,
            'bowler' => $hasBowlingStyle,
            'all_rounder' => $hasBattingStyle && $hasBowlingStyle,
            default => $hasBattingStyle || $hasBowlingStyle,
        };

        $styleMissingLabel = match ($role) {
            'batsman', 'wicket_keeper' => 'Add your batting style',
            'bowler' => 'Add your bowling style',
            'all_rounder' => !$hasBattingStyle
                ? 'Add your batting style'
                : 'Add your bowling style',
            default => 'Add your playing style',
        };

        $checks = [
            ['done' => self::hasUploadedPhoto($user), 'label' => 'Add your profile photo'],
            ['done' => trim((string) ($user->captain_username ?? '')) !== '', 'label' => 'Set your username'],
            ['done' => $role !== '', 'label' => 'Add your playing role'],
            ['done' => trim((string) ($user->state ?? '')) !== '' && trim((string) ($user->city ?? '')) !== '', 'label' => 'Add your city'],
            ['done' => trim((string) ($user->whatsapp_number ?? '')) !== '', 'label' => 'Add your contact number'],
            ['done' => !empty($user->age) && (int) $user->age > 0, 'label' => 'Add your age'],
            ['done' => $styleComplete, 'label' => $styleMissingLabel],
        ];

        $total = count($checks);
        $completed = 0;
        $missing = [];

        foreach ($checks as $check) {
            if ($check['done']) {
                $completed++;
            } else {
                $missing[] = $check['label'];
            }
        }

        $percentage = (int) round(($completed / $total) * 100);

        return [
            'percentage' => $percentage,
            'completed' => $completed,
            'total' => $total,
            'is_complete' => $completed === $total,
            'missing' => $missing,
            'next_missing' => $missing[0] ?? null,
        ];
    }
}
