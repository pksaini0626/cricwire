<?php

namespace App\Filament\Pages;

use App\Models\LocalCricketReport;
use App\Models\LocalMatch;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\LocalTournament;
use App\Models\LocalUserRole;
use App\Models\User;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class LocalCricketDashboard extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-trophy';

    protected static ?string $navigationGroup = 'Local Cricket';

    protected static ?string $navigationLabel = 'Overview Dashboard';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Local Cricket Overview';

    protected static string $view = 'filament.pages.local-cricket-dashboard';

    public function getStats(): array
    {
        $totalTeams = LocalTeam::count();
        $totalOrganisers = LocalUserRole::where('role', 'organizer')->distinct('user_id')->count('user_id');

        $memberUserIds = LocalTeamMember::whereNotNull('user_id')->pluck('user_id');
        $captainUserIds = User::whereNotNull('captain_username')->where('captain_username', '!=', '')->pluck('id');
        $totalPlayers = $memberUserIds->merge($captainUserIds)->unique()->count();

        $tournamentStates = LocalTournament::whereNotNull('state')->where('state', '!=', '')->pluck('state');
        $userStates = User::whereNotNull('state')->where('state', '!=', '')->pluck('state');
        $statesCovered = $tournamentStates->merge($userStates)->map(fn ($s) => strtolower(trim($s)))->unique()->count();

        $tournamentCities = LocalTournament::whereNotNull('city')->where('city', '!=', '')->pluck('city');
        $userCities = User::whereNotNull('city')->where('city', '!=', '')->pluck('city');
        $citiesCovered = $tournamentCities->merge($userCities)->map(fn ($c) => strtolower(trim($c)))->unique()->count();

        $pendingReports = LocalCricketReport::where('status', 'pending')->count();

        return [
            'total_teams' => $totalTeams,
            'total_organisers' => $totalOrganisers,
            'total_players' => $totalPlayers,
            'states_covered' => $statesCovered,
            'cities_covered' => $citiesCovered,
            'pending_reports' => $pendingReports,
        ];
    }

    public function getUpcomingMatches(): Collection
    {
        return LocalMatch::with(['teamA', 'teamB', 'tournament', 'scorers.user'])
            ->where('status', 'upcoming')
            ->orderBy('scheduled_at')
            ->limit(15)
            ->get();
    }

    public function getUpcomingTournaments(): Collection
    {
        return LocalTournament::with(['organizer'])
            ->withCount('teams')
            ->where('status', 'upcoming')
            ->orderBy('start_date')
            ->limit(15)
            ->get();
    }
}
