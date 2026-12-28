<div class="min-h-screen bg-slate-50 text-slate-900 pb-24 md:pb-8 flex flex-col justify-between">
    <div>
        <x-header />

        <main class="max-w-4xl mx-auto w-full px-3 sm:px-6 lg:px-8 py-5 sm:py-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <a
                    href="{{ route('games.index') }}"
                    wire:navigate
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-xs font-medium text-slate-700 transition"
                >
                    <x-cw-icon name="chevron-left" class="w-3.5 h-3.5" />
                    <span>Back to Games</span>
                </a>

                @if($user)
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-mono font-semibold {{ (int) $user->cric_gems >= 100 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                        <x-cw-icon name="star" class="w-3.5 h-3.5" />
                        <span>{{ number_format((int) ($user->cric_gems ?? 0)) }} CricGems</span>
                    </span>
                @else
                    <a
                        href="{{ route('google.redirect', ['intended' => '/games/toss-prediction']) }}"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-medium shadow-sm transition"
                    >
                        <span>Sign in &amp; get +500 CricGems</span>
                        <x-cw-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </a>
                @endif
            </div>

            <section class="rounded-2xl bg-white border border-slate-200 p-4 sm:p-6 shadow-sm space-y-6">
                <div class="space-y-1">
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-semibold uppercase tracking-wider">
                        <x-cw-icon name="bolt" class="w-3 h-3" />
                        <span>Solo &bull; 2x Virtual CricGems</span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                        Toss Prediction
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-600">
                        Pick an upcoming match, predict the toss winner before the 5-minute pre-match lock, and win 2x CricGems.
                    </p>
                </div>

                @if($tossError)
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-800 font-medium">
                        {{ $tossError }}
                    </div>
                @endif
                @if($tossSuccess)
                    <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 font-medium">
                        {{ $tossSuccess }}
                    </div>
                @endif

                <div class="space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <label for="toss-match-select" class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            Step 1 &mdash; Select Match
                        </label>
                        <div class="inline-flex items-center gap-1.5 bg-slate-50 border border-slate-200 rounded-xl p-1 self-start">
                            <button
                                type="button"
                                wire:click="setTossMatchFilter('today')"
                                class="px-3 py-1 rounded-lg text-[11px] font-medium transition {{ $tossMatchFilter === 'today' ? 'bg-amber-500 text-slate-950' : 'text-slate-600 hover:bg-white hover:text-slate-900' }}"
                            >
                                Today's Matches
                            </button>
                            <button
                                type="button"
                                wire:click="setTossMatchFilter('top10')"
                                class="px-3 py-1 rounded-lg text-[11px] font-medium transition {{ $tossMatchFilter === 'top10' ? 'bg-amber-500 text-slate-950' : 'text-slate-600 hover:bg-white hover:text-slate-900' }}"
                            >
                                Top 10 Upcoming
                            </button>
                        </div>
                    </div>

                    @if(empty($tossMatches))
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-600 text-center">
                            No open upcoming matches found for this filter. Try switching to <strong class="text-amber-700">Top 10 Upcoming</strong>.
                        </div>
                    @else
                        <select
                            id="toss-match-select"
                            wire:model.live="selectedMatchId"
                            class="w-full bg-slate-50 border border-slate-300 focus:border-amber-400 focus:ring-1 focus:ring-amber-400 rounded-xl px-3.5 py-3 text-xs sm:text-sm text-slate-900 font-medium focus:outline-none"
                        >
                            @foreach($tossMatches as $m)
                                @php
                                    $startFormatted = !empty($m['start_time_ist'])
                                        ? \Carbon\Carbon::parse($m['start_time_ist'], 'Asia/Kolkata')->format('M d, h:i A')
                                        : '';
                                @endphp
                                <option value="{{ $m['match_id'] }}">
                                    {{ $m['team_a'] }} vs {{ $m['team_b'] }} • {{ $m['format'] ?? 'Match' }} • {{ $startFormatted }} IST @if(!empty($m['user_prediction'])) (predicted)@endif
                                </option>
                            @endforeach
                        </select>

                        @if($selectedMatch)
                            <div
                                x-data="{
                                    locksAt: {{ (int) ($selectedMatch['locks_at_timestamp'] ?? 0) }},
                                    remaining: '',
                                    tick() {
                                        const diff = this.locksAt - Math.floor(Date.now() / 1000);
                                        if (diff <= 0) {
                                            this.remaining = 'Closed';
                                            return;
                                        }
                                        const h = Math.floor(diff / 3600);
                                        const m = Math.floor((diff % 3600) / 60);
                                        const s = diff % 60;
                                        this.remaining = (h > 0 ? h + 'h ' : '') + m + 'm ' + s + 's';
                                    }
                                }"
                                x-init="tick(); setInterval(() => tick(), 1000)"
                                class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs"
                            >
                                <span class="text-slate-600">
                                    Closes at <strong class="text-amber-700">{{ $selectedMatch['locks_at_label'] ?? '' }}</strong>
                                </span>
                                <span class="font-mono font-semibold text-emerald-700">
                                    &bull; in <span x-text="remaining"></span>
                                </span>
                            </div>

                            @if(!empty($selectedMatch['user_prediction']))
                                <div class="flex items-start gap-2 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800">
                                    <x-cw-icon name="check" class="w-3.5 h-3.5 mt-0.5 text-emerald-700" />
                                    <span>You already predicted <strong>{{ $selectedMatch['user_prediction']['predicted_team'] ?? '' }}</strong> for {{ $selectedMatch['user_prediction']['entry_gems'] ?? 0 }} CricGems on this match.</span>
                                </div>
                            @endif
                        @endif
                    @endif
                </div>

                @if($selectedMatch && empty($selectedMatch['user_prediction']))
                    <div class="space-y-3">
                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            Step 2 &mdash; Pick Toss Winner
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button
                                type="button"
                                wire:click="selectTossTeam('{{ addslashes($selectedMatch['team_a']) }}')"
                                class="p-4 rounded-xl border text-left transition flex items-center justify-between gap-3 {{ $tossPredictedTeam === $selectedMatch['team_a'] ? 'bg-amber-50 border-amber-400 text-slate-900 ring-1 ring-amber-300' : 'bg-white border-slate-200 hover:border-amber-300 text-slate-900' }}"
                            >
                                <span class="text-sm sm:text-base font-semibold">{{ $selectedMatch['team_a'] }}</span>
                                @if($tossPredictedTeam === $selectedMatch['team_a'])
                                    <span class="px-2 py-0.5 rounded-full bg-amber-500 text-slate-950 text-[10px] font-semibold uppercase">Selected</span>
                                @endif
                            </button>

                            <button
                                type="button"
                                wire:click="selectTossTeam('{{ addslashes($selectedMatch['team_b']) }}')"
                                class="p-4 rounded-xl border text-left transition flex items-center justify-between gap-3 {{ $tossPredictedTeam === $selectedMatch['team_b'] ? 'bg-amber-50 border-amber-400 text-slate-900 ring-1 ring-amber-300' : 'bg-white border-slate-200 hover:border-amber-300 text-slate-900' }}"
                            >
                                <span class="text-sm sm:text-base font-semibold">{{ $selectedMatch['team_b'] }}</span>
                                @if($tossPredictedTeam === $selectedMatch['team_b'])
                                    <span class="px-2 py-0.5 rounded-full bg-amber-500 text-slate-950 text-[10px] font-semibold uppercase">Selected</span>
                                @endif
                            </button>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                                Step 3 &mdash; Entry CricGems
                            </span>
                            <span class="text-xs font-semibold text-emerald-700">
                                Win 2x ({{ number_format((int) $selectedGems * 2) }} CricGems)
                            </span>
                        </div>
                        <div class="grid grid-cols-5 gap-2">
                            @foreach($tossEntryTiers as $tier)
                                <button
                                    type="button"
                                    wire:click="$set('selectedGems', {{ $tier }})"
                                    class="py-2.5 px-2 rounded-xl border text-xs font-mono font-semibold transition text-center {{ (int) $selectedGems === (int) $tier ? 'bg-amber-500 text-slate-950 border-amber-500 shadow-sm' : 'bg-white border-slate-200 text-slate-700 hover:border-amber-300' }}"
                                >
                                    {{ $tier }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="pt-2">
                        <button
                            type="button"
                            wire:click="lockTossPrediction"
                            wire:loading.attr="disabled"
                            class="w-full py-3 px-5 rounded-xl bg-amber-500 hover:bg-amber-400 disabled:opacity-60 text-slate-950 text-sm font-semibold shadow-sm transition"
                        >
                            <span wire:loading.remove wire:target="lockTossPrediction">Lock Toss Prediction</span>
                            <span wire:loading wire:target="lockTossPrediction">Locking Prediction...</span>
                        </button>
                    </div>
                @endif
            </section>

            @if($user)
                <section class="rounded-2xl bg-white border border-slate-200 p-4 sm:p-6 shadow-sm space-y-4">
                    <h2 class="text-base sm:text-lg font-semibold text-slate-900">
                        My Toss Predictions
                    </h2>

                    @if($myTossPredictions->isEmpty())
                        <p class="text-xs text-slate-600">
                            You haven't made any toss predictions yet. Pick a match above to get started.
                        </p>
                    @else
                        <div class="space-y-2.5">
                            @foreach($myTossPredictions as $pred)
                                @php
                                    $statusBadge = match($pred->status) {
                                        'won' => ['label' => 'Won +2x', 'class' => 'bg-emerald-50 text-emerald-700 border-emerald-200'],
                                        'lost' => ['label' => 'Lost', 'class' => 'bg-rose-50 text-rose-700 border-rose-200'],
                                        'refunded' => ['label' => 'Refunded', 'class' => 'bg-slate-100 text-slate-700 border-slate-200'],
                                        default => ['label' => 'Pending Toss', 'class' => 'bg-amber-50 text-amber-800 border-amber-200'],
                                    };
                                @endphp
                                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                    <div class="space-y-0.5">
                                        <div class="text-xs sm:text-sm font-semibold text-slate-900">
                                            {{ $pred->team_a }} vs {{ $pred->team_b }}
                                        </div>
                                        <div class="text-[11px] text-slate-600">
                                            Picked <strong class="text-amber-700">{{ $pred->predicted_team }}</strong> &bull; Entry: {{ number_format((int) $pred->entry_gems) }} CricGems &bull; {{ $pred->status === 'won' ? 'Won' : 'Potential' }}: {{ number_format($pred->status === 'won' ? (int) $pred->payout_gems : ((int) $pred->entry_gems * 2)) }} CricGems
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-1 rounded-full border text-[11px] font-semibold self-start sm:self-center {{ $statusBadge['class'] }}">
                                        {{ $statusBadge['label'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            @endif
        </main>
    </div>

    <x-footer />
    <x-bottom-nav />
</div>
