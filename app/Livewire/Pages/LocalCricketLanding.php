<?php

namespace App\Livewire\Pages;

use App\Models\LocalMatch;
use App\Models\LocalTeam;
use App\Models\LocalTeamMember;
use App\Models\LocalTournament;
use App\Models\LocalUserRole;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Local Cricket Live — 100% Free Scoring & Tournaments | CricWire')]
class LocalCricketLanding extends Component
{
    public string $contactName = '';
    public string $contactEmail = '';
    public string $contactSubject = '';
    public string $contactMessage = '';
    public ?string $contactSuccess = null;
    public ?string $contactError = null;
    public string $matchTab = 'live';

    public function mount()
    {
        if (auth()->check()) {
            return $this->redirectRoute('local-cricket.dashboard', navigate: true);
        }
    }

    public function sendContactQuery(): void
    {
        $this->contactSuccess = null;
        $this->contactError = null;

        $validated = $this->validate([
            'contactName' => ['required', 'string', 'min:2', 'max:100'],
            'contactEmail' => ['required', 'email', 'max:150'],
            'contactSubject' => ['required', 'string', 'min:3', 'max:150'],
            'contactMessage' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        try {
            $body = "New Local Cricket Query from CricWire\n\n"
                . "Name: {$validated['contactName']}\n"
                . "Email: {$validated['contactEmail']}\n"
                . "Subject: {$validated['contactSubject']}\n\n"
                . "Message:\n{$validated['contactMessage']}\n";

            Mail::raw($body, function ($message) use ($validated) {
                $message->to('pksaini67@gmail.com')
                    ->replyTo($validated['contactEmail'], $validated['contactName'])
                    ->subject('[CricWire Local Cricket] ' . $validated['contactSubject']);
            });

            $this->reset(['contactName', 'contactEmail', 'contactSubject', 'contactMessage']);
            $this->contactSuccess = 'Your query has been sent to our admin team. We will get back to you soon!';
        } catch (\Throwable $e) {
            $this->contactError = 'Could not send your message right now. Please try again later.';
        }
    }

    public function render()
    {
        $stats = Cache::remember('local_cricket_landing_stats', 3600, function () {
            $teamsCount = LocalTeam::count();
            $organisersCount = LocalUserRole::where('role', 'organizer')->distinct('user_id')->count('user_id');

            $memberUserIds = LocalTeamMember::whereNotNull('user_id')->pluck('user_id');
            $captainUserIds = User::whereNotNull('captain_username')->where('captain_username', '!=', '')->pluck('id');
            $playersCount = $memberUserIds->merge($captainUserIds)->unique()->count();

            $tournamentCities = LocalTournament::whereNotNull('city')->where('city', '!=', '')->pluck('city');
            $userCities = User::whereNotNull('city')->where('city', '!=', '')->pluck('city');
            $citiesCount = $tournamentCities->merge($userCities)->map(fn ($c) => strtolower(trim($c)))->unique()->count();

            return [
                'teams' => $teamsCount,
                'organisers' => $organisersCount,
                'players' => $playersCount,
                'cities' => $citiesCount,
            ];
        });

        $liveLocalMatches = LocalMatch::liveLocal()->take(8)->get();
        $upcomingLocalMatches = LocalMatch::upcomingLocal()->take(8)->get();
        $recentLocalMatches = LocalMatch::recentLocal()->take(8)->get();

        return view('livewire.pages.local-cricket-landing', [
            'stats' => $stats,
            'liveLocalMatches' => $liveLocalMatches,
            'upcomingLocalMatches' => $upcomingLocalMatches,
            'recentLocalMatches' => $recentLocalMatches,
        ]);
    }
}
