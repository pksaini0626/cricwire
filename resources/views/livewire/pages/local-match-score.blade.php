<div class="min-h-[100dvh] flex flex-col bg-slate-950 text-white" wire:poll.30s="heartbeat">
    {{-- Top Compact Score Header --}}
    <header class="shrink-0 border-b border-slate-800 bg-slate-900/95 px-3 py-2.5 sm:px-5">
        <div class="mx-auto max-w-6xl flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <span class="font-mono font-bold text-emerald-400">#{{ $match->public_match_id }}</span>
                    <span>•</span>
                    <span class="truncate">{{ $match->teamA?->name }} vs {{ $match->teamB?->name }}</span>
                    <span class="rounded-full bg-slate-800 px-2 py-0.5 text-[10px] font-bold uppercase text-slate-200">{{ str_replace('_', ' ', $match->status) }}</span>
                </div>
                @if ($inning)
                    <div class="mt-1 flex items-baseline gap-3">
                        <span class="text-xl sm:text-2xl font-black tracking-tight text-white">
                            {{ $inning->batting_team_id === $match->team_a_id ? $match->teamA?->short_name ?? $match->teamA?->name : $match->teamB?->short_name ?? $match->teamB?->name }}
                            {{ $inning->total_runs }}/{{ $inning->wickets }}
                        </span>
                        <span class="text-sm font-bold text-slate-300">({{ $inning->overs_display }} ov)</span>
                        <span class="text-xs font-semibold text-emerald-400">CRR: {{ $crr }}</span>
                    </div>
                    @if ($inning->innings_number === 2 && $inning->target_runs !== null)
                        <div class="mt-0.5 text-xs font-semibold text-amber-300">
                            Target: {{ $inning->target_runs }} • Need {{ $runsNeeded }} in {{ $ballsRemaining }} balls • RRR: {{ $rrr }}
                        </div>
                    @endif
                @endif
            </div>

            <div class="flex items-center gap-2">
                @if ($isActive)
                    <span class="rounded-full bg-emerald-500/20 border border-emerald-500/40 px-2.5 py-1 text-[11px] font-bold text-emerald-300">Active Scorer</span>
                    <button type="button" wire:click="releaseScoring" wire:loading.attr="disabled"
                            class="cursor-pointer rounded-lg border border-slate-700 bg-slate-800 px-2.5 py-1 text-xs font-bold text-slate-200 hover:bg-slate-700">
                        Release
                    </button>
                @else
                    <button type="button" wire:click="takeOver" wire:loading.attr="disabled"
                            class="cursor-pointer rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-black text-slate-950 hover:bg-amber-400">
                        Take Over Scoring
                    </button>
                @endif
            </div>
        </div>

        {{-- Current Over Ball Chips --}}
        @if ($inning && $currentOverBalls->isNotEmpty())
            <div class="mx-auto max-w-6xl mt-2 flex items-center gap-1.5 overflow-x-auto pb-0.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 shrink-0">This Over:</span>
                @foreach ($currentOverBalls as $ball)
                    @php
                        $chip = $ball->is_wicket ? 'W' : ($ball->extra_type ? strtoupper(substr($ball->extra_type, 0, 2)) . ($ball->runs > 0 ? '+' . $ball->runs : '') : ($ball->runs === 0 ? '•' : (string) $ball->runs));
                        $chipClass = $ball->is_wicket
                            ? 'bg-red-500/25 border-red-500/50 text-red-300'
                            : ($ball->runs === 4 ? 'bg-emerald-500/25 border-emerald-500/50 text-emerald-300'
                            : ($ball->runs === 6 ? 'bg-amber-500/25 border-amber-500/50 text-amber-300'
                            : 'bg-slate-800 border-slate-700 text-slate-200'));
                    @endphp
                    <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full border px-1.5 text-[11px] font-black {{ $chipClass }}">
                        {{ $chip }}
                    </span>
                @endforeach
            </div>
        @endif
    </header>

    {{-- Flash Messages --}}
    @if (session()->has('success') || session()->has('error'))
        <div class="mx-auto w-full max-w-6xl px-3 pt-2 sm:px-5">
            @if (session('success'))
                <div class="rounded-lg border border-emerald-500/40 bg-emerald-500/15 px-3 py-2 text-xs font-semibold text-emerald-200">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="rounded-lg border border-red-500/40 bg-red-500/15 px-3 py-2 text-xs font-semibold text-red-200">{{ session('error') }}</div>
            @endif
        </div>
    @endif

    {{-- Main Content: Mobile Zero-Scroll / Tablet 2-Column Split --}}
    <main class="mx-auto w-full max-w-6xl flex-1 flex flex-col md:grid md:grid-cols-12 gap-3 p-3 sm:p-5 overflow-hidden">
        {{-- Left Column (Mobile Full / Tablet 7 cols): Pre-match, Active Strip, & Keypad --}}
        <section class="md:col-span-7 flex flex-col justify-between gap-3 h-full">
            @if ($match->status === 'scheduled')
                {{-- Pre-Match Toss & Start --}}
                <div class="rounded-2xl border border-slate-800 bg-slate-900 p-4 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-black text-white">Pre-Match Toss</h2>
                        @if ($match->toss_status === 'completed' && $ballsCount === 0)
                            <button type="button" wire:click="undoToss" wire:loading.attr="disabled"
                                    class="cursor-pointer rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-1 text-xs font-bold text-amber-300 hover:bg-amber-500/20">
                                Undo Toss
                            </button>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-400 mb-1">Toss Winner</label>
                            <select wire:model="tossWinnerTeamId" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white" @disabled($match->toss_status === 'completed')>
                                <option value="{{ $match->team_a_id }}">{{ $match->teamA?->name }}</option>
                                <option value="{{ $match->team_b_id }}">{{ $match->teamB?->name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-400 mb-1">Decision</label>
                            <select wire:model="tossDecision" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-white" @disabled($match->toss_status === 'completed')>
                                <option value="bat">Bat First</option>
                                <option value="bowl">Bowl First</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($match->toss_status !== 'completed')
                            <button type="button" wire:click="saveToss" wire:loading.attr="disabled"
                                    class="cursor-pointer rounded-xl bg-emerald-500 px-4 py-2.5 text-sm font-black text-slate-950 hover:bg-emerald-400">
                                Save Toss
                            </button>
                        @else
                            <button type="button" wire:click="openStartMatchModal" wire:loading.attr="disabled"
                                    class="cursor-pointer rounded-xl bg-emerald-500 px-5 py-2.5 text-sm font-black text-slate-950 hover:bg-emerald-400">
                                Start Match
                            </button>
                        @endif
                    </div>
                </div>
            @elseif ($match->status === 'innings_break')
                <div class="rounded-2xl border border-amber-500/30 bg-slate-900 p-5 text-center space-y-3">
                    <h2 class="text-lg font-black text-amber-300">Innings Break</h2>
                    <p class="text-sm text-slate-300">1st Innings finished at {{ $firstInning?->total_runs }}/{{ $firstInning?->wickets }}. Target: {{ ($firstInning?->total_runs ?? 0) + 1 }} runs.</p>
                    <button type="button" wire:click="openStartMatchModal" wire:loading.attr="disabled"
                            class="cursor-pointer rounded-xl bg-emerald-500 px-5 py-3 text-sm font-black text-slate-950 hover:bg-emerald-400">
                        Start 2nd Innings
                    </button>
                </div>
            @elseif ($match->status === 'completed')
                <div class="rounded-2xl border border-emerald-500/30 bg-slate-900 p-5 space-y-3">
                    <h2 class="text-lg font-black text-emerald-400">Match Completed</h2>
                    <p class="text-sm text-slate-300">All innings are complete. Audited post-match corrections are available within 24 hours.</p>
                    <button type="button" wire:click="openPostEditModal" wire:loading.attr="disabled"
                            class="cursor-pointer rounded-xl border border-slate-700 bg-slate-800 px-4 py-2 text-xs font-bold text-white hover:bg-slate-700">
                        Post-Match Audited Edit
                    </button>
                </div>
            @else
                {{-- Active Players Strip --}}
                <div class="rounded-2xl border border-slate-800 bg-slate-900 p-3 grid grid-cols-3 gap-2 text-xs">
                    <button type="button" wire:click="swapStrike" wire:loading.attr="disabled" title="Tap to swap strike"
                            class="text-left rounded-xl border border-emerald-500/40 bg-emerald-500/10 p-2.5 hover:bg-emerald-500/15">
                        <div class="text-[10px] font-bold uppercase text-emerald-400">Striker *</div>
                        <div class="mt-0.5 font-black text-white truncate">{{ $strikerName }}</div>
                    </button>
                    <div class="rounded-xl border border-slate-800 bg-slate-950 p-2.5">
                        <div class="text-[10px] font-bold uppercase text-slate-400">Non-Striker</div>
                        <div class="mt-0.5 font-bold text-slate-200 truncate">{{ $nonStrikerName }}</div>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-950 p-2.5">
                        <div class="text-[10px] font-bold uppercase text-slate-400">Bowler</div>
                        <div class="mt-0.5 font-bold text-amber-300 truncate">{{ $bowlerName }}</div>
                    </div>
                </div>

                {{-- Fixed Bottom Thumb Keypad --}}
                <div class="mt-auto rounded-2xl border border-slate-800 bg-slate-900 p-3 space-y-2">
                    <div class="grid grid-cols-4 gap-2">
                        <button type="button" wire:click="scoreBall(0)" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-700 bg-slate-800 text-base font-black text-white hover:bg-slate-700">0</button>
                        <button type="button" wire:click="scoreBall(1)" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-700 bg-slate-800 text-base font-black text-white hover:bg-slate-700">1</button>
                        <button type="button" wire:click="scoreBall(2)" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-700 bg-slate-800 text-base font-black text-white hover:bg-slate-700">2</button>
                        <button type="button" wire:click="scoreBall(3)" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-700 bg-slate-800 text-base font-black text-white hover:bg-slate-700">3</button>

                        <button type="button" wire:click="scoreBall(4)" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl bg-emerald-500 text-base font-black text-slate-950 hover:bg-emerald-400">4</button>
                        <button type="button" wire:click="scoreBall(6)" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl bg-amber-500 text-base font-black text-slate-950 hover:bg-amber-400">6</button>
                        <button type="button" wire:click="openExtrasModal('wide')" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-sky-500/40 bg-sky-500/15 text-sm font-black text-sky-300 hover:bg-sky-500/25">WD</button>
                        <button type="button" wire:click="openExtrasModal('noball')" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-sky-500/40 bg-sky-500/15 text-sm font-black text-sky-300 hover:bg-sky-500/25">NB</button>

                        <button type="button" wire:click="openExtrasModal('bye')" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-700 bg-slate-800 text-xs font-black text-slate-200 hover:bg-slate-700">B / LB</button>
                        <button type="button" wire:click="openWicketModal" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl bg-red-600 text-base font-black text-white hover:bg-red-500">W</button>
                        <button type="button" wire:click="swapStrike" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-700 bg-slate-800 text-xs font-bold text-slate-200 hover:bg-slate-700">Swap</button>
                        <button type="button" wire:click="undoLastBall" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-amber-500/40 bg-amber-500/10 text-xs font-black text-amber-300 hover:bg-amber-500/20">Undo</button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="openRetireModal" wire:loading.attr="disabled" class="cursor-pointer rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-[11px] font-bold text-slate-300 hover:text-white">Retire Hurt</button>
                            <button type="button" wire:click="$set('showMoreSheet', true)" class="cursor-pointer rounded-lg border border-indigo-500/40 bg-indigo-500/15 px-2.5 py-1.5 text-[11px] font-bold text-indigo-300 hover:bg-indigo-500/25">More ⋯</button>
                            @if (\Illuminate\Support\Facades\Cache::has("local_match_live_status:{$match->id}") || $match->status === \App\Models\LocalMatch::STATUS_INNINGS_BREAK)
                                <button type="button" wire:click="resumeMatch" wire:loading.attr="disabled" class="cursor-pointer rounded-lg bg-emerald-500 px-3 py-1.5 text-[11px] font-black text-slate-950 hover:bg-emerald-400">Resume Match</button>
                            @endif
                            @else
                                <button type="button" wire:click="pauseMatch" wire:loading.attr="disabled" class="cursor-pointer rounded-lg border border-slate-700 bg-slate-950 px-2.5 py-1.5 text-[11px] font-bold text-slate-300 hover:text-white">Pause</button>
                            @endif
                        </div>
                        <button type="button" wire:click="completeMatch" wire:confirm="End this match now?" wire:loading.attr="disabled"
                                class="cursor-pointer rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-1.5 text-[11px] font-bold text-red-300 hover:bg-red-500/20">
                            End Match
                        </button>
                    </div>
                </div>
            @endif
        </section>

        {{-- Right Column (Tablet+): Recent Ball-by-Ball Commentary --}}
        <aside class="hidden md:flex md:col-span-5 flex-col rounded-2xl border border-slate-800 bg-slate-900 p-4 overflow-hidden">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-400 mb-3">Ball-by-Ball Feed</h3>
            <div class="flex-1 overflow-y-auto space-y-2 pr-1">
                @forelse ($recentBalls as $ball)
                    <div class="rounded-xl border border-slate-800 bg-slate-950 px-3 py-2 text-xs">
                        <div class="flex items-center justify-between text-[11px] text-slate-400">
                            <span class="font-mono font-bold text-emerald-400">{{ $ball->over_number }}.{{ $ball->ball_in_over }}</span>
                            <span>{{ $ball->is_wicket ? 'WICKET' : (($ball->runs + $ball->extras) . ' runs') }}</span>
                        </div>
                        <p class="mt-0.5 text-slate-200">{{ $ball->commentary }}</p>
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No balls bowled yet.</p>
                @endforelse
            </div>
        </aside>
    </main>

    {{-- Start Match / 2nd Innings Modal --}}
    @if ($showStartModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4">
            <div class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-4">
                <h3 class="text-base font-black text-white">Select Opening Players</h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">Striker</label>
                        <select wire:model="startStrikerId" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                            <option value="">-- Select Striker --</option>
                            @foreach ($battingSquad as $m)
                                <option value="{{ $m->id }}">{{ $m->player_name ?: $m->user?->name }}{{ ($m->user_id && $m->is_verified) ? '' : ' (Unverified)' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">Non-Striker</label>
                        <select wire:model="startNonStrikerId" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                            <option value="">-- Select Non-Striker --</option>
                            @foreach ($battingSquad as $m)
                                <option value="{{ $m->id }}">{{ $m->player_name ?: $m->user?->name }}{{ ($m->user_id && $m->is_verified) ? '' : ' (Unverified)' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">Opening Bowler</label>
                        <select wire:model="startBowlerId" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                            <option value="">-- Select Bowler --</option>
                            @foreach ($bowlingSquad as $m)
                                <option value="{{ $m->id }}">{{ $m->player_name ?: $m->user?->name }}{{ ($m->user_id && $m->is_verified) ? '' : ' (Unverified)' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showStartModal', false)" class="rounded-xl border border-slate-700 px-4 py-2 text-xs font-bold text-slate-300">Cancel</button>
                    <button type="button" wire:click="confirmStartInnings" class="rounded-xl bg-emerald-500 px-4 py-2 text-xs font-black text-slate-950">Start</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Wicket Modal --}}
    @if ($showWicketModal)
        @php
            $maxWicketsModal = max(1, ((int) ($match->players_per_side ?: 11)) - 1);
            $willBeAllOutModal = $inning && ($inning->wickets + 1) >= $maxWicketsModal;
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" @keydown.escape.window.prevent>
            <div class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-3">
                <h3 class="text-base font-black text-red-400">Record Wicket</h3>
                <div>
                    <label class="block text-xs font-bold text-slate-400 mb-1">Dismissal Type</label>
                    <select wire:model.live="wicketType" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        @foreach (['Bowled', 'Caught', 'LBW', 'Run Out', 'Stumped', 'Hit Wicket'] as $wt)
                            <option value="{{ $wt }}">{{ $wt }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($wicketType === 'Run Out')
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-400 mb-1">Out Player</label>
                            <select wire:model="outPlayer" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                                <option value="striker">Striker</option>
                                <option value="non_striker">Non-Striker</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-400 mb-1">Runs Completed</label>
                            <select wire:model="runOutRuns" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                                @foreach ([0, 1, 2, 3, 4] as $r)
                                    <option value="{{ $r }}">{{ $r }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endif
                <div>
                    <label class="block text-xs font-bold text-slate-400 mb-1">Fielder (Optional)</label>
                    <select wire:model="fielderMemberId" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        <option value="">Not applicable</option>
                        @foreach ($bowlingSquad as $m)
                            <option value="{{ $m->id }}">{{ $m->player_name ?: $m->user?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 mb-1">New Batter {{ $willBeAllOutModal ? '(All Out)' : '*' }}</label>
                    <select wire:model.live="newBatsmanMemberId" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        <option value="">-- Select Next Batter --</option>
                        @foreach ($battingSquad as $m)
                            <option value="{{ $m->id }}">{{ $m->player_name ?: $m->user?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showWicketModal', false)" class="rounded-xl border border-slate-700 px-4 py-2 text-xs font-bold text-slate-300">Cancel</button>
                    <button
                        type="button"
                        wire:click="confirmWicket"
                        @if(!$willBeAllOutModal && empty($newBatsmanMemberId)) disabled @endif
                        class="rounded-xl bg-red-600 px-4 py-2 text-xs font-black text-white disabled:opacity-40 disabled:cursor-not-allowed"
                    >Confirm Wicket</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Extras Modal --}}
    @if ($showExtrasModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4">
            <div class="w-full max-w-sm rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-3">
                <h3 class="text-base font-black text-sky-300 uppercase">{{ $extraModalType }} + Runs</h3>
                <select wire:model="extraModalType" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    <option value="wide">Wide (WD)</option>
                    <option value="noball">No Ball (NB)</option>
                    <option value="bye">Bye (B)</option>
                    <option value="legbye">Leg Bye (LB)</option>
                </select>
                <div>
                    <label class="block text-xs font-bold text-slate-400 mb-1">Additional Runs</label>
                    <select wire:model="extraAdditionalRuns" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        @foreach ([0, 1, 2, 3, 4, 6] as $r)
                            <option value="{{ $r }}">+{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showExtrasModal', false)" class="rounded-xl border border-slate-700 px-4 py-2 text-xs font-bold text-slate-300">Cancel</button>
                    <button type="button" wire:click="confirmExtras" class="rounded-xl bg-sky-500 px-4 py-2 text-xs font-black text-slate-950">Confirm</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Next Bowler Modal --}}
    @if ($showBowlerModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4">
            <div class="w-full max-w-sm rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-3">
                <h3 class="text-base font-black text-amber-300">Over Complete — Select Next Bowler</h3>
                <select wire:model="nextBowlerMemberId" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    <option value="">-- Select Bowler --</option>
                    @foreach ($bowlingSquad as $m)
                        @if ($m->id !== $lastOverBowlerMemberId)
                            <option value="{{ $m->id }}">{{ $m->player_name ?: $m->user?->name }}{{ ($m->user_id && $m->is_verified) ? '' : ' (Unverified)' }}</option>
                        @endif
                    @endforeach
                </select>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="confirmNextBowler" class="rounded-xl bg-emerald-500 px-4 py-2 text-xs font-black text-slate-950">Confirm Bowler</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Post-Match Audited Edit Modal --}}
    @if ($showPostEditModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4">
            <div class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-3">
                <h3 class="text-base font-black text-white">Post-Match Audited Edit</h3>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">Runs</label>
                        <input type="number" wire:model="editTotalRuns" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">Wickets</label>
                        <input type="number" wire:model="editWickets" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 mb-1">Legal Balls</label>
                        <input type="number" wire:model="editLegalBalls" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-400 mb-1">Audit Note (Required)</label>
                    <input type="text" wire:model="editNote" placeholder="Reason for scorecard correction..." class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showPostEditModal', false)" class="rounded-xl border border-slate-700 px-4 py-2 text-xs font-bold text-slate-300">Cancel</button>
                    <button type="button" wire:click="savePostMatchEdit" class="rounded-xl bg-emerald-500 px-4 py-2 text-xs font-black text-slate-950">Save & Log</button>
                </div>
            </div>
        </div>
    @endif

    {{-- More Actions Bottom-Sheet --}}
    @if ($showMoreSheet)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/75 p-0 sm:p-4" wire:click.self="$set('showMoreSheet', false)">
            <div class="w-full max-w-md rounded-t-2xl sm:rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-white">Match Actions</h3>
                    <button type="button" wire:click="$set('showMoreSheet', false)" class="text-slate-400 hover:text-white text-sm font-bold">✕</button>
                </div>

                <div class="space-y-2">
                    <button type="button" wire:click="$set('showMidOverBowlerModal', true); $set('showMoreSheet', false)" class="w-full text-left px-4 py-3 rounded-xl bg-slate-950 hover:bg-slate-800 border border-slate-800 text-sm font-bold text-white transition">
                        🔄 Bowler Change (Mid-Over)
                        <span class="block text-[11px] font-normal text-slate-400">Replace current bowler without losing balls bowled</span>
                    </button>

                    <button type="button" wire:click="setLiveBreakStatus('innings_break')" class="w-full text-left px-4 py-3 rounded-xl bg-slate-950 hover:bg-slate-800 border border-slate-800 text-sm font-bold text-amber-300 transition">
                        ⏸️ Innings Break
                    </button>

                    <button type="button" wire:click="setLiveBreakStatus('rain_delay')" class="w-full text-left px-4 py-3 rounded-xl bg-slate-950 hover:bg-slate-800 border border-slate-800 text-sm font-bold text-sky-300 transition">
                        🌧️ Rain Delay
                    </button>

                    <div class="rounded-xl bg-slate-950 border border-slate-800 p-3 space-y-2">
                        <button type="button" wire:click="$toggle('showInjuryOptions')" class="w-full text-left text-sm font-bold text-rose-300 flex items-center justify-between">
                            <span>🩹 Injury Break</span>
                            <span class="text-xs text-slate-400">{{ $showInjuryOptions ? '▲' : '▼' }}</span>
                        </button>
                        @if ($showInjuryOptions)
                            <div class="grid grid-cols-3 gap-2 pt-1">
                                <button type="button" wire:click="setLiveBreakStatus('injury_break', 'Bowler')" class="px-2.5 py-2 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/30 text-xs font-bold text-rose-200">Bowler</button>
                                <button type="button" wire:click="setLiveBreakStatus('injury_break', 'Fielder')" class="px-2.5 py-2 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/30 text-xs font-bold text-rose-200">Fielder</button>
                                <button type="button" wire:click="setLiveBreakStatus('injury_break', 'Batter')" class="px-2.5 py-2 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/30 text-xs font-bold text-rose-200">Batter</button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Mid-Over Bowler Change Modal --}}
    @if ($showMidOverBowlerModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4">
            <div class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-3">
                <h3 class="text-base font-black text-emerald-400">Mid-Over Bowler Replacement</h3>
                <p class="text-xs text-slate-400">Select a replacement bowler from the fielding XI to finish this over.</p>
                <select wire:model="midOverBowlerMemberId" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    <option value="">-- Select Replacement Bowler --</option>
                    @foreach ($bowlingSquad as $m)
                        @if ((int) $m->id !== (int) $lastOverBowlerMemberId && (int) $m->id !== (int) $bowlerMemberId)
                            <option value="{{ $m->id }}">{{ $m->player_name ?: $m->user?->name }}</option>
                        @endif
                    @endforeach
                </select>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showMidOverBowlerModal', false)" class="rounded-xl border border-slate-700 px-4 py-2 text-xs font-bold text-slate-300">Cancel</button>
                    <button type="button" wire:click="changeMidOverBowler" class="rounded-xl bg-emerald-500 px-4 py-2 text-xs font-black text-slate-950">Confirm Bowler</button>
                </div>
            </div>
        </div>
    @endif
</div>
