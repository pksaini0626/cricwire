<div wire:poll.5s="heartbeat" class="max-w-xl mx-auto px-4 py-6 space-y-5">
    <x-local-cricket-disclaimer />
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-lg font-bold text-slate-900 dark:text-white">
                {{ $match->teamA?->name ?? 'Team A' }} vs {{ $match->teamB?->name ?? 'Team B' }}
            </h1>
            <p class="text-xs text-slate-500">{{ $match->match_type }} &bull; Status: <span class="uppercase font-semibold">{{ $match->status }}</span></p>
        </div>
        @if ($isActive)
            <button type="button" wire:click="releaseScoring"
                    class="px-3 py-1.5 rounded-lg border border-amber-300 text-amber-700 text-xs font-semibold hover:bg-amber-50">
                Release Scoring
            </button>
        @endif
    </div>

    @if (session('success'))
        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs">{{ session('error') }}</div>
    @endif

    @if (! $isActive)
        <div class="p-4 rounded-xl border border-amber-300 bg-amber-50 flex items-center justify-between gap-3">
            <div class="text-xs text-amber-900 font-medium">
                {{ $activeScorer?->user?->name ?? 'Primary scorer' }} scoring kar raha hai (View-only)
            </div>
            <button type="button" wire:click="takeOver"
                    class="px-3 py-1.5 rounded-lg bg-amber-600 text-white text-xs font-semibold hover:bg-amber-700 shrink-0">
                Take Over
            </button>
        </div>
    @endif

    {{-- Scoreboard --}}
    <div class="p-5 rounded-2xl bg-slate-900 text-white space-y-2">
        <div class="flex items-baseline justify-between">
            <div class="text-3xl font-extrabold">{{ $inning->total_runs }}/{{ $inning->wickets }}</div>
            <div class="text-sm text-slate-300">Overs: <strong>{{ $inning->overs_display }}</strong> &bull; CRR: <strong>{{ $crr }}</strong></div>
        </div>
        <div class="grid grid-cols-3 gap-2 pt-2 text-xs">
            <div>
                <span class="text-slate-400 block">Striker *</span>
                <input type="text" wire:model.live="strikerName" class="w-full bg-slate-800 rounded px-2 py-1 text-white text-xs border border-slate-700">
            </div>
            <div>
                <span class="text-slate-400 block">Non-Striker</span>
                <input type="text" wire:model.live="nonStrikerName" class="w-full bg-slate-800 rounded px-2 py-1 text-white text-xs border border-slate-700">
            </div>
            <div>
                <span class="text-slate-400 block">Bowler</span>
                <input type="text" wire:model.live="bowlerName" class="w-full bg-slate-800 rounded px-2 py-1 text-white text-xs border border-slate-700">
            </div>
        </div>
    </div>

    {{-- Scoring Pad --}}
    @if ($isActive && $match->status !== 'completed')
        <div class="space-y-3">
            <input type="text" wire:model="manualCommentary" placeholder="Optional manual commentary..."
                   class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white">

            <div class="grid grid-cols-3 gap-2.5">
                @foreach ([0, 1, 2, 3, 4, 6] as $run)
                    <button type="button" wire:click="scoreBall({{ $run }})"
                            class="py-4 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-lg font-bold text-slate-900 dark:text-white hover:border-emerald-500 active:scale-95 transition">
                        {{ $run }}
                    </button>
                @endforeach
                <button type="button" wire:click="scoreBall(0, 'wide')"
                        class="py-3.5 rounded-xl bg-amber-50 border border-amber-200 text-sm font-bold text-amber-800 hover:bg-amber-100">
                    Wd
                </button>
                <button type="button" wire:click="scoreBall(0, 'noball')"
                        class="py-3.5 rounded-xl bg-amber-50 border border-amber-200 text-sm font-bold text-amber-800 hover:bg-amber-100">
                    NB
                </button>
                <button type="button" wire:click="openWicketModal"
                        class="py-3.5 rounded-xl bg-red-600 text-white text-sm font-bold hover:bg-red-700">
                    W
                </button>
            </div>

            <div class="flex gap-2">
                <button type="button" wire:click="undoLastBall"
                        class="flex-1 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50">
                    Undo Last Ball
                </button>
                <button type="button" wire:click="completeMatch" wire:confirm="Mark match as completed?"
                        class="px-4 py-2.5 rounded-xl bg-slate-800 text-white text-xs font-semibold hover:bg-slate-700">
                    Complete Match
                </button>
            </div>
        </div>
    @endif

    {{-- Wicket Modal --}}
    @if ($showWicketModal)
        <div class="p-4 rounded-xl border border-red-300 bg-red-50 space-y-3">
            <div class="text-sm font-bold text-red-900">Wicket Details</div>
            <select wire:model="wicketType" class="w-full px-3 py-2 rounded-lg border border-red-200 bg-white text-sm">
                <option value="Bowled">Bowled</option>
                <option value="Caught">Caught</option>
                <option value="Run Out">Run Out</option>
                <option value="LBW">LBW</option>
                <option value="Stumped">Stumped</option>
            </select>
            <input type="text" wire:model="newBatsmanName" placeholder="New batsman name"
                   class="w-full px-3 py-2 rounded-lg border border-red-200 bg-white text-sm">
            <div class="flex gap-2">
                <button type="button" wire:click="confirmWicket" class="px-4 py-2 rounded-lg bg-red-600 text-white text-xs font-semibold">Confirm Wicket</button>
                <button type="button" wire:click="$set('showWicketModal', false)" class="px-4 py-2 rounded-lg border border-slate-300 text-xs">Cancel</button>
            </div>
        </div>
    @endif

    {{-- Over End Bowler Modal --}}
    @if ($showBowlerModal)
        <div class="p-4 rounded-xl border border-sky-300 bg-sky-50 space-y-3">
            <div class="text-sm font-bold text-sky-900">Over Complete — Next Bowler</div>
            <input type="text" wire:model="nextBowlerName" placeholder="Enter next bowler name"
                   class="w-full px-3 py-2 rounded-lg border border-sky-200 bg-white text-sm">
            <button type="button" wire:click="confirmNextBowler" class="px-4 py-2 rounded-lg bg-sky-600 text-white text-xs font-semibold">Set Bowler</button>
        </div>
    @endif

    {{-- Recent Commentary --}}
    <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 space-y-2">
        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Recent Balls</h2>
        <div class="divide-y divide-slate-100 dark:divide-slate-700 text-xs">
            @forelse ($recentBalls as $ball)
                <div class="py-2 flex justify-between gap-2">
                    <span class="text-slate-700 dark:text-slate-300">{{ $ball->commentary }}</span>
                    <span class="font-bold shrink-0 {{ $ball->is_wicket ? 'text-red-600' : 'text-slate-900 dark:text-white' }}">
                        {{ $ball->is_wicket ? 'W' : ($ball->runs + $ball->extras) }}
                    </span>
                </div>
            @empty
                <p class="py-2 text-slate-400">No balls scored yet.</p>
            @endforelse
        </div>
    </div>

    <div class="text-center text-xs text-slate-500 pt-2">
        Scored by: {{ $scorerNames ?: 'Assigned Scorer' }}
    </div>
</div>
