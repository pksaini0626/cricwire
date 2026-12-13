<div class="min-h-screen bg-slate-950 text-slate-100 pb-24">
    <x-header />
    <main class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6 sm:space-y-8">
    <div class="max-w-4xl mx-auto space-y-6">
        <x-local-cricket-disclaimer :tournamentId="$match->local_tournament_id" :reportedUserId="$match->created_by_user_id" />
        <div class="flex justify-end">
            <a href="{{ route('local-cricket.report', ['tournament_id' => $match->local_tournament_id, 'reported_user_id' => $match->created_by_user_id]) }}"
               class="inline-flex items-center gap-1.5 rounded-xl border border-rose-500/30 bg-rose-500/10 px-3.5 py-2 text-xs font-bold text-rose-300 hover:bg-rose-500/20 transition">
                Report Organiser / Fraud
            </a>
        </div>
        <div class="rounded-2xl bg-slate-900 border border-slate-800 p-6">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-semibold uppercase tracking-wider text-amber-400">
                    {{ $match->tournament ? $match->tournament->name : 'Normal Match' }} • {{ $matchTypeLabel }}
                </span>
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase bg-slate-950 text-emerald-400 border border-slate-700">
                    {{ $match->status }}
                </span>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 py-4 border-y border-slate-800">
                <div class="text-center sm:text-left">
                    <h2 class="text-xl font-bold text-white">{{ $match->teamA?->name ?? 'Team A' }}</h2>
                    @if($match->teamACaptain)
                        <p class="text-xs text-slate-400">Captain: {{ $match->teamACaptain->name }}</p>
                    @endif
                </div>
                <div class="text-amber-400 font-black text-lg">VS</div>
                <div class="text-center sm:text-right">
                    <h2 class="text-xl font-bold text-white">{{ $match->teamB?->name ?? 'Team B' }}</h2>
                    @if($match->teamBCaptain)
                        <p class="text-xs text-slate-400">Captain: {{ $match->teamBCaptain->name }}</p>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-4 text-xs text-slate-400">
                <div>
                    <span class="block uppercase">Ground</span>
                    <span class="text-slate-200">{{ $match->ground_name ?: 'TBD' }} @if($match->ground_city) ({{ $match->ground_city }}) @endif</span>
                </div>
                <div>
                    <span class="block uppercase">Format</span>
                    <span class="text-slate-200">
                        @if($match->max_overs) {{ $match->max_overs }} Overs
                        @elseif($match->max_balls) {{ $match->max_balls }} Balls
                        @else Unlimited Overs
                        @endif
                    </span>
                </div>
                <div>
                    <span class="block uppercase">Scorers</span>
                    <span class="text-slate-200">
                        {{ $match->scorers->map(fn($s) => $s->user?->name)->filter()->implode(', ') ?: 'None' }}
                    </span>
                </div>
            </div>

            @if($match->last_edited_at)
                <div class="mt-4 p-3 rounded-xl bg-slate-950 border border-slate-800 text-xs text-slate-300 flex items-center justify-between">
                    <span>
                        <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 font-semibold mr-2">Edited</span>
                        Last edited by <strong class="text-white">{{ $match->lastEditedBy?->name ?? 'Scorer/Organizer' }}</strong>
                        at {{ $match->last_edited_at->format('d M Y, h:i A') }}
                    </span>
                </div>
            @endif

            @if($match->manOfMatch)
                <div class="mt-4 p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-sm text-amber-300">
                    Man of the Match: <strong class="text-white">{{ $match->manOfMatch->name }}</strong>
                </div>
            @endif

            @if($this->canEditScorecard && $match->status === 'completed')
                <form wire:submit="saveManOfMatch" class="mt-4 pt-4 border-t border-slate-800 flex items-center gap-3">
                    <select wire:model="man_of_match_user_id" class="flex-1 rounded-xl bg-slate-950 border border-slate-700 px-3 py-2 text-sm text-white">
                        <option value="">Select Man of the Match...</option>
                        @foreach($players as $player)
                            <option value="{{ $player->id }}">{{ $player->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-sm">
                        Save MoM
                    </button>
                </form>

                <form wire:submit="savePostMatchCorrection" class="mt-4 pt-4 border-t border-slate-800 space-y-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400">Edit Scorecard / Log Correction (24h Window)</label>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="text" wire:model="edit_note" placeholder="Describe score/wickets/extras/commentary correction..." class="flex-1 rounded-xl bg-slate-950 border border-slate-700 px-3 py-2 text-sm text-white">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm">
                            Log Correction
                        </button>
                    </div>
                    @error('edit_note') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror
                </form>
            @elseif($this->isOrganizerOrScorer && $match->status === 'completed' && auth()->check() && (int) auth()->id() === (int) $match->organizer_id)
                <form wire:submit="unlockEditing" class="mt-4 pt-4 border-t border-slate-800 space-y-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400">24h Edit Window Closed — Organizer Unlock</label>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="text" wire:model="unlock_reason" placeholder="Reason to unlock scorecard editing..." class="flex-1 rounded-xl bg-slate-950 border border-slate-700 px-3 py-2 text-sm text-white">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-sm">
                            Unlock Editing
                        </button>
                    </div>
                    @error('unlock_reason') <p class="text-xs text-rose-400">{{ $message }}</p> @enderror
                </form>
            @endif
        </div>

        <div class="mt-8 rounded-xl bg-slate-900/60 border border-slate-800 px-4 py-3 text-xs text-slate-400">
            CricWire is a free platform. CricWire does not charge any fees for creating tournaments, teams, or live scoring. Scores and commentary are entered by the Scorer / Organizer. CricWire is not responsible for any incorrect score, wrong player entry, or dispute between teams. In case of dispute, Organizer and teams will resolve it among themselves.
        </div>
    </div>
    </main>
    <x-footer />
    <x-bottom-nav />
</div>
