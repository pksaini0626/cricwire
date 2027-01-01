<?php

namespace App\Services;

use App\Models\LocalBall;
use App\Models\LocalMatch;
use App\Models\LocalMatchEdit;
use App\Models\LocalMatchScorer;
use App\Models\LocalMatchUpdate;
use App\Models\User;
use App\Policies\LocalMatchPolicy;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LocalCricketNoteService
{
    public const MAX_BALL_NOTE_LENGTH = 120;
    public const MAX_MATCH_UPDATE_LENGTH = 160;

    public function isOrganiser(User $user, LocalMatch $match): bool
    {
        return app(LocalMatchPolicy::class)->editVenue($user, $match);
    }

    public function isActiveScorer(User $user, LocalMatch $match): bool
    {
        if ($user->is_local_blocked ?? false) {
            return false;
        }

        return LocalMatchScorer::where('local_match_id', $match->id)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->exists();
    }

    public function resolveActorRole(User $user, LocalMatch $match, bool $preferScorer = true): ?string
    {
        if ($preferScorer) {
            if ($this->isActiveScorer($user, $match)) {
                return 'scorer';
            }
            if ($this->isOrganiser($user, $match)) {
                return 'organiser';
            }
        } else {
            if ($this->isOrganiser($user, $match)) {
                return 'organiser';
            }
            if ($this->isActiveScorer($user, $match)) {
                return 'scorer';
            }
        }

        return null;
    }

    public function isEditingLocked(LocalMatch $match): bool
    {
        if ($match->status === LocalMatch::STATUS_COMPLETED || $match->status === LocalMatch::STATUS_CANCELLED) {
            return true;
        }

        return ! empty($match->captain_a_confirmed_at) && ! empty($match->captain_b_confirmed_at);
    }

    public function canManageNotes(User $user, LocalMatch $match): bool
    {
        if ($this->isEditingLocked($match)) {
            return false;
        }

        return $this->resolveActorRole($user, $match) !== null;
    }

    public function canDeleteBallNote(User $user, LocalMatch $match): bool
    {
        return $this->canManageNotes($user, $match);
    }

    /**
     * Sanitize plain text, enforce max length, block clickable URLs, and reject banned words.
     *
     * @throws ValidationException
     */
    public function sanitizeAndValidateText(?string $raw, int $maxLength, bool $required = true, string $field = 'noteText'): string
    {
        $clean = strip_tags((string) ($raw ?? ''));
        $clean = preg_replace('/\s+/u', ' ', trim($clean)) ?? '';

        if ($required && $clean === '') {
            throw ValidationException::withMessages([
                $field => 'Please enter a note or select a quick chip.',
            ]);
        }

        if ($clean === '') {
            return '';
        }

        if (mb_strlen($clean) > $maxLength) {
            throw ValidationException::withMessages([
                $field => "Text cannot exceed {$maxLength} characters.",
            ]);
        }

        if (preg_match('/(https?:\/\/|www\.|\b[a-z0-9-]+\.(com|in|org|net|co|io|xyz|me)\b)/i', $clean)) {
            throw ValidationException::withMessages([
                $field => 'Links and URLs are not allowed.',
            ]);
        }

        $bannedWords = config('local_cricket.banned_words', []);
        foreach ($bannedWords as $word) {
            $word = trim((string) $word);
            if ($word === '') {
                continue;
            }
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/iu', $clean)) {
                throw ValidationException::withMessages([
                    $field => 'Inappropriate or banned words are not allowed.',
                ]);
            }
        }

        return $clean;
    }

    public function saveBallNote(LocalMatch $match, LocalBall $ball, User $user, string $rawNote, bool $preferScorer = true): LocalBall
    {
        if ((int) $ball->local_match_id !== (int) $match->id) {
            abort(403, 'Ball does not belong to this match.');
        }

        if ($this->isEditingLocked($match)) {
            throw ValidationException::withMessages([
                'noteText' => 'Result is confirmed. Ball notes are locked.',
            ]);
        }

        $role = $this->resolveActorRole($user, $match, $preferScorer);
        if (! $role) {
            abort(403, 'Only the active scorer or match organiser can add or edit ball notes.');
        }

        $clean = $this->sanitizeAndValidateText($rawNote, self::MAX_BALL_NOTE_LENGTH, true, 'noteText');
        $isEdit = trim((string) $ball->scorer_note) !== '';

        DB::transaction(function () use ($match, $ball, $user, $role, $clean, $isEdit) {
            $ball->update([
                'scorer_note' => $clean,
                'note_added_by_user_id' => $user->id,
                'note_added_by_role' => $role,
                'note_updated_at' => now(),
            ]);

            $action = $isEdit ? 'Edited ball note' : 'Added ball note';
            $overLabel = "{$ball->over_number}.{$ball->ball_in_over}";
            LocalMatchEdit::create([
                'local_match_id' => $match->id,
                'edited_by_user_id' => $user->id,
                'edit_note' => mb_substr("{$action} ({$role}) on {$overLabel}: {$clean}", 0, 500),
                'created_at' => now(),
            ]);
        });

        $fresh = $ball->fresh();
        app(LocalMatchLiveSnapshotService::class)->publishLiveUpdate($match->fresh(), 'ball_note');

        return $fresh;
    }

    public function deleteBallNote(LocalMatch $match, LocalBall $ball, User $user, bool $preferScorer = true): LocalBall
    {
        if ((int) $ball->local_match_id !== (int) $match->id) {
            abort(403, 'Ball does not belong to this match.');
        }

        if ($this->isEditingLocked($match)) {
            throw ValidationException::withMessages([
                'noteText' => 'Result is confirmed. Ball notes are locked.',
            ]);
        }

        $role = $this->resolveActorRole($user, $match, $preferScorer);
        if (! $role) {
            abort(403, 'Only the active scorer or match organiser can delete ball notes.');
        }

        $previous = (string) $ball->scorer_note;
        DB::transaction(function () use ($match, $ball, $user, $role, $previous) {
            $ball->update([
                'scorer_note' => null,
                'note_added_by_user_id' => null,
                'note_added_by_role' => null,
                'note_updated_at' => null,
            ]);

            if ($previous !== '') {
                $overLabel = "{$ball->over_number}.{$ball->ball_in_over}";
                LocalMatchEdit::create([
                    'local_match_id' => $match->id,
                    'edited_by_user_id' => $user->id,
                    'edit_note' => mb_substr("Deleted ball note ({$role}) on {$overLabel}: {$previous}", 0, 500),
                    'created_at' => now(),
                ]);
            }
        });

        $fresh = $ball->fresh();
        app(LocalMatchLiveSnapshotService::class)->publishLiveUpdate($match->fresh(), 'ball_note');

        return $fresh;
    }

    public function saveMatchUpdate(LocalMatch $match, User $user, string $type, ?string $rawMessage, ?int $editingUpdateId = null, bool $preferScorer = true): LocalMatchUpdate
    {
        if ($this->isEditingLocked($match)) {
            throw ValidationException::withMessages([
                'matchUpdateMessage' => 'Result is confirmed. Match updates are locked.',
            ]);
        }

        $role = $this->resolveActorRole($user, $match, $preferScorer);
        if (! $role) {
            abort(403, 'Only the active scorer or match organiser can manage match updates.');
        }

        $allowedTypes = array_keys(config('local_cricket.match_update_types', []));
        if (! in_array($type, $allowedTypes, true)) {
            throw ValidationException::withMessages([
                'matchUpdateType' => 'Please select a valid update type.',
            ]);
        }

        $cleanMessage = $this->sanitizeAndValidateText($rawMessage, self::MAX_MATCH_UPDATE_LENGTH, false, 'matchUpdateMessage');
        $typeLabel = config("local_cricket.match_update_types.{$type}", $type);

        if ($editingUpdateId) {
            $update = LocalMatchUpdate::where('local_match_id', $match->id)->findOrFail($editingUpdateId);
            DB::transaction(function () use ($update, $match, $user, $role, $type, $cleanMessage, $typeLabel) {
                $update->update([
                    'type' => $type,
                    'message' => $cleanMessage !== '' ? $cleanMessage : null,
                ]);

                LocalMatchEdit::create([
                    'local_match_id' => $match->id,
                    'edited_by_user_id' => $user->id,
                    'edit_note' => mb_substr("Edited match update ({$role}): {$typeLabel}" . ($cleanMessage !== '' ? " - {$cleanMessage}" : ''), 0, 500),
                    'created_at' => now(),
                ]);
            });

            $fresh = $update->fresh();
            app(LocalMatchLiveSnapshotService::class)->publishLiveUpdate($match->fresh(), 'match_update');

            return $fresh;
        }

        $lastBallId = LocalBall::where('local_match_id', $match->id)
            ->orderByDesc('id')
            ->value('id');

        $created = DB::transaction(function () use ($match, $user, $role, $type, $cleanMessage, $lastBallId, $typeLabel) {
            $update = LocalMatchUpdate::create([
                'local_match_id' => $match->id,
                'type' => $type,
                'message' => $cleanMessage !== '' ? $cleanMessage : null,
                'created_by_user_id' => $user->id,
                'created_by_role' => $role,
                'after_ball_id' => $lastBallId,
            ]);

            LocalMatchEdit::create([
                'local_match_id' => $match->id,
                'edited_by_user_id' => $user->id,
                'edit_note' => mb_substr("Added match update ({$role}): {$typeLabel}" . ($cleanMessage !== '' ? " - {$cleanMessage}" : ''), 0, 500),
                'created_at' => now(),
            ]);

            return $update;
        });

        app(LocalMatchLiveSnapshotService::class)->publishLiveUpdate($match->fresh(), 'match_update');

        return $created;
    }

    public function deleteMatchUpdate(LocalMatch $match, LocalMatchUpdate $update, User $user, bool $preferScorer = true): void
    {
        if ((int) $update->local_match_id !== (int) $match->id) {
            abort(403, 'Match update does not belong to this match.');
        }

        if ($this->isEditingLocked($match)) {
            throw ValidationException::withMessages([
                'matchUpdateMessage' => 'Result is confirmed. Match updates are locked.',
            ]);
        }

        $role = $this->resolveActorRole($user, $match, $preferScorer);
        if (! $role) {
            abort(403, 'Only the active scorer or match organiser can delete match updates.');
        }

        $typeLabel = $update->type_label;
        $message = (string) $update->message;

        DB::transaction(function () use ($update, $match, $user, $role, $typeLabel, $message) {
            $update->delete();

            LocalMatchEdit::create([
                'local_match_id' => $match->id,
                'edited_by_user_id' => $user->id,
                'edit_note' => mb_substr("Deleted match update ({$role}): {$typeLabel}" . ($message !== '' ? " - {$message}" : ''), 0, 500),
                'created_at' => now(),
            ]);
        });

        app(LocalMatchLiveSnapshotService::class)->publishLiveUpdate($match->fresh(), 'match_update');
    }

    /**
     * Return max 6 Hinglish quick chips for a ball: event chips first, then general chips.
     *
     * @return array<int, string>
     */
    public function quickChipsForBall(?LocalBall $ball): array
    {
        $eventChips = [];
        if ($ball) {
            if ($ball->is_wicket) {
                $eventChips = ['Kya catch hai', 'Bowled kar diya', 'Zor ki appeal'];
            } elseif (in_array($ball->extra_type, ['wide', 'noball'], true)) {
                $eventChips = ['Extra run mil gaya', 'Bowler par pressure'];
            } elseif (! $ball->extra_type && (int) $ball->runs === 4) {
                $eventChips = ['Kya shot hai', 'Misfield ho gaya', 'Edge lag ke chauka'];
            } elseif (! $ball->extra_type && (int) $ball->runs === 6) {
                $eventChips = ['Lamba chhakka', 'Kya shot hai', 'Catch ke upar se gaya'];
            } elseif (! $ball->extra_type && (int) $ball->runs === 0) {
                $eventChips = ['Ball beat ho gayi', 'Badhiya yorker', 'Zor ki appeal'];
            }
        }

        $generalChips = ['Catch chhut gaya', 'Player ko chot lagi', 'Ball kho gayi'];

        return array_slice(array_values(array_unique(array_merge($eventChips, $generalChips))), 0, 6);
    }

    public static function cleanDisplayText(?string $text): string
    {
        return str_replace(' (Unverified)', '', (string) ($text ?? ''));
    }
}
