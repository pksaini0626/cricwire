<div class="min-h-[100dvh] flex flex-col bg-slate-50 text-slate-900" wire:poll.30s="heartbeat">
    {{-- Top Compact Score Header --}}
    <header class="shrink-0 border-b border-slate-200 bg-white/95 px-3 py-2.5 sm:px-5">
        <div class="mx-auto max-w-6xl flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0">
                <div class="flex items-center gap-2 text-xs text-slate-600">
                    @if (filled($match->public_match_id))
                        <span class="font-mono font-bold text-emerald-700">#{{ $match->public_match_id }}</span>
                        <span>•</span>
                    @endif
                    <span class="truncate">{{ $match->teamA?->name }} vs {{ $match->teamB?->name }}</span>
                    <span class="rounded-full bg-white px-2 py-0.5 text-[10px] font-bold uppercase text-slate-700">{{ str_replace('_', ' ', $needsSetup ? 'setup_pending' : $match->status) }}</span>
                </div>
                @if ($inning)
                    <div class="mt-1 flex items-baseline gap-3">
                        <span class="text-xl sm:text-2xl font-black tracking-tight text-slate-900">
                            {{ $inning->batting_team_id === $match->team_a_id ? $match->teamA?->short_name ?? $match->teamA?->name : $match->teamB?->short_name ?? $match->teamB?->name }}
                            {{ $inning->total_runs }}/{{ $inning->wickets }}
                        </span>
                        <span class="text-sm font-bold text-slate-600">({{ $inning->overs_display }} ov)</span>
                        <span class="text-xs font-semibold text-emerald-700">CRR: {{ $crr }}</span>
                    </div>
                    @if ($inning->innings_number === 2 && $inning->target_runs !== null)
                        <div class="mt-0.5 text-xs font-semibold text-amber-700">
                            Target: {{ $inning->target_runs }} • Need {{ $runsNeeded }} in {{ $ballsRemaining }} balls • RRR: {{ $rrr }}
                        </div>
                    @endif
                @endif
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('local-cricket.landing') }}" wire:navigate
                   class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition">
                    ← Dashboard
                </a>
                @if ($isActive)
                    <span class="rounded-full bg-emerald-500/20 border border-emerald-500/40 px-2.5 py-1 text-[11px] font-bold text-emerald-700">Active Scorer</span>
                    <button type="button" wire:click="releaseScoring" wire:loading.attr="disabled"
                            class="cursor-pointer rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-100">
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
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-600 shrink-0">This Over:</span>
                @foreach ($currentOverBalls as $ball)
                    @php
                        $chip = $ball->is_wicket ? 'W' : ($ball->extra_type ? strtoupper(substr($ball->extra_type, 0, 2)) . ($ball->runs > 0 ? '+' . $ball->runs : '') : ($ball->runs === 0 ? '•' : (string) $ball->runs));
                        $chipClass = $ball->is_wicket
                            ? 'bg-rose-50 border-rose-300 text-rose-700'
                            : ($ball->runs === 4 ? 'bg-emerald-50 border-emerald-300 text-emerald-700'
                            : ($ball->runs === 6 ? 'bg-amber-50 border-amber-300 text-amber-800'
                            : 'bg-white border-slate-300 text-slate-700'));
                    @endphp
                    <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full border px-1.5 text-[11px] font-black {{ $chipClass }}">
                        {{ $chip }}
                    </span>
                @endforeach
            </div>
        @endif
    </header>

    {{-- Flash Messages (High-contrast & sticky so errors are never missed) --}}
    @if (session()->has('success') || session()->has('error'))
        <div class="sticky top-0 z-40 mx-auto w-full max-w-6xl px-3 pt-2 sm:px-5">
            @if (session('success'))
                <div role="status" class="rounded-xl border border-emerald-700 bg-emerald-600 px-4 py-3 text-xs sm:text-sm font-bold text-white shadow-md flex items-center gap-2">
                    <span>✓</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div role="alert" class="rounded-xl border border-rose-700 bg-rose-600 px-4 py-3 text-xs sm:text-sm font-bold text-white shadow-md flex items-center gap-2">
                    <span>⚠</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif
        </div>
    @endif

    {{-- Main Content: Mobile Zero-Scroll / Tablet 2-Column Split --}}
    <main class="mx-auto w-full max-w-6xl flex-1 flex flex-col md:grid md:grid-cols-12 gap-3 p-3 sm:p-5 overflow-hidden">
        {{-- Left Column (Mobile Full / Tablet 7 cols): Pre-match, Active Strip, & Keypad --}}
        <section class="md:col-span-7 flex flex-col justify-between gap-3 h-full">
            @if ($needsSetup)
                {{-- Pre-Match Setup: Step 1 Toss -> Step 2 Squad Lock (if needed) & Opening Players --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-4 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <span class="inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-amber-800">
                                {{ $match->toss_status === 'completed' ? 'Step 2 of 2 • Ready to Start' : 'Step 1 of 2 • Toss Pending' }}
                            </span>
                            <h2 class="mt-1 text-base font-black text-slate-900">
                                {{ $match->toss_status === 'completed' ? 'Start Match & Select Opening Players' : 'Pre-Match Toss' }}
                            </h2>
                        </div>
                        @if ($match->toss_status === 'completed' && $ballsCount === 0)
                            <button type="button" wire:click="undoToss" wire:loading.attr="disabled"
                                    class="cursor-pointer rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-1 text-xs font-bold text-amber-700 hover:bg-amber-500/20">
                                Undo Toss
                            </button>
                        @endif
                    </div>

                    @if ($match->status === 'live' && ! $inning)
                        <div class="rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-900">
                            Match start pending: 1st innings has not been initialized yet. Complete the steps below to start live ball-by-ball scoring.
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Toss Winner</label>
                            <select wire:model="tossWinnerTeamId" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-slate-900" @disabled($match->toss_status === 'completed')>
                                <option value="{{ $match->team_a_id }}">{{ $match->teamA?->name }}</option>
                                <option value="{{ $match->team_b_id }}">{{ $match->teamB?->name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Decision</label>
                            <select wire:model="tossDecision" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-slate-900" @disabled($match->toss_status === 'completed')>
                                <option value="bat">Bat First</option>
                                <option value="bowl">Bowl First</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if ($match->toss_status !== 'completed')
                            <button type="button" wire:click="saveToss" wire:loading.attr="disabled"
                                    class="cursor-pointer rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-black text-white hover:bg-emerald-700">
                                Save Toss &amp; Continue
                            </button>
                        @else
                            <button type="button" wire:click="openStartMatchModal" wire:loading.attr="disabled"
                                    class="cursor-pointer rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-black text-white hover:bg-emerald-700">
                                Select Squad / Opening Players &amp; Start Match
                            </button>
                        @endif
                    </div>
                </div>
            @elseif ($match->status === 'innings_break')
                <div class="rounded-2xl border border-amber-500/30 bg-white p-5 text-center space-y-3">
                    <h2 class="text-lg font-black text-amber-700">Innings Break</h2>
                    <p class="text-sm text-slate-600">1st Innings finished at {{ $firstInning?->total_runs }}/{{ $firstInning?->wickets }}. Target: {{ ($firstInning?->total_runs ?? 0) + 1 }} runs.</p>
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        <button type="button" wire:click="openStartMatchModal" wire:loading.attr="disabled"
                                class="cursor-pointer rounded-xl bg-emerald-500 px-5 py-3 text-sm font-black text-slate-950 hover:bg-emerald-400">
                            Start 2nd Innings
                        </button>
                        <button type="button" wire:click="openUndoModal" wire:loading.attr="disabled"
                                class="cursor-pointer rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-xs font-black text-amber-700 hover:bg-amber-500/20">
                            Undo Last Ball
                        </button>
                    </div>
                </div>
            @elseif (in_array($match->status, ['completed', 'pending_confirmation', 'disputed'], true))
                <div class="rounded-2xl border border-emerald-500/30 bg-white p-5 space-y-3">
                    <h2 class="text-lg font-black {{ $match->status === 'disputed' ? 'text-rose-700' : ($match->status === 'pending_confirmation' ? 'text-amber-700' : 'text-emerald-700') }}">
                        {{ $match->status === 'disputed' ? 'Result Disputed' : ($match->status === 'pending_confirmation' ? 'Result Pending Confirmation' : 'Match Completed') }}
                    </h2>
                    @if ($match->result_text)
                        <p class="text-base font-bold text-slate-900">{{ $match->result_text }}</p>
                    @endif
                    <p class="text-sm text-slate-600">
                        @if ($match->status === 'pending_confirmation')
                            Awaiting confirmation from both captains (auto-confirms in 6 hours if not disputed).
                        @elseif ($match->status === 'disputed')
                            Disputed by a captain{{ $match->dispute_reason ? ': ' . $match->dispute_reason : '.' }}
                        @else
                            All innings are complete. Audited post-match corrections are available within 24 hours.
                        @endif
                    </p>
                    <div class="flex flex-wrap gap-2">
                        @if ($match->status === 'completed')
                            <button type="button" wire:click="openPostEditModal" wire:loading.attr="disabled"
                                    class="cursor-pointer rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-900 hover:bg-slate-100">
                                Post-Match Audited Edit
                            </button>
                        @endif
                        @if (empty($match->captain_a_confirmed_at) && empty($match->captain_b_confirmed_at))
                            <button type="button" wire:click="openUndoModal" wire:loading.attr="disabled"
                                    class="cursor-pointer rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-2 text-xs font-black text-amber-700 hover:bg-amber-500/20">
                                Undo Last Ball
                            </button>
                        @endif
                    </div>
                </div>
            @else
                {{-- Last Ball Strip + Note Pill (Visually separate from keypad) --}}
                @if ($lastBall)
                    <div class="rounded-xl border border-slate-200 bg-white/95 px-3 py-2 space-y-1.5"
                         x-data="{ highlight: false, timer: null }"
                         @ball-scored.window="highlight = true; clearTimeout(timer); timer = setTimeout(() => highlight = false, 4500)">
                        <div class="flex items-center justify-between gap-2">
                            <div class="min-w-0 text-xs text-slate-600 truncate">
                                <span class="font-bold text-slate-600">Last ball</span>
                                <span class="font-mono font-bold text-emerald-700 ml-1">{{ $lastBall->over_number }}.{{ $lastBall->ball_in_over }}</span>
                                <span class="ml-1">{{ \App\Services\LocalCricketNoteService::cleanDisplayText($lastBall->commentary) }}</span>
                            </div>
                            @if ($canManageNotes)
                                <button type="button"
                                        wire:click="openBallNoteModal({{ $lastBall->id }})"
                                        :class="highlight ? 'ring-2 ring-amber-400 bg-amber-50 border-amber-400 text-amber-800' : '{{ filled($lastBall->scorer_note) ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-slate-300 bg-slate-50 text-slate-700 hover:border-slate-400' }}'"
                                        class="shrink-0 cursor-pointer rounded-full border px-2.5 py-1 text-[11px] font-bold transition">
                                    {{ filled($lastBall->scorer_note) ? 'Note added' : '+ Note' }}
                                </button>
                            @endif
                        </div>

                        {{-- Compact / Collapsible Mobile Commentary Preview --}}
                        <div class="md:hidden">
                            @if (filled($lastBall->scorer_note))
                                <div class="flex items-center justify-between gap-2 text-[11px] text-amber-900 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1">
                                    <span class="truncate"><span class="font-bold text-amber-700">Note:</span> {{ $lastBall->scorer_note }}</span>
                                    <button type="button" wire:click="$toggle('showMobileCommentaryPreview')" class="shrink-0 text-[10px] font-bold text-slate-600 hover:text-slate-900">
                                        {{ $showMobileCommentaryPreview ? 'Hide' : 'Recent' }}
                                    </button>
                                </div>
                            @else
                                <div class="flex justify-end">
                                    <button type="button" wire:click="$toggle('showMobileCommentaryPreview')" class="text-[10px] font-bold text-slate-600 hover:text-slate-900">
                                        {{ $showMobileCommentaryPreview ? 'Hide Recent Balls ▲' : 'Recent Balls ▼' }}
                                    </button>
                                </div>
                            @endif

                            @if ($showMobileCommentaryPreview)
                                <div class="mt-1.5 max-h-32 overflow-y-auto space-y-1 border-t border-slate-200 pt-1.5">
                                    @foreach ($recentBalls->take(5) as $mBall)
                                        <div class="flex items-start justify-between gap-2 rounded-lg bg-slate-50 px-2 py-1 text-[11px]">
                                            <div class="min-w-0">
                                                <span class="font-mono font-bold text-emerald-700">{{ $mBall->over_number }}.{{ $mBall->ball_in_over }}</span>
                                                <span class="text-slate-600 ml-1">{{ \App\Services\LocalCricketNoteService::cleanDisplayText($mBall->commentary) }}</span>
                                                @if (filled($mBall->scorer_note))
                                                    <div class="text-amber-700 text-[10px] mt-0.5">Note: {{ $mBall->scorer_note }}</div>
                                                @endif
                                            </div>
                                            @if ($canManageNotes)
                                                <button type="button" wire:click="openBallNoteModal({{ $mBall->id }})" class="shrink-0 inline-flex items-center gap-1 rounded-full border border-slate-300 px-2 py-0.5 text-[10px] font-bold text-slate-600">
                                                    @if (filled($mBall->scorer_note))
                                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                                                    @endif
                                                    <span>{{ filled($mBall->scorer_note) ? 'Edit' : '+ Note' }}</span>
                                                </button>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- Active Players Strip (Tap any card or button to select/change Striker, Non-Striker, Bowler) --}}
                <div class="rounded-2xl border {{ $needsPlayers ? 'border-amber-400 bg-amber-50/40' : 'border-slate-200 bg-white' }} p-3 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider {{ $needsPlayers ? 'text-amber-800' : 'text-slate-500' }}">
                            {{ $needsPlayers ? '⚠ Select Striker, Non-Striker & Bowler' : 'Active Players' }}
                        </span>
                        <button type="button" wire:click="openPlayerSelectModal" wire:loading.attr="disabled"
                                class="cursor-pointer rounded-lg border border-emerald-300 bg-emerald-50 hover:bg-emerald-100 px-2.5 py-1 text-[10px] font-bold text-emerald-800 transition">
                            {{ $needsPlayers ? 'Select Players' : 'Change Players' }}
                        </button>
                    </div>
                    <div class="grid grid-cols-3 gap-2 text-xs">
                        <button type="button" wire:click="openPlayerSelectModal" wire:loading.attr="disabled" title="Tap to select/change Striker"
                                class="cursor-pointer text-left rounded-xl border border-emerald-500/40 bg-emerald-500/10 p-2.5 hover:bg-emerald-500/15 transition">
                            <div class="text-[10px] font-bold uppercase text-emerald-700">Striker *</div>
                            <div class="mt-0.5 flex items-center gap-1 min-w-0 font-black {{ $strikerMemberId ? 'text-slate-900' : 'text-amber-700' }}">
                                <span class="truncate">{{ $strikerMemberId ? $strikerName : 'Tap to select' }}</span>
                                @if ($strikerVerified)
                                    <span title="Verified Player" class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-emerald-500/20 text-emerald-700 shrink-0">
                                        <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    </span>
                                @endif
                            </div>
                        </button>
                        <button type="button" wire:click="openPlayerSelectModal" wire:loading.attr="disabled" title="Tap to select/change Non-Striker"
                                class="cursor-pointer text-left rounded-xl border border-slate-200 bg-slate-50 p-2.5 hover:bg-slate-100 transition">
                            <div class="text-[10px] font-bold uppercase text-slate-600">Non-Striker</div>
                            <div class="mt-0.5 flex items-center gap-1 min-w-0 font-bold {{ $nonStrikerMemberId ? 'text-slate-700' : 'text-amber-700' }}">
                                <span class="truncate">{{ $nonStrikerMemberId ? $nonStrikerName : 'Tap to select' }}</span>
                                @if ($nonStrikerVerified)
                                    <span title="Verified Player" class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-emerald-500/20 text-emerald-700 shrink-0">
                                        <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    </span>
                                @endif
                            </div>
                        </button>
                        <button type="button" wire:click="openPlayerSelectModal" wire:loading.attr="disabled" title="Tap to select/change Bowler"
                                class="cursor-pointer text-left rounded-xl border border-slate-200 bg-slate-50 p-2.5 hover:bg-slate-100 transition">
                            <div class="text-[10px] font-bold uppercase text-slate-600">Bowler</div>
                            <div class="mt-0.5 flex items-center gap-1 min-w-0 font-bold text-amber-700">
                                <span class="truncate">{{ $bowlerMemberId ? $bowlerName : 'Tap to select' }}</span>
                                @if ($bowlerVerified)
                                    <span title="Verified Player" class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-emerald-500/20 text-emerald-700 shrink-0">
                                        <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    </span>
                                @endif
                            </div>
                        </button>
                    </div>
                </div>

                {{-- Fixed Bottom Thumb Keypad --}}
                <div class="mt-auto rounded-2xl border border-slate-200 bg-white p-3 space-y-2">
                    <div class="grid grid-cols-4 gap-2">
                        <button type="button" wire:click="scoreBall(0)" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-300 bg-white text-base font-black text-slate-900 hover:bg-slate-100">0</button>
                        <button type="button" wire:click="scoreBall(1)" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-300 bg-white text-base font-black text-slate-900 hover:bg-slate-100">1</button>
                        <button type="button" wire:click="scoreBall(2)" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-300 bg-white text-base font-black text-slate-900 hover:bg-slate-100">2</button>
                        <button type="button" wire:click="scoreBall(3)" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-300 bg-white text-base font-black text-slate-900 hover:bg-slate-100">3</button>

                        <button type="button" wire:click="scoreBall(4)" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl bg-emerald-500 text-base font-black text-slate-950 hover:bg-emerald-400">4</button>
                        <button type="button" wire:click="scoreBall(6)" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl bg-amber-500 text-base font-black text-slate-950 hover:bg-amber-400">6</button>
                        <button type="button" wire:click="openExtrasModal('wide')" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-sky-500/40 bg-sky-500/15 text-sm font-black text-sky-700 hover:bg-sky-500/25">WD</button>
                        <button type="button" wire:click="openExtrasModal('noball')" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-sky-500/40 bg-sky-500/15 text-sm font-black text-sky-700 hover:bg-sky-500/25">NB</button>

                        <button type="button" wire:click="openExtrasModal('bye')" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-300 bg-white text-xs font-black text-slate-700 hover:bg-slate-100">B / LB</button>
                        <button type="button" wire:click="openWicketModal" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl bg-red-600 text-base font-black text-white hover:bg-red-700">W</button>
                        <button type="button" wire:click="swapStrike" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-700 hover:bg-slate-100">Swap</button>
                        <button type="button" wire:click="openUndoModal" wire:loading.attr="disabled" class="cursor-pointer min-h-[52px] rounded-xl border border-amber-500/40 bg-amber-500/10 text-xs font-black text-amber-700 hover:bg-amber-500/20">Undo</button>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="openRetireModal" wire:loading.attr="disabled" class="cursor-pointer rounded-lg border border-slate-300 bg-slate-50 px-2.5 py-1.5 text-[11px] font-bold text-slate-600 hover:text-slate-900">Retire Hurt</button>
                            <button type="button" wire:click="$set('showMoreSheet', true)" class="cursor-pointer rounded-lg border border-indigo-300 bg-indigo-50 px-2.5 py-1.5 text-[11px] font-bold text-indigo-700 hover:bg-indigo-100">More ⋯</button>
                            @if ($match->status === \App\Models\LocalMatch::STATUS_LIVE && \Illuminate\Support\Facades\Cache::has("local_match_live_status:{$match->id}"))
                                <button type="button" wire:click="resumeMatch" wire:loading.attr="disabled" class="cursor-pointer rounded-lg bg-emerald-500 px-3 py-1.5 text-[11px] font-black text-slate-950 hover:bg-emerald-400">Resume Match</button>
                            @elseif ($match->status === \App\Models\LocalMatch::STATUS_LIVE)
                                <button type="button" wire:click="pauseMatch" wire:loading.attr="disabled" class="cursor-pointer rounded-lg border border-slate-300 bg-slate-50 px-2.5 py-1.5 text-[11px] font-bold text-slate-600 hover:text-slate-900">Pause</button>
                            @endif
                        </div>
                        <button type="button" wire:click="openEndMatchModal" wire:loading.attr="disabled"
                                class="cursor-pointer rounded-lg border border-rose-300 bg-rose-50 px-3 py-1.5 text-[11px] font-bold text-rose-700 hover:bg-rose-100">
                            End Match
                        </button>
                    </div>
                </div>
            @endif
        </section>

        {{-- Right Column (Tablet+): Recent Ball-by-Ball Commentary --}}
        <aside class="hidden md:flex md:col-span-5 flex-col rounded-2xl border border-slate-200 bg-white p-4 overflow-hidden">
            <h3 class="text-xs font-black uppercase tracking-wider text-slate-600 mb-3">Ball-by-Ball Feed</h3>
            <div class="flex-1 overflow-y-auto space-y-2 pr-1">
                @forelse ($recentBalls as $ball)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                        <div class="flex items-center justify-between text-[11px] text-slate-600">
                            <div class="flex items-center gap-1.5">
                                <span class="font-mono font-bold text-emerald-700">{{ $ball->over_number }}.{{ $ball->ball_in_over }}</span>
                                @if (filled($ball->scorer_note))
                                    <span title="Note added" class="inline-block h-2 w-2 rounded-full bg-amber-400"></span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                <span>{{ $ball->is_wicket ? 'WICKET' : (($ball->runs + $ball->extras) . ' runs') }}</span>
                                @if ($canManageNotes)
                                    <button type="button"
                                            wire:click="openBallNoteModal({{ $ball->id }})"
                                            class="cursor-pointer rounded-full border border-slate-300 px-2 py-0.5 text-[10px] font-bold text-slate-600 hover:border-amber-400/60 hover:text-amber-700">
                                        {{ filled($ball->scorer_note) ? 'Note' : '+ Note' }}
                                    </button>
                                @endif
                            </div>
                        </div>
                        <p class="mt-0.5 text-slate-700">{{ \App\Services\LocalCricketNoteService::cleanDisplayText($ball->commentary) }}</p>
                        @if (filled($ball->scorer_note))
                            <p class="mt-1 text-[11px] text-amber-700">
                                <span class="inline-block rounded bg-amber-500/15 border border-amber-500/30 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-700 mr-1">Note</span>
                                {{ $ball->scorer_note }}
                            </p>
                        @endif
                    </div>
                @empty
                    <p class="text-xs text-slate-500">No balls bowled yet.</p>
                @endforelse
            </div>
        </aside>
    </main>

    {{-- Start Match / 2nd Innings Modal --}}
    @if ($showSquadLockModal)
        @php
            $lockTeam = $squadLockStep === 'team_a' ? $match->teamA : $match->teamB;
            $lockMembers = \App\Models\LocalTeamMember::with('user')
                ->where('local_team_id', $lockTeam?->id)
                ->where('status', 'active')
                ->orderBy('id')
                ->get();
            $lockModel = $squadLockStep === 'team_a' ? 'selectedTeamAMemberIds' : 'selectedTeamBMemberIds';
            $lockSelectedCount = count($squadLockStep === 'team_a' ? $selectedTeamAMemberIds : $selectedTeamBMemberIds);
            $lockExpectedCount = min($requiredPlayers, $lockMembers->count());
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" wire:click.self="$set('showSquadLockModal', false)">
            <div class="w-full max-w-md max-h-[85vh] overflow-y-auto rounded-2xl bg-white border border-slate-200 p-5 space-y-4 shadow-xl">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-teal-700">Step {{ $squadLockStep === 'team_a' ? '1 of 2' : '2 of 2' }}</div>
                        <h3 class="text-base font-bold text-slate-900">Confirm {{ $lockTeam?->name ?? 'Team' }} Playing Squad</h3>
                    </div>
                    <button type="button" wire:click="$set('showSquadLockModal', false)" class="text-slate-500 hover:text-slate-900 font-bold">✕</button>
                </div>
                @if (session('error'))
                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">{{ session('error') }}</div>
                @endif
                <div class="flex items-center justify-between text-xs text-slate-600">
                    <span>Select playing squad to lock (captains haven't locked yet).</span>
                    <span class="shrink-0 rounded-full px-2 py-0.5 font-bold {{ $lockSelectedCount === $lockExpectedCount ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $lockSelectedCount }} / {{ $lockExpectedCount }}
                    </span>
                </div>
                <div class="space-y-2">
                    @foreach($lockMembers as $lm)
                        @php $pName = $lm->user?->name ?: ($lm->player_name ?: 'Player'); @endphp
                        <label class="flex items-center gap-3 p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                            <input type="checkbox" value="{{ $lm->id }}" wire:model.live="{{ $lockModel }}" class="w-4 h-4 rounded border-slate-300 text-teal-700">
                            <span class="text-sm font-semibold text-slate-900 flex-1">{{ $pName }}</span>
                            <span class="text-[11px] text-slate-500">{{ ucwords(str_replace('_', ' ', (string) ($lm->playing_role ?? 'player'))) }}</span>
                        </label>
                    @endforeach
                </div>
                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                    @if($squadLockStep === 'team_b')
                        <button type="button" wire:click="$set('squadLockStep', 'team_a')" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700">&larr; Back</button>
                    @else
                        <button type="button" wire:click="$set('showSquadLockModal', false)" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700">Cancel</button>
                    @endif
                    <button type="button" wire:click="confirmSquadLockStep" wire:loading.attr="disabled" class="cursor-pointer px-4 py-2 rounded-xl bg-teal-700 hover:bg-teal-800 text-white text-xs font-bold">
                        {{ $squadLockStep === 'team_a' ? 'Confirm & Next (Team B) →' : 'Lock Squads & Continue →' }}
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if ($showStartModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4">
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
                <h3 class="text-base font-black text-slate-900">Select Opening Players</h3>
                @if (session('error'))
                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">{{ session('error') }}</div>
                @endif
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Striker</label>
                        <select wire:model="startStrikerId" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                            <option value="">-- Select Striker --</option>
                            @foreach ($battingSquad as $m)
                                <option value="{{ $m->id }}">{{ $m->player_name ?: $m->user?->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Non-Striker</label>
                        <select wire:model="startNonStrikerId" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                            <option value="">-- Select Non-Striker --</option>
                            @foreach ($battingSquad as $m)
                                <option value="{{ $m->id }}">{{ $m->player_name ?: $m->user?->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Opening Bowler</label>
                        <select wire:model="startBowlerId" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                            <option value="">-- Select Bowler --</option>
                            @foreach ($bowlingSquad as $m)
                                <option value="{{ $m->id }}">{{ $m->player_name ?: $m->user?->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showStartModal', false)" class="cursor-pointer rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600">Cancel</button>
                    <button type="button" wire:click="confirmStartInnings" wire:loading.attr="disabled" class="cursor-pointer rounded-xl bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-xs font-black text-white">Start Match</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Select / Change Active Players Modal --}}
    @if ($showPlayerSelectModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" wire:click.self="$set('showPlayerSelectModal', false)">
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 space-y-4 shadow-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900">Select Active Players</h3>
                    <button type="button" wire:click="$set('showPlayerSelectModal', false)" class="text-slate-500 hover:text-slate-900 font-bold">✕</button>
                </div>
                @if (session('error'))
                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">{{ session('error') }}</div>
                @endif
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Striker *</label>
                        <select wire:model="selectStrikerId" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                            <option value="">-- Select Striker --</option>
                            @foreach ($battingSquad as $m)
                                @php $isOut = in_array((int) $m->id, $dismissedMemberIds ?? [], true); @endphp
                                <option value="{{ $m->id }}" @disabled($isOut) class="{{ $isOut ? 'text-slate-400 bg-slate-100' : '' }}">
                                    {{ $m->player_name ?: $m->user?->name }}{{ $isOut ? ' (Out)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Non-Striker *</label>
                        <select wire:model="selectNonStrikerId" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                            <option value="">-- Select Non-Striker --</option>
                            @foreach ($battingSquad as $m)
                                @php $isOut = in_array((int) $m->id, $dismissedMemberIds ?? [], true); @endphp
                                <option value="{{ $m->id }}" @disabled($isOut) class="{{ $isOut ? 'text-slate-400 bg-slate-100' : '' }}">
                                    {{ $m->player_name ?: $m->user?->name }}{{ $isOut ? ' (Out)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Bowler *</label>
                        <select wire:model="selectBowlerId" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                            <option value="">-- Select Bowler --</option>
                            @foreach ($bowlingSquad as $m)
                                <option value="{{ $m->id }}">{{ $m->player_name ?: $m->user?->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" wire:click="$set('showPlayerSelectModal', false)" class="cursor-pointer rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600">Cancel</button>
                    <button type="button" wire:click="confirmActivePlayers" wire:loading.attr="disabled" class="cursor-pointer rounded-xl bg-emerald-600 hover:bg-emerald-700 px-4 py-2 text-xs font-black text-white">Save Players</button>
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
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                <h3 class="text-base font-black text-red-400">Record Wicket</h3>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Dismissal Type</label>
                    <select wire:model.live="wicketType" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                        @foreach (['Bowled', 'Caught', 'LBW', 'Run Out', 'Stumped', 'Hit Wicket'] as $wt)
                            <option value="{{ $wt }}">{{ $wt }}</option>
                        @endforeach
                    </select>
                </div>
                @if ($wicketType === 'Run Out')
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Out Player</label>
                            <select wire:model="outPlayer" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                                <option value="striker">Striker</option>
                                <option value="non_striker">Non-Striker</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-600 mb-1">Runs Completed</label>
                            <select wire:model="runOutRuns" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                                @foreach ([0, 1, 2, 3, 4] as $r)
                                    <option value="{{ $r }}">{{ $r }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                @endif
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Fielder (Optional)</label>
                    <select wire:model="fielderMemberId" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                        <option value="">Not applicable</option>
                        @foreach ($bowlingSquad as $m)
                            <option value="{{ $m->id }}">{{ $m->player_name ?: $m->user?->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">New Batter {{ $willBeAllOutModal ? '(All Out)' : '*' }}</label>
                    @php
                        $wicketDismissedId = ($outPlayer === 'non_striker' && $wicketType === 'Run Out')
                            ? (int) $nonStrikerMemberId
                            : (int) $strikerMemberId;
                        $otherBattingId = ($outPlayer === 'non_striker' && $wicketType === 'Run Out')
                            ? (int) $strikerMemberId
                            : (int) $nonStrikerMemberId;
                    @endphp
                    <select wire:model.live="newBatsmanMemberId" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                        <option value="">-- Select Next Batter --</option>
                        @foreach ($battingSquad as $m)
                            @php
                                $mId = (int) $m->id;
                                $mName = $m->player_name ?: $m->user?->name;
                                $isAlreadyOut = in_array($mId, $dismissedMemberIds ?? [], true) || $mId === $wicketDismissedId;
                                $isCurrentlyBatting = $mId === $otherBattingId;
                                $isUnavailable = $isAlreadyOut || $isCurrentlyBatting;
                            @endphp
                            <option value="{{ $m->id }}" @disabled($isUnavailable) class="{{ $isUnavailable ? 'text-slate-400 bg-slate-100' : '' }}">
                                {{ $mName }}{{ $isAlreadyOut ? ' (Out)' : ($isCurrentlyBatting ? ' (Batting)' : '') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showWicketModal', false)" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600">Cancel</button>
                    <button
                        type="button"
                        wire:click="confirmWicket"
                        @if(!$willBeAllOutModal && empty($newBatsmanMemberId)) disabled @endif
                        class="rounded-xl bg-red-600 hover:bg-red-700 px-4 py-2 text-xs font-black text-white disabled:opacity-40 disabled:cursor-not-allowed"
                    >Confirm Wicket</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Extras Modal --}}
    @if ($showExtrasModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4">
            <div class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                <h3 class="text-base font-black text-sky-700 uppercase">{{ $extraModalType }} + Runs</h3>
                <select wire:model="extraModalType" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                    <option value="wide">Wide (WD)</option>
                    <option value="noball">No Ball (NB)</option>
                    <option value="bye">Bye (B)</option>
                    <option value="legbye">Leg Bye (LB)</option>
                </select>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Additional Runs</label>
                    <select wire:model="extraAdditionalRuns" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                        @foreach ([0, 1, 2, 3, 4, 6] as $r)
                            <option value="{{ $r }}">+{{ $r }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showExtrasModal', false)" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600">Cancel</button>
                    <button type="button" wire:click="confirmExtras" class="rounded-xl bg-sky-500 px-4 py-2 text-xs font-black text-slate-950">Confirm</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Next Bowler Modal --}}
    @if ($showBowlerModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4">
            <div class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                <h3 class="text-base font-black text-amber-700">Over Complete — Select Next Bowler</h3>
                <select wire:model="nextBowlerMemberId" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                    <option value="">-- Select Bowler --</option>
                    @foreach ($bowlingSquad as $m)
                        @if ($m->id !== $lastOverBowlerMemberId)
                            <option value="{{ $m->id }}">{{ $m->player_name ?: $m->user?->name }}</option>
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
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                <h3 class="text-base font-black text-slate-900">Post-Match Audited Edit</h3>
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Runs</label>
                        <input type="number" wire:model="editTotalRuns" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Wickets</label>
                        <input type="number" wire:model="editWickets" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Legal Balls</label>
                        <input type="number" wire:model="editLegalBalls" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Audit Note (Required)</label>
                    <input type="text" wire:model="editNote" placeholder="Reason for scorecard correction..." class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showPostEditModal', false)" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600">Cancel</button>
                    <button type="button" wire:click="savePostMatchEdit" class="rounded-xl bg-emerald-500 px-4 py-2 text-xs font-black text-slate-950">Save & Log</button>
                </div>
            </div>
        </div>
    @endif

    {{-- First Declare Toss Blocking Modal (Prevents scoring before toss/start, incl. zombie-live matches) --}}
    @if ($needsSetup && $match->toss_status !== 'completed')
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4">
            <div class="w-full max-w-md rounded-2xl border border-amber-300 bg-white p-5 space-y-4 shadow-2xl">
                <div>
                    <span class="inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-amber-800">Step 1 of 2</span>
                    <h3 class="mt-1.5 text-lg font-black text-slate-900">Declare Toss to Start Match</h3>
                    <p class="mt-1 text-xs text-slate-600">{{ $match->teamA?->name }} vs {{ $match->teamB?->name }} — Toss declare kiye bina scoring start nahi ho sakti.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Toss Winner</label>
                        <select wire:model="tossWinnerTeamId" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-slate-900">
                            <option value="{{ $match->team_a_id }}">{{ $match->teamA?->name }}</option>
                            <option value="{{ $match->team_b_id }}">{{ $match->teamB?->name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Decision</label>
                        <select wire:model="tossDecision" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm text-slate-900">
                            <option value="bat">Bat First</option>
                            <option value="bowl">Bowl First</option>
                        </select>
                    </div>
                </div>

                <button type="button" wire:click="saveToss" wire:loading.attr="disabled"
                        class="w-full cursor-pointer rounded-xl bg-emerald-600 px-4 py-3 text-sm font-black text-white hover:bg-emerald-700 transition">
                    Save Toss &amp; Continue to Start Match
                </button>
            </div>
        </div>
    @endif

    {{-- More Actions Bottom-Sheet --}}
    @if ($showMoreSheet)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/75 p-0 sm:p-4" wire:click.self="$set('showMoreSheet', false)">
            <div class="w-full max-w-md rounded-t-2xl sm:rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900">Match Actions</h3>
                    <button type="button" wire:click="$set('showMoreSheet', false)" class="text-slate-600 hover:text-slate-900 text-sm font-bold">✕</button>
                </div>

                <div class="space-y-2">
                    <button type="button" wire:click="openMatchUpdateModal()" class="w-full text-left px-4 py-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-sm font-bold text-emerald-700 transition">
                        📢 Add Match Update
                        <span class="block text-[11px] font-normal text-slate-600">Rain, light issue, injury, innings break or general info</span>
                    </button>

                    <button type="button" wire:click="$set('showMidOverBowlerModal', true); $set('showMoreSheet', false)" class="w-full text-left px-4 py-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-sm font-bold text-slate-900 transition">
                        🔄 Bowler Change (Mid-Over)
                        <span class="block text-[11px] font-normal text-slate-600">Replace current bowler without losing balls bowled</span>
                    </button>

                    <button type="button" wire:click="setLiveBreakStatus('innings_break')" class="w-full text-left px-4 py-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-sm font-bold text-amber-700 transition">
                        ⏸️ Innings Break
                    </button>

                    <button type="button" wire:click="setLiveBreakStatus('rain_delay')" class="w-full text-left px-4 py-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-sm font-bold text-sky-700 transition">
                        Rain Delay
                    </button>

                    <button type="button" wire:click="openTimingModal('delay')" class="w-full text-left px-4 py-3 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-300 text-sm font-bold text-amber-800 transition">
                        Add Delay Update
                        <span class="block text-[11px] font-normal text-slate-600">Reason, note and next update time for players and fans</span>
                    </button>

                    @if ($match->status === \App\Models\LocalMatch::STATUS_LIVE)
                        <button type="button" wire:click="openTimingModal('interrupt')" class="w-full text-left px-4 py-3 rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-300 text-sm font-bold text-rose-700 transition">
                            Interrupt Play
                            <span class="block text-[11px] font-normal text-slate-600">Pause play for rain, bad light or ground issues</span>
                        </button>
                    @elseif ($match->status === \App\Models\LocalMatch::STATUS_INTERRUPTED)
                        <button type="button" wire:click="resumePlay" class="w-full text-left px-4 py-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-300 text-sm font-bold text-emerald-700 transition">
                            Resume Play
                        </button>
                    @endif

                    <button type="button" wire:click="openTimingModal('overs')" class="w-full text-left px-4 py-3 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-sm font-bold text-slate-800 transition">
                        Reduce Overs
                    </button>

                    <button type="button" wire:click="openTimingModal('target')" class="w-full text-left px-4 py-2.5 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-sm font-bold text-slate-800 transition">
                        Revised Target
                    </button>

                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 space-y-2">
                        <button type="button" wire:click="$toggle('showInjuryOptions')" class="w-full text-left text-sm font-bold text-rose-700 flex items-center justify-between cursor-pointer">
                            <span>Injury Break</span>
                            <span class="text-xs text-slate-500">{{ $showInjuryOptions ? '▲' : '▼' }}</span>
                        </button>
                        @if ($showInjuryOptions)
                            <div class="grid grid-cols-3 gap-2 pt-1">
                                <button type="button" wire:click="setLiveBreakStatus('injury_break', 'Bowler')" class="px-2.5 py-2 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/30 text-xs font-bold text-rose-700">Bowler</button>
                                <button type="button" wire:click="setLiveBreakStatus('injury_break', 'Fielder')" class="px-2.5 py-2 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/30 text-xs font-bold text-rose-700">Fielder</button>
                                <button type="button" wire:click="setLiveBreakStatus('injury_break', 'Batter')" class="px-2.5 py-2 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 border border-rose-500/30 text-xs font-bold text-rose-700">Batter</button>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Match Timing Bottom-Sheet --}}
    @if ($showTimingSheet)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/75 p-0 sm:p-4" wire:click.self="$set('showTimingSheet', false)">
            <div class="w-full max-w-md max-h-[88dvh] overflow-y-auto rounded-t-2xl sm:rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">
                        {{ $timingForm === 'interrupt' ? 'Interrupt Play' : ($timingForm === 'overs' ? 'Reduce Overs' : ($timingForm === 'target' ? 'Revised Target' : 'Add Delay Update')) }}
                    </h3>
                    <button type="button" wire:click="$set('showTimingSheet', false)" class="text-slate-600 text-sm font-bold">Close</button>
                </div>
                @if ($timingError)
                    <div class="rounded-lg border border-rose-300 bg-rose-50 px-3 py-2 text-sm text-rose-800">{{ $timingError }}</div>
                @endif

                @if ($timingForm === 'delay' || $timingForm === 'interrupt')
                    <form wire:submit.prevent="{{ $timingForm === 'interrupt' ? 'interruptPlay' : 'saveTimingDelayUpdate' }}" class="space-y-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Reason</label>
                            <select wire:model="timingReason" class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900">
                                <option value="rain">Rain</option>
                                <option value="wet_outfield">Wet outfield</option>
                                <option value="team_late">Team late</option>
                                <option value="ground_issue">Ground issue</option>
                                <option value="light_issue">Bad light</option>
                                <option value="scorer_late">Scorer late</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Note</label>
                            <textarea wire:model="timingNote" rows="2" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900" placeholder="Short update"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Next update expected at (optional)</label>
                            <input type="datetime-local" wire:model="timingExpectedUpdate" class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900">
                        </div>
                        <button type="submit" wire:loading.attr="disabled" class="w-full min-h-[48px] rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-bold disabled:opacity-60">
                            {{ $timingForm === 'interrupt' ? 'Interrupt Play' : 'Save Delay Update' }}
                        </button>
                    </form>
                @elseif ($timingForm === 'overs')
                    <form wire:submit.prevent="saveReducedOvers" class="space-y-3">
                        <input type="number" min="1" step="1" wire:model="timingNewOvers" required placeholder="New overs" class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900">
                        <input type="text" wire:model="timingNote" placeholder="Reason (optional)" class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900">
                        <button type="submit" wire:loading.attr="disabled" class="w-full min-h-[48px] rounded-xl bg-slate-900 text-white text-sm font-bold disabled:opacity-60">Save Reduced Overs</button>
                    </form>
                @elseif ($timingForm === 'target')
                    <form wire:submit.prevent="saveRevisedTarget" class="space-y-3">
                        <input type="number" min="1" wire:model="timingTargetRuns" required placeholder="Target runs" class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900">
                        <input type="text" wire:model="timingTargetReason" required placeholder="Reason (required)" class="w-full min-h-[44px] rounded-xl border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900">
                        <button type="submit" wire:loading.attr="disabled" class="w-full min-h-[48px] rounded-xl bg-slate-900 text-white text-sm font-bold disabled:opacity-60">Save Revised Target</button>
                    </form>
                @endif
            </div>
        </div>
    @endif

    {{-- Mid-Over Bowler Change Modal --}}
    @if ($showMidOverBowlerModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4">
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                <h3 class="text-base font-black text-emerald-700">Mid-Over Bowler Replacement</h3>
                <p class="text-xs text-slate-600">Select a replacement bowler from the fielding XI to finish this over.</p>
                <select wire:model="midOverBowlerMemberId" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                    <option value="">-- Select Replacement Bowler --</option>
                    @foreach ($bowlingSquad as $m)
                        @if ((int) $m->id !== (int) $lastOverBowlerMemberId && (int) $m->id !== (int) $bowlerMemberId)
                            <option value="{{ $m->id }}">{{ $m->player_name ?: $m->user?->name }}</option>
                        @endif
                    @endforeach
                </select>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showMidOverBowlerModal', false)" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600">Cancel</button>
                    <button type="button" wire:click="changeMidOverBowler" class="rounded-xl bg-emerald-500 px-4 py-2 text-xs font-black text-slate-950">Confirm Bowler</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Ball Note Bottom Sheet --}}
    @if ($showBallNoteModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/75 p-0 sm:p-4" wire:click.self="$set('showBallNoteModal', false)">
            <div class="w-full max-w-md max-h-[85dvh] overflow-y-auto rounded-t-2xl sm:rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900">{{ $noteHasExisting ? 'Edit Ball Note' : 'Add Ball Note' }}</h3>
                    <button type="button" wire:click="$set('showBallNoteModal', false)" class="text-slate-600 hover:text-slate-900 text-sm font-bold">✕</button>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                    {{ $noteBallSummary }}
                </div>

                @if (! empty($noteQuickChips))
                    <div class="space-y-1.5">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600">Quick Chips</div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($noteQuickChips as $chip)
                                <button type="button"
                                        wire:click="selectNoteChip(@js($chip))"
                                        class="cursor-pointer rounded-full border border-slate-300 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:border-amber-400/60 hover:text-amber-700 transition">
                                    {{ $chip }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div x-data="{ len: {{ mb_strlen($noteText) }} }" x-init="$watch('$wire.noteText', v => len = (v || '').length)">
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-xs font-bold text-slate-600">Optional Note</label>
                        <span class="text-[11px] font-mono" :class="len > 120 ? 'text-rose-700' : 'text-slate-600'"><span x-text="len"></span>/120</span>
                    </div>
                    <textarea wire:model="noteText"
                              maxlength="120"
                              rows="2"
                              @input="len = $event.target.value.length"
                              placeholder="e.g. Long on par misfield, dusra run aaram se mil gaya"
                              class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 focus:border-amber-400 focus:outline-none"></textarea>
                    @error('noteText')
                        <p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between gap-2 pt-1">
                    <div>
                        @if ($noteHasExisting)
                            <button type="button" wire:click="deleteBallNote" wire:loading.attr="disabled"
                                    class="cursor-pointer rounded-xl border border-rose-300 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100">
                                Delete Note
                            </button>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="$set('showBallNoteModal', false)" class="cursor-pointer rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600">Cancel</button>
                        <button type="button" wire:click="saveBallNote" wire:loading.attr="disabled" class="cursor-pointer rounded-xl bg-emerald-500 px-4 py-2 text-xs font-black text-slate-950 hover:bg-emerald-400">Save note</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Match Update Bottom Sheet --}}
    @if ($showMatchUpdateModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/75 p-0 sm:p-4" wire:click.self="$set('showMatchUpdateModal', false)">
            <div class="w-full max-w-md max-h-[85dvh] overflow-y-auto rounded-t-2xl sm:rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-black text-slate-900">{{ $editingMatchUpdateId ? 'Edit Match Update' : 'Add Match Update' }}</h3>
                    <button type="button" wire:click="$set('showMatchUpdateModal', false)" class="text-slate-600 hover:text-slate-900 text-sm font-bold">✕</button>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Update Type</label>
                    <select wire:model="matchUpdateType" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                        @foreach (config('local_cricket.match_update_types', []) as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                    @error('matchUpdateType')
                        <p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div x-data="{ len: {{ mb_strlen($matchUpdateMessage) }} }" x-init="$watch('$wire.matchUpdateMessage', v => len = (v || '').length)">
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-xs font-bold text-slate-600">Optional Message</label>
                        <span class="text-[11px] font-mono" :class="len > 160 ? 'text-rose-700' : 'text-slate-600'"><span x-text="len"></span>/160</span>
                    </div>
                    <textarea wire:model="matchUpdateMessage"
                              maxlength="160"
                              rows="2"
                              @input="len = $event.target.value.length"
                              placeholder="Optional short update for viewers..."
                              class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900 focus:border-amber-400 focus:outline-none"></textarea>
                    @error('matchUpdateMessage')
                        <p class="mt-1 text-xs font-semibold text-rose-700">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" wire:click="$set('showMatchUpdateModal', false)" class="cursor-pointer rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600">Cancel</button>
                    <button type="button" wire:click="saveMatchUpdate" wire:loading.attr="disabled" class="cursor-pointer rounded-xl bg-emerald-500 px-4 py-2 text-xs font-black text-slate-950 hover:bg-emerald-400">Save Update</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Undo Confirmation Modal --}}
    @if ($showUndoModal && $undoPreview)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4">
            <div class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                <h3 class="text-base font-black text-amber-700">Confirm Undo Last Ball</h3>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-1 text-xs">
                    <div class="flex justify-between text-slate-600">
                        <span>Over {{ $undoPreview['over_display'] }}</span>
                        <span class="font-bold text-slate-900">{{ $undoPreview['runs_text'] }}</span>
                    </div>
                    <div class="text-slate-600">{{ str_replace(' (Unverified)', '', $undoPreview['bowler']) }} to {{ str_replace(' (Unverified)', '', $undoPreview['striker']) }}</div>
                    @if (! empty($undoPreview['commentary']))
                        <p class="text-slate-600 italic">{{ str_replace(' (Unverified)', '', $undoPreview['commentary']) }}</p>
                    @endif
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" wire:click="$set('showUndoModal', false)" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600">Cancel</button>
                    <button type="button" wire:click="confirmUndoLastBall" class="rounded-xl bg-amber-500 px-4 py-2 text-xs font-black text-slate-950">Confirm Undo</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Broadcast Overlay Trigger Button --}}
    <div class="mt-4 flex justify-end px-4 pb-4">
        <button type="button"
                wire:click="openStreamModal"
                class="cursor-pointer inline-flex items-center gap-2 rounded-xl border border-rose-500/40 bg-rose-500/15 px-3.5 py-2 text-xs font-bold text-rose-700 hover:bg-rose-500/25">
            <span>📺</span>
            <span>Stream on YouTube (PRISM Live)</span>
        </button>
    </div>

    {{-- Stream on YouTube (PRISM Live) Modal --}}
    @if ($showStreamModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" x-data="{ copied: false }">
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Stream on YouTube (PRISM Live)</h3>
                        <p class="text-xs text-slate-600">Transparent 1920x1080 broadcast ticker for PRISM Live Studio &amp; OBS.</p>
                    </div>
                    <button type="button" wire:click="$set('showStreamModal', false)" class="text-slate-600 hover:text-slate-900 text-sm font-bold">✕</button>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600">Select Ticker Theme</label>
                        <a href="{{ route('overlay.preview', ['theme' => $overlayTheme]) }}" target="_blank" class="text-[11px] font-bold text-emerald-700 hover:underline">Preview Theme ↗</a>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        @foreach (\App\Http\Controllers\LocalMatchOverlayController::THEMES as $themeKey => $themeLabel)
                            <button type="button"
                                    wire:click="$set('overlayTheme', '{{ $themeKey }}')"
                                    class="cursor-pointer rounded-lg border px-2.5 py-2 text-xs font-bold transition {{ $overlayTheme === $themeKey ? 'border-emerald-600 bg-emerald-50 text-emerald-800' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                                {{ $themeLabel }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-2">
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600">Tokenized Overlay URL</label>
                    <div class="flex gap-2">
                        <input type="text"
                               readonly
                               value="{{ $overlayUrl }}"
                               class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-emerald-700 font-mono">
                        <button type="button"
                                @click="navigator.clipboard.writeText(@js($overlayUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                                class="shrink-0 cursor-pointer rounded-xl bg-emerald-500 px-3 py-2 text-xs font-black text-slate-950 hover:bg-emerald-400">
                            <span x-text="copied ? 'Copied!' : 'Copy URL'">Copy URL</span>
                        </button>
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-1.5 text-xs text-slate-600">
                    <div class="font-bold text-amber-700">3-Step PRISM Live Studio Setup</div>
                    <ol class="list-decimal list-inside space-y-1 text-slate-600">
                        <li>Open PRISM Live Studio and tap <strong>Sources &rarr; Web Widget</strong>.</li>
                        <li>Paste the Overlay URL above and set size to <strong>1920 &times; 1080</strong>.</li>
                        <li>Align over your camera feed &mdash; the canvas is already transparent and auto-updates every 2s.</li>
                    </ol>
                </div>

                <div class="flex items-center justify-between gap-2 pt-1">
                    @if ($canRotateOverlayToken)
                        <button type="button"
                                wire:click="regenerateOverlayToken"
                                class="cursor-pointer rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-800 hover:bg-amber-100">
                            Regenerate Token
                        </button>
                    @else
                        <span class="text-[11px] text-slate-500">Only the organiser can rotate the token.</span>
                    @endif
                    <button type="button" wire:click="$set('showStreamModal', false)" class="cursor-pointer rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600">Close</button>
                </div>
            </div>
        </div>
    @endif

    {{-- End Match Modal (Finished / Tied / Draw / Cancelled) --}}
    @if ($showEndMatchModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs p-0 sm:p-4" wire:click.self="$set('showEndMatchModal', false)">
            <div class="w-full max-w-md rounded-t-2xl sm:rounded-2xl bg-white border border-slate-200 p-5 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <h3 class="text-base font-black text-slate-900">End Match Status</h3>
                    <button type="button" wire:click="$set('showEndMatchModal', false)" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold cursor-pointer">×</button>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    @foreach (['finished' => 'Finished', 'tied' => 'Tied', 'draw' => 'Draw', 'cancelled' => 'Cancelled'] as $stKey => $stLabel)
                        <button type="button"
                                wire:click="$set('endMatchStatus', '{{ $stKey }}')"
                                class="min-h-[44px] rounded-xl border px-3 py-2 text-xs font-bold transition cursor-pointer {{ $endMatchStatus === $stKey ? 'bg-slate-900 border-slate-900 text-white' : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-slate-100' }}">
                            {{ $stLabel }}
                        </button>
                    @endforeach
                </div>

                @if ($endMatchStatus === 'cancelled')
                    <div class="space-y-1">
                        <label class="block text-xs font-semibold text-slate-700">Cancellation Reason</label>
                        <input type="text" wire:model="endMatchReason" placeholder="e.g. Rain, bad light, players unavailable..."
                               class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-rose-500 focus:outline-none">
                    </div>
                @endif

                <div class="flex justify-end gap-2 pt-2 border-t border-slate-200">
                    <button type="button" wire:click="$set('showEndMatchModal', false)" class="px-4 py-2 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 cursor-pointer">Cancel</button>
                    <button type="button" wire:click="confirmEndMatch" wire:loading.attr="disabled"
                            class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">
                        Confirm &amp; End Match
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Declare Man of the Match Modal --}}
    @if ($showMomModal)
        @php
            $momCandidates = \App\Models\LocalTeamMember::whereIn('local_team_id', [$match->team_a_id, $match->team_b_id])
                ->orderBy('local_team_id')
                ->orderBy('player_name')
                ->get();
        @endphp
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs p-0 sm:p-4" wire:click.self="$set('showMomModal', false)">
            <div class="w-full max-w-md max-h-[85dvh] flex flex-col rounded-t-2xl sm:rounded-2xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
                <div class="shrink-0 flex items-center justify-between px-5 py-3.5 border-b border-slate-200">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Declare Man of the Match</h3>
                        <p class="text-[11px] text-slate-500">Select the top performer from either team.</p>
                    </div>
                    <button type="button" wire:click="$set('showMomModal', false)" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold cursor-pointer">×</button>
                </div>

                <div class="flex-1 min-h-0 overflow-y-auto p-5 space-y-3">
                    <select wire:model="selectedMomMemberId" class="w-full min-h-[44px] rounded-xl bg-slate-50 border border-slate-300 px-3 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none">
                        <option value="">-- Select Player --</option>
                        @foreach ($momCandidates as $cand)
                            <option value="{{ $cand->id }}">
                                {{ $cand->player_name }} ({{ (int) $cand->local_team_id === (int) $match->team_a_id ? ($match->teamA?->name ?? 'Team A') : ($match->teamB?->name ?? 'Team B') }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="shrink-0 flex justify-end gap-2 px-5 py-3 border-t border-slate-200 bg-slate-50">
                    <button type="button" wire:click="$set('showMomModal', false)" class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-700 cursor-pointer">Skip</button>
                    <button type="button" wire:click="saveManOfTheMatch" wire:loading.attr="disabled"
                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                        Save MoM
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
