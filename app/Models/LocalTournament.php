<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class LocalTournament extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'open' => 'Open',
        'corporate' => 'Corporate',
        'community' => 'Community',
        'school' => 'School',
        'college' => 'College',
        'box' => 'Box Cricket',
        'series' => 'Series',
        'town' => 'Town',
        'other' => 'Other',
    ];

    public const BALL_TYPES = [
        'leather' => 'Leather',
        'tennis' => 'Tennis',
        'other' => 'Other',
    ];

    public const PITCH_TYPES = [
        'turf' => 'Turf',
        'regular' => 'Regular',
        'cement' => 'Cement',
        'astroturf' => 'Astroturf',
        'rough' => 'Rough',
        'matting' => 'Matting',
    ];

    protected $fillable = [
        'organizer_id',
        'name',
        'slug',
        'category',
        'ball_type',
        'match_type',
        'pitch_type',
        'state',
        'city',
        'ground_name',
        'ground_city',
        'ground_address',
        'tournament_rules',
        'organizer_names',
        'organizer_contact_number',
        'organizer_cricwire_id',
        'umpires',
        'prizes',
        'banner_path',
        'logo_path',
        'start_date',
        'end_date',
        'entry_deadline',
        'match_timing',
        'status',
        'max_overs',
        'players_per_side',
        'max_balls',
        'pairs_count',
        'overs_per_pair',
        'format_type',
        'points_config',
        'tiebreaker_order',
        'entry_fee_amount',
        'entry_fee_upi_id',
        'entry_fee_qr_path',
        'plan_tier',
        'default_scoring_delay_seconds',
    ];

    protected function casts(): array
    {
        return [
            'organizer_names' => 'array',
            'umpires' => 'array',
            'prizes' => 'array',
            'points_config' => 'array',
            'tiebreaker_order' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
            'entry_deadline' => 'datetime',
            'max_overs' => 'integer',
            'players_per_side' => 'integer',
            'max_balls' => 'integer',
            'pairs_count' => 'integer',
            'overs_per_pair' => 'integer',
            'entry_fee_amount' => 'integer',
            'default_scoring_delay_seconds' => 'integer',
        ];
    }

    public function isEntryClosed(): bool
    {
        return $this->entry_deadline !== null && now()->greaterThan($this->entry_deadline);
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'organizer_id');
    }

    public function teamInvites(): HasMany
    {
        return $this->hasMany(LocalTeamInvite::class, 'local_tournament_id');
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(LocalTournamentJoinRequest::class, 'local_tournament_id');
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(LocalTeam::class, 'local_tournament_teams', 'local_tournament_id', 'local_team_id')
            ->withPivot([
                'id',
                'captain_user_id',
                'vice_captain_user_id',
                'coach_name',
                'selected_player_ids',
                'group_id',
                'entry_fee_status',
                'entry_fee_confirmed_at',
                'entry_fee_ref',
                'matches_played',
                'wins',
                'losses',
                'ties',
                'no_results',
                'points',
                'net_run_rate',
                'total_runs_scored',
                'total_balls_faced',
                'total_runs_conceded',
                'total_balls_bowled',
            ])
            ->withTimestamps();
    }

    public function groups(): HasMany
    {
        return $this->hasMany(LocalTournamentGroup::class, 'local_tournament_id')->orderBy('display_order');
    }

    public function squads(): HasMany
    {
        return $this->hasMany(LocalTournamentSquad::class, 'local_tournament_id');
    }

    public function staff(): HasMany
    {
        return $this->hasMany(LocalTournamentStaff::class, 'local_tournament_id');
    }

    public function teamInvitations(): HasMany
    {
        return $this->hasMany(LocalTournamentTeamInvitation::class, 'local_tournament_id');
    }

    public function sponsors(): HasMany
    {
        return $this->hasMany(LocalTournamentSponsor::class, 'local_tournament_id')->orderBy('display_order');
    }

    public function followers(): HasMany
    {
        return $this->hasMany(LocalTournamentFollower::class, 'local_tournament_id');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(LocalMatch::class, 'tournament_id');
    }

    public function award(): HasOne
    {
        return $this->hasOne(LocalTournamentAward::class, 'local_tournament_id');
    }
}
