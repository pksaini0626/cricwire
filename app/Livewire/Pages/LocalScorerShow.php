<?php

namespace App\Livewire\Pages;

use App\Models\LocalMatch;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class LocalScorerShow extends Component
{
    public int $scorerId;

    public function mount(string $district, string $scorername, int $id): void
    {
        $scorer = User::findOrFail($id);

        $expectedDistrict = $scorer->playerDistrictSlug();
        $expectedName = $scorer->playerNameSlug();

        if ($district !== $expectedDistrict || $scorername !== $expectedName) {
            $this->redirect($scorer->scorerProfileUrl(), navigate: false);
            return;
        }

        $this->scorerId = $scorer->id;
    }

    public function render()
    {
        $scorer = User::findOrFail($this->scorerId);

        $scoredMatches = LocalMatch::with(['teamA', 'teamB', 'tournament', 'innings'])
            ->where(function ($q) use ($scorer) {
                $q->where('scorer_id', $scorer->id)
                    ->orWhereHas('scorers', fn ($sq) => $sq->where('user_id', $scorer->id));
            })
            ->whereNotIn('status', ['draft'])
            ->orderByDesc('starts_at')
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $totalScored = $scoredMatches->count();
        $completedCount = $scoredMatches->where('status', LocalMatch::STATUS_COMPLETED)->count();
        $liveCount = $scoredMatches->whereIn('status', [
            LocalMatch::STATUS_LIVE,
            LocalMatch::STATUS_INNINGS_BREAK,
            LocalMatch::STATUS_INTERRUPTED,
        ])->count();
        $tournamentsCount = $scoredMatches->pluck('local_tournament_id')->filter()->unique()->count();

        $seoData = [
            'title' => "{$scorer->name} — Scorer Profile | CricWire",
            'description' => "View {$scorer->name}'s cricket scoring profile and matches scored on CricWire.",
            'canonical' => $scorer->scorerProfileUrl(),
        ];

        return view('livewire.pages.local-scorer-show', [
            'scorer' => $scorer,
            'scoredMatches' => $scoredMatches,
            'totalScored' => $totalScored,
            'completedCount' => $completedCount,
            'liveCount' => $liveCount,
            'tournamentsCount' => $tournamentsCount,
            'profileUrl' => $scorer->scorerProfileUrl(),
        ])->title($seoData['title'])->layoutData(['seoData' => $seoData]);
    }
}
