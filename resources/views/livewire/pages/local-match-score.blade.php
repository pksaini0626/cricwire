<div wire:poll.5s="heartbeat" class="min-h-screen bg-slate-950 text-slate-100 pb-24">
    <x-header />

    <main class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6 sm:space-y-8">
        <div class="max-w-xl mx-auto space-y-5">
            <x-local-cricket-disclaimer />

            <div class="flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-xl font-extrabold text-white truncate">
                        {{ $match->teamA?->name ?? 'Team A' }} vs {{ $match->teamB?->name ?? 'Team B' }}
                    </h1>
                    <p class="text-xs text-slate-400 mt-0.5">
                        {{ $match->match_type }} &bull;
                        <span class="uppercase font-bold text-amber-400">{{ $match->status }}</span>
                    </p>
                </div>
                @if ($isActive)
                    <button type="button" wire:click="releaseScoring"
                            class="rounded-xl border border-amber-500/30 bg-amber-500/10 px-3.5 py-2 text-xs font-bold text-amber-400 hover:bg-amber-500/20 transition shrink-0">
                        Release Scoring
                    </button>
                @endif
            </div>

            @if (session('success'))
                <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-xs text-emerald-400">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-xs text-red-400">{{ session('error') }}</div>
            @endif

            @if (! $isActive)
                <div class="rounded-2xl border border-amber-500/30 bg-amber-500/10 p-4 flex items-center justify-between gap-3">
                    <div class="text-xs text-amber-300 font-semibold">
                        {{ $activeScorer?->user?->name ?? 'Primary scorer' }} scoring kar raha hai (View-only)
                    </div>
                    <button type="button" wire:click="takeOver"
                            class="rounded-xl bg-amber-500 px-4 py-2 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition shrink-0">
                        Take Over
                    </button>
                </div>
            @endif

            {{-- Top Sticky Scoreboard --}}
            <div class="sticky top-2 z-20 rounded-2xl border border-slate-800 bg-slate-900/95 backdrop-blur p-4 sm:p-5 shadow-xl space-y-3">
                <div class="flex items-baseline justify-between gap-2">
                    <div class="text-3xl sm:text-4xl font-black text-white tracking-tight">
                        {{ $inning->total_runs }}/{{ $inning->wickets }}
                    </div>
                    <div class="text-right text-xs sm:text-sm text-slate-300">
                        <span class="font-bold text-amber-400">{{ $inning->overs_display }} ov</span>
                        <span class="mx-1.5 text-slate-600">&bull;</span>
                        <span>CRR: <strong class="text-emerald-400">{{ $crr }}</strong></span>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-800 text-xs">
                    <div>
                        <label class="text-[11px] font-bold text-amber-400 block mb-1">Striker *</label>
                        <input type="text" wire:model.live="strikerName"
                               class="w-full rounded-xl bg-slate-950 border border-slate-800 px-2.5 py-2 text-xs text-white focus:border-amber-500 outline-none">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold text-slate-400 block mb-1">Non-Striker</label>
                        <input type="text" wire:model.live="nonStrikerName"
                               class="w-full rounded-xl bg-slate-950 border border-slate-800 px-2.5 py-2 text-xs text-white focus:border-amber-500 outline-none">
                    </div>
                    <div>
                        <label class="text-[11px] font-bold text-slate-400 block mb-1">Bowler</label>
                        <input type="text" wire:model.live="bowlerName"
                               class="w-full rounded-xl bg-slate-950 border border-slate-800 px-2.5 py-2 text-xs text-white focus:border-amber-500 outline-none">
                    </div>
                </div>
            </div>

            {{-- Current Over / Recent Balls Pills --}}
            <div class="rounded-2xl border border-slate-800 bg-slate-900 p-4 space-y-2.5">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Recent Balls</div>
                <div class="flex flex-wrap items-center gap-2">
                    @forelse ($recentBalls->take(6) as $ball)
                        @php
                            $label = $ball->is_wicket ? 'W' : ($ball->runs + $ball->extras);
                            $pillClass = $ball->is_wicket
                                ? 'bg-red-500/20 border-red-500/40 text-red-400'
                                : ($label == 6 ? 'bg-amber-500/20 border-amber-500/40 text-amber-400'
                                : ($label == 4 ? 'bg-emerald-500/20 border-emerald-500/40 text-emerald-400'
                                : 'bg-slate-950 border-slate-700 text-slate-200'));
                        @endphp
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-full border text-xs font-extrabold {{ $pillClass }}">
                            {{ $label }}
                        </span>
                    @empty
                        <span class="text-xs text-slate-500">No balls scored yet.</span>
                    @endforelse
                </div>
            </div>

            {{-- Mobile-First Scoring Pad --}}
            @if ($isActive && $match->status !== 'completed')
                <div class="rounded-2xl border border-slate-800 bg-slate-900 p-4 space-y-3">
                    <input type="text" wire:model="manualCommentary" placeholder="Optional manual commentary..."
                           class="w-full rounded-xl bg-slate-950 border border-slate-800 px-4 py-3 text-sm text-white placeholder:text-slate-500 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 outline-none">

                    <button type="button" wire:click="undoLastBall" wire:loading.attr="disabled"
                            class="w-full py-3 rounded-xl border border-red-500/40 bg-red-500/10 text-xs font-extrabold text-red-400 hover:bg-red-500/20 transition">
                        Undo Last Ball
                    </button>

                    <div class="grid grid-cols-4 gap-2">
                        @foreach ([0, 1, 2, 3, 4, 6] as $run)
                            <button type="button" wire:click="scoreBall({{ $run }})" wire:loading.attr="disabled"
                                    class="h-14 text-lg font-extrabold rounded-xl bg-slate-950 border border-slate-700 text-white active:bg-amber-500 active:text-slate-950 hover:border-amber-500/40 transition touch-manipulation">
                                {{ $run }}
                            </button>
                        @endforeach
                        <button type="button" wire:click="scoreBall(0, 'wide')" wire:loading.attr="disabled"
                                class="h-14 text-sm font-extrabold rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-400 active:bg-amber-500 active:text-slate-950 transition touch-manipulation">
                            Wd
                        </button>
                        <button type="button" wire:click="scoreBall(0, 'noball')" wire:loading.attr="disabled"
                                class="h-14 text-sm font-extrabold rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-400 active:bg-amber-500 active:text-slate-950 transition touch-manipulation">
                            NB
                        </button>
                        <button type="button" wire:click="openWicketModal" wire:loading.attr="disabled"
                                class="col-span-4 h-14 text-base font-extrabold rounded-xl bg-red-600 text-white hover:bg-red-500 active:bg-red-700 transition touch-manipulation">
                            W (Wicket)
                        </button>
                    </div>

                    <button type="button" wire:click="completeMatch" wire:confirm="Mark match as completed?"
                            class="w-full py-3 rounded-xl border border-slate-700 bg-slate-950 text-xs font-bold text-slate-300 hover:border-amber-400/50 hover:text-white transition">
                        Complete Match
                    </button>
                </div>
            @endif

            {{-- Wicket Bottom Sheet Modal --}}
            @if ($showWicketModal)
                <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4">
                    <div class="w-full max-w-md rounded-2xl border border-red-500/30 bg-slate-900 p-5 space-y-4 shadow-2xl">
                        <div class="text-base font-extrabold text-red-400">Wicket Details</div>
                        <div>
                            <label class="text-xs font-bold text-slate-300 mb-1.5 block">Dismissal Type</label>
                            <select wire:model="wicketType"
                                    class="w-full rounded-xl bg-slate-950 border border-slate-800 px-4 py-3 text-sm text-white focus:border-amber-500 outline-none">
                                <option value="Bowled">Bowled</option>
                                <option value="Caught">Caught</option>
                                <option value="Run Out">Run Out</option>
                                <option value="LBW">LBW</option>
                                <option value="Stumped">Stumped</option>
                            </select>
                        </div>
                        <div>
                            <label class="text-xs font-bold text-slate-300 mb-1.5 block">New Batsman</label>
                            <input type="text" wire:model="newBatsmanName" placeholder="New batsman name"
                                   class="w-full rounded-xl bg-slate-950 border border-slate-800 px-4 py-3 text-sm text-white placeholder:text-slate-500 focus:border-amber-500 outline-none">
                        </div>
                        <div class="flex gap-2 pt-1">
                            <button type="button" wire:click="$set('showWicketModal', false)"
                                    class="flex-1 rounded-xl border border-slate-700 bg-slate-950 py-3 text-xs font-bold text-slate-300">
                                Cancel
                            </button>
                            <button type="button" wire:click="confirmWicket"
                                    class="flex-1 rounded-xl bg-red-600 py-3 text-xs font-extrabold text-white hover:bg-red-500">
                                Confirm Wicket
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Over End Bowler Bottom Sheet Modal --}}
            @if ($showBowlerModal)
                <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/80 backdrop-blur-sm p-4">
                    <div class="w-full max-w-md rounded-2xl border border-amber-500/30 bg-slate-900 p-5 space-y-4 shadow-2xl">
                        <div class="text-base font-extrabold text-amber-400">Over Complete — Next Bowler</div>
                        <input type="text" wire:model="nextBowlerName" placeholder="Enter next bowler name"
                               class="w-full rounded-xl bg-slate-950 border border-slate-800 px-4 py-3 text-sm text-white placeholder:text-slate-500 focus:border-amber-500 outline-none">
                        <button type="button" wire:click="confirmNextBowler"
                                class="w-full rounded-xl bg-amber-500 py-3 text-sm font-extrabold text-slate-950 hover:bg-amber-400 transition">
                            Set Bowler
                        </button>
                    </div>
                </div>
            @endif

            {{-- Recent Commentary --}}
            <div class="rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-3">
                <h2 class="text-sm font-extrabold text-white">Commentary</h2>
                <div class="divide-y divide-slate-800 text-xs">
                    @forelse ($recentBalls as $ball)
                        <div class="py-2.5 flex justify-between gap-3">
                            <span class="text-slate-300">{{ $ball->commentary }}</span>
                            <span class="font-extrabold shrink-0 {{ $ball->is_wicket ? 'text-red-400' : 'text-amber-400' }}">
                                {{ $ball->is_wicket ? 'W' : ($ball->runs + $ball->extras) }}
                            </span>
                        </div>
                    @empty
                        <p class="py-2 text-slate-500">No balls scored yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="text-center text-xs text-slate-500">
                Scored by: {{ $scorerNames ?: 'Assigned Scorer' }}
            </div>
        </div>
    </main>

    <x-footer />
    <x-bottom-nav />
</div>
