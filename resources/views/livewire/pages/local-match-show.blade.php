@push('meta')
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta name="description" content="{{ $metaDescription }}">
@endpush

<div class="min-h-screen bg-slate-50 text-slate-900 pb-24"
     x-data="{
         matchId: {{ (int) $match->id }},
         snapshotUrl: '{{ route('local-cricket.matches.live-snapshot', ['match' => $match->id]) }}',
         isLiveStatus: {{ in_array($match->status, [\App\Models\LocalMatch::STATUS_LIVE, \App\Models\LocalMatch::STATUS_INNINGS_BREAK, \App\Models\LocalMatch::STATUS_PENDING_CONFIRMATION], true) ? 'true' : 'false' }},
         snap: @js($liveSnapshot ?? []),
         wsConnected: false,
         fallbackTimer: null,
         applySnapshot(next) {
             if (!next || typeof next.version === 'undefined') return;
             const curVer = Number(this.snap?.version || 0);
             const newVer = Number(next.version || 0);
             if (newVer <= curVer) return;
             if (curVer > 0 && newVer > curVer + 1) {
                 this.fetchSnapshot();
                 return;
             }
             this.snap = next;
             if (next.status && !['live', 'innings_break', 'pending_confirmation'].includes(next.status)) {
                 this.isLiveStatus = false;
                 this.stopFallback();
             }
         },
         async fetchSnapshot() {
             try {
                 const res = await fetch(this.snapshotUrl, { headers: { 'Accept': 'application/json' } });
                 if (!res.ok) return;
                 const data = await res.json();
                 if (data && Number(data.version || 0) > Number(this.snap?.version || 0)) {
                     this.snap = data;
                 }
             } catch (e) {}
         },
         startFallback() {
             if (this.fallbackTimer || !this.isLiveStatus) return;
             this.fallbackTimer = setInterval(() => {
                 if (!this.wsConnected && this.isLiveStatus) this.fetchSnapshot();
             }, 30000);
         },
         stopFallback() {
             if (this.fallbackTimer) {
                 clearInterval(this.fallbackTimer);
                 this.fallbackTimer = null;
             }
         },
         init() {
             if (!this.isLiveStatus) return;
             if (window.Echo && typeof window.Echo.channel === 'function') {
                 try {
                     window.Echo.channel('local-match.' + this.matchId)
                         .listen('.local-match.updated', (payload) => this.applySnapshot(payload));
                     const conn = window.Echo.connector?.pusher?.connection;
                     if (conn) {
                         conn.bind('connected', () => {
                             this.wsConnected = true;
                             this.stopFallback();
                             this.fetchSnapshot();
                         });
                         conn.bind('disconnected', () => {
                             this.wsConnected = false;
                             this.startFallback();
                         });
                         conn.bind('unavailable', () => {
                             this.wsConnected = false;
                             this.startFallback();
                         });
                         this.wsConnected = conn.state === 'connected';
                     }
                 } catch (e) {
                     this.wsConnected = false;
                 }
             }
             if (!this.wsConnected) this.startFallback();
         }
     }">
    <x-header />

    <main class="max-w-4xl mx-auto px-4 py-6 space-y-5">
        <div class="flex items-center justify-between">
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-amber-700 transition">
                &larr; Back to Local Cricket
            </a>
        </div>
        @if(session('match_success'))
            <div class="rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 font-medium">
                {{ session('match_success') }}
            </div>
        @endif
        @if(session('match_error'))
            <div class="rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-sm text-rose-700 font-medium">
                {{ session('match_error') }}
            </div>
        @endif

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-amber-700">
                    @if($match->isTournament())
                        {{ $match->tournament?->name ?? 'Tournament Match' }}
                    @else
                        Challenge Match
                    @endif
                    &middot; #{{ $match->public_id ?? $match->id }}
                </div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mt-0.5">
                    {{ $match->teamA?->name ?? 'Team A' }} vs {{ $match->teamB?->name ?? 'Team B' }}
                </h1>
                <p class="text-xs text-slate-600 mt-1">
                    {{ $match->overs ?? '-' }} Overs &middot; {{ $match->players_per_side ?? 11 }} Players Per Side
                </p>
            </div>

            <div x-data="{ copied: false }" class="flex items-center gap-2">
                <button
                    type="button"
                    @click="navigator.clipboard.writeText('{{ $canonicalUrl }}'); copied = true; setTimeout(() => copied = false, 2000)"
                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-100 border border-slate-300 text-xs font-semibold text-slate-700 transition"
                >
                    <span x-show="!copied">Copy Link</span>
                    <span x-show="copied" class="text-emerald-700">Copied!</span>
                </button>
                <a
                    href="https://wa.me/?text={{ urlencode($shareText . ' ' . $canonicalUrl) }}"
                    target="_blank"
                    rel="noopener"
                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-xs font-semibold text-white transition"
                >
                    WhatsApp
                </a>
            </div>
        </div>

        {{-- Single status label + delay line --}}
        @php
            $delayLine = $match->delayPublicLine();
        @endphp
        <div class="space-y-1.5">
            <span class="{{ $match->displayStatusBadgeClasses() }}">{{ $match->displayStatusLabel() }}</span>
            @if($delayLine)
                <p class="text-xs sm:text-sm text-slate-700 break-words">{{ $delayLine }}</p>
            @endif
        </div>

        @if($this->showUrgentStartBanner)
            <div class="rounded-xl border border-amber-400 bg-amber-50 p-3 flex flex-col sm:flex-row sm:items-center gap-3">
                <p class="text-sm text-amber-900 flex-1">This match has not started and there is no recent update. Please post a delay update or start the match.</p>
                <div class="flex flex-wrap gap-2">
                    @if($this->timingPermissions['delay_update'] ?? false)
                        <button type="button" wire:click="toggleActionForm('delay')" class="min-h-[44px] px-4 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-semibold">Add Delay Update</button>
                    @endif
                    @if($this->timingPermissions['start_late'] ?? false)
                        <button type="button" wire:click="startMatch" wire:loading.attr="disabled" class="min-h-[44px] px-4 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold disabled:opacity-60">Start Match</button>
                    @endif
                </div>
            </div>
        @endif

        {{-- Primary Score & Setup Card (Clean Signal Light / Navy Accent) --}}
        <section class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-sm">
            <div class="p-5 space-y-3" style="background: linear-gradient(125deg, #0B1F4A 0%, #132F6E 60%, #0F2A61 100%);">
            @if($match->status === \App\Models\LocalMatch::STATUS_CANCELLED)
                <div class="rounded-xl bg-rose-500/20 border border-rose-400/50 p-4">
                    <p class="text-sm font-medium text-white">{{ $match->cancellation_reason ?: 'This match has been cancelled.' }}</p>
                </div>
            @elseif($match->status === \App\Models\LocalMatch::STATUS_VENUE_PENDING)
                <div class="text-center py-3 space-y-1">
                    <p class="text-base font-bold text-white">Match accepted. Venue and time to be announced.</p>
                    @if($match->city || $match->state)
                        <p class="text-xs font-medium text-slate-200">{{ collect([$match->city, $match->state])->filter()->implode(', ') }}</p>
                    @endif
                </div>
            @elseif($match->status === \App\Models\LocalMatch::STATUS_SCHEDULED)
                @php
                    $istTime = $match->starts_at?->copy()->timezone('Asia/Kolkata');
                @endphp
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="text-base font-bold text-white mt-0.5">
                            {{ $istTime ? $istTime->format('D, d M Y · h:i A') . ' IST' : 'Time TBA' }}
                        </div>
                        <div class="text-xs text-slate-200 mt-0.5">
                            {{ collect([$match->ground_name, $match->city, $match->state])->filter()->implode(', ') }}
                        </div>
                        @if($match->toss_status === \App\Models\LocalMatch::TOSS_COMPLETED && $match->tossWinner)
                            <p class="text-sm text-emerald-200 font-medium mt-1">
                                {{ $match->tossWinner->name }} won the toss and decided to {{ $match->toss_decision }} first.
                            </p>
                        @endif
                    </div>
                    @if($match->starts_at)
                        <div
                            x-data="{
                                target: {{ $match->starts_at->timestamp * 1000 }},
                                label: '',
                                tick() {
                                    const diff = this.target - Date.now();
                                    if (diff <= 0) { this.label = 'Starting soon'; return; }
                                    const d = Math.floor(diff / 86400000);
                                    const h = Math.floor((diff % 86400000) / 3600000);
                                    const m = Math.floor((diff % 3600000) / 60000);
                                    this.label = (d > 0 ? d + 'd ' : '') + h + 'h ' + m + 'm';
                                }
                            }"
                            x-init="tick(); setInterval(() => tick(), 30000)"
                            class="px-3 py-2 rounded-xl bg-white border border-slate-200 text-center"
                        >
                            <div class="text-[10px] uppercase tracking-wider text-slate-600">Starts In</div>
                            <div class="text-sm font-bold text-amber-700" x-text="label"></div>
                        </div>
                    @endif
                </div>
            @else
                <div class="space-y-2">
                    @if(in_array($match->status, [\App\Models\LocalMatch::STATUS_ABANDONED, \App\Models\LocalMatch::STATUS_NO_RESULT, \App\Models\LocalMatch::STATUS_WALKOVER, \App\Models\LocalMatch::STATUS_EXPIRED], true))
                        <p class="text-sm text-amber-100">
                            {{ $match->status === \App\Models\LocalMatch::STATUS_ABANDONED
                                ? ($match->abandon_reason ?: 'This match was abandoned.')
                                : ($match->status === \App\Models\LocalMatch::STATUS_NO_RESULT
                                    ? ($match->no_result_reason ?: 'This match ended with no result.')
                                    : ($match->status === \App\Models\LocalMatch::STATUS_WALKOVER
                                        ? ($match->result_text ?: ($match->walkover_reason ?: 'This match was decided by walkover.'))
                                        : 'This match has expired.')) }}
                        </p>
                    @endif

                    @if(!empty($scorecardInnings))
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                            @foreach($scorecardInnings as $inn)
                                <div class="flex items-baseline justify-between rounded-xl bg-white/90 border border-slate-200 px-3 py-2">
                                    <span class="text-xs sm:text-sm font-normal text-slate-700">{{ $inn['batting_team_name'] }}</span>
                                    <span class="text-xs sm:text-sm font-medium text-slate-900 tabular-nums">
                                        {{ $inn['total_runs'] }}/{{ $inn['wickets'] }}
                                        <span class="text-[11px] font-light text-slate-600">({{ $inn['overs_display'] }} ov)</span>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @php
                        $computedResult = $match->displayResultText();
                        $momScoreBox = $match->status === \App\Models\LocalMatch::STATUS_COMPLETED ? $match->resolveManOfTheMatch() : null;
                    @endphp
                    @if(in_array($match->status, [\App\Models\LocalMatch::STATUS_COMPLETED, \App\Models\LocalMatch::STATUS_PENDING_CONFIRMATION, \App\Models\LocalMatch::STATUS_DISPUTED], true) && $computedResult)
                        <p class="text-sm sm:text-base font-bold {{ $match->status === \App\Models\LocalMatch::STATUS_DISPUTED ? 'text-rose-300' : 'text-emerald-300' }} pt-1">{{ $computedResult }}</p>
                        @if($momScoreBox)
                            <p class="text-xs sm:text-sm font-semibold text-amber-300">
                                Man of the Match: {{ $momScoreBox['name'] }}
                            </p>
                        @endif
                        @if($match->status === \App\Models\LocalMatch::STATUS_PENDING_CONFIRMATION)
                            <p class="text-xs font-semibold text-amber-700">Result Pending Confirmation</p>
                            <div class="text-xs text-slate-600">
                                Captain A: {{ $match->captain_a_confirmed_at ? 'Confirmed' : 'Pending' }} &middot;
                                Captain B: {{ $match->captain_b_confirmed_at ? 'Confirmed' : 'Pending' }}
                            </div>
                        @elseif($match->status === \App\Models\LocalMatch::STATUS_DISPUTED)
                            <p class="text-xs font-semibold text-rose-700">Result Disputed</p>
                            @if($match->dispute_reason)
                                <p class="text-xs text-rose-700">Dispute reason: {{ $match->dispute_reason }}</p>
                            @endif
                        @endif
                    @elseif($match->toss_status === \App\Models\LocalMatch::TOSS_COMPLETED && $match->tossWinner)
                        <p class="text-sm text-slate-700">
                            {{ $match->tossWinner->name }} won the toss and decided to {{ $match->toss_decision }} first.
                        </p>
                    @else
                        <p class="text-sm text-slate-600">Match centre ready for live scorer updates.</p>
                    @endif

                    @if($this->canConfirmOrDispute)
                        <div class="pt-2 flex flex-wrap items-center gap-2">
                            <button type="button" wire:click="confirmResult" class="px-4 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold transition">
                                Confirm Result
                            </button>
                            <button type="button" wire:click="$toggle('showDisputeForm')" class="px-4 py-2 rounded-lg bg-rose-600/20 hover:bg-rose-600/30 border border-rose-500/40 text-rose-700 text-xs font-semibold transition">
                                Dispute Result
                            </button>
                        </div>
                        @if($showDisputeForm)
                            <form wire:submit.prevent="disputeResult" class="mt-2 space-y-2 rounded-xl border border-rose-500/30 bg-white p-3">
                                <textarea wire:model="dispute_reason" rows="2" placeholder="Explain why you are disputing this result..." class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-xs text-slate-900"></textarea>
                                @error('dispute_reason') <span class="block text-xs text-rose-700">{{ $message }}</span> @enderror
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">Submit Dispute</button>
                            </form>
                        @endif
                    @endif
                </div>
            @endif

            {{-- Step-by-Step Match Setup Flow (Clean Light Footer of Hero Card) --}}
            </div>
            <div class="p-4 sm:p-5 space-y-3 bg-white">
            @php
                $isVenueDone = $match->status !== 'venue_pending' && filled($match->ground_name);
                $hasScorer = $match->scorers->isNotEmpty();
                $isTossDone = $match->toss_status === \App\Models\LocalMatch::TOSS_COMPLETED && $match->toss_winner_team_id;
                $tossWinnerName = null;
                if ($isTossDone) {
                    $tossWinnerName = (int) $match->toss_winner_team_id === (int) $match->team_a_id
                        ? ($match->teamA?->name ?? 'Team A')
                        : ($match->teamB?->name ?? 'Team B');
                }
                $tossDecisionLabel = $match->toss_decision === 'bowl' ? 'bowl first' : 'bat first';
                $isMatchLive = in_array($match->status, ['live', 'innings_break', 'interrupted'], true);
                $viewerIsScorer = auth()->check() && $match->scorers->contains('user_id', auth()->id());
            @endphp

            {{-- Public Toss Result Banner (once declared in Scorer Panel) --}}
            @if($isTossDone)
                <div class="rounded-xl bg-indigo-50 border border-indigo-200 px-4 py-2.5 text-xs sm:text-sm font-bold text-indigo-900">
                    Toss: {{ $tossWinnerName }} won the toss and decided to {{ $tossDecisionLabel }}.
                </div>
            @endif

            {{-- Live Match Banner --}}
            @if($isMatchLive)
                <div class="rounded-xl bg-emerald-50 border border-emerald-300 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                    <p class="text-xs sm:text-sm font-bold text-emerald-900">
                        Match is live — open scorer panel and start scoring.
                    </p>
                    @if($viewerIsScorer)
                        <a href="{{ route('local-cricket.matches.score', $match->id) }}"
                           class="inline-flex items-center justify-center min-h-[38px] px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition">
                            Open Scorer Panel &rarr;
                        </a>
                    @endif
                </div>
            @endif

            @if($this->canEditVenue || $viewerIsScorer || $this->canDirectCancel || $this->canRequestChange)
                <div class="pt-3 border-t border-slate-200 space-y-3">
                    @if($this->canEditVenue)
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                            {{-- Step 1: Venue & Time --}}
                            <div class="rounded-xl border p-3 flex flex-col justify-between gap-2 {{ $isVenueDone ? 'bg-emerald-50/70 border-emerald-200' : 'bg-amber-50 border-amber-300' }}">
                                <div>
                                    <p class="text-[11px] font-bold uppercase tracking-wider {{ $isVenueDone ? 'text-emerald-700' : 'text-amber-700' }}">
                                        Step 1 {{ $isVenueDone ? '• Locked' : '' }}
                                    </p>
                                    <p class="text-xs font-bold text-slate-900 mt-0.5">
                                        {{ $isVenueDone ? 'Venue & Time Set' : 'Setup Venue & Time' }}
                                    </p>
                                </div>
                                @if(! $isVenueDone)
                                    <button type="button" wire:click="$set('showVenueForm', true)"
                                            class="w-full min-h-[36px] px-3 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition cursor-pointer">
                                        Setup Venue &amp; Time
                                    </button>
                                @else
                                    <span class="text-[11px] font-semibold text-emerald-700">✓ Saved &amp; locked</span>
                                @endif
                            </div>

                            {{-- Step 2: Assign Scorer --}}
                            <div class="rounded-xl border p-3 flex flex-col justify-between gap-2 {{ $hasScorer ? 'bg-emerald-50/70 border-emerald-200' : ($isVenueDone ? 'bg-blue-50 border-blue-300' : 'bg-slate-50 border-slate-200 opacity-75') }}">
                                <div>
                                    <p class="text-[11px] font-bold uppercase tracking-wider {{ $hasScorer ? 'text-emerald-700' : 'text-slate-600' }}">
                                        Step 2 {{ $hasScorer ? '• Done' : '' }}
                                    </p>
                                    <p class="text-xs font-bold text-slate-900 mt-0.5">
                                        Assign Scorer ({{ $match->scorers->count() }}/2)
                                    </p>
                                </div>
                                <button type="button" wire:click="$set('showScorerPanel', true)"
                                        class="w-full min-h-[36px] px-3 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer">
                                    {{ $hasScorer ? 'Manage Scorer' : 'Assign Scorer' }}
                                </button>
                            </div>

                            {{-- Step 3: Toss (from Scorer Panel only) --}}
                            <div class="rounded-xl border p-3 flex flex-col justify-between gap-2 {{ $isTossDone ? 'bg-emerald-50/70 border-emerald-200' : ($hasScorer ? 'bg-indigo-50 border-indigo-300' : 'bg-slate-50 border-slate-200 opacity-75') }}">
                                <div>
                                    <p class="text-[11px] font-bold uppercase tracking-wider {{ $isTossDone ? 'text-emerald-700' : 'text-slate-600' }}">
                                        Step 3 {{ $isTossDone ? '• Done' : '' }}
                                    </p>
                                    <p class="text-xs font-bold text-slate-900 mt-0.5">
                                        @if($isTossDone)
                                            Toss Completed
                                        @elseif($hasScorer)
                                            Declare Toss in Scorer Panel
                                        @else
                                            Assign Scorer First
                                        @endif
                                    </p>
                                </div>
                                @if($viewerIsScorer)
                                    <a href="{{ route('local-cricket.matches.score', $match->id) }}"
                                       class="inline-flex items-center justify-center w-full min-h-[36px] px-3 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition">
                                        {{ $isTossDone ? 'Open Scorer Panel' : 'Open Scorer Panel & Toss' }}
                                    </a>
                                @else
                                    <span class="text-[11px] text-slate-500">
                                        {{ $isTossDone ? 'Declared by scorer' : 'Scorer declares toss' }}
                                    </span>
                                @endif
                            </div>
                        </div>
                    @elseif($viewerIsScorer && ! $isMatchLive)
                        <a href="{{ route('local-cricket.matches.score', $match->id) }}"
                           class="inline-flex items-center justify-center min-h-[38px] px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">
                            Open Scorer Panel
                        </a>
                    @endif

                    @if($this->canDirectCancel || $this->canRequestChange)
                        <div class="flex flex-wrap gap-2 pt-1">
                            @if($this->canDirectCancel)
                                <button type="button" wire:click="$toggle('showDirectCancelForm')" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-300 text-rose-700 text-xs font-semibold transition cursor-pointer">
                                    Cancel Match
                                </button>
                            @endif
                            @if($this->canRequestChange)
                                <button type="button" wire:click="$toggle('showRequestForm')" class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-xs font-semibold transition cursor-pointer">
                                    Request Reschedule / Cancel
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            @endif
            </div>
        </section>

        {{-- Match Actions (organiser / creator / scorer) --}}
        @php $perms = $this->timingPermissions; @endphp
        @if(!empty($perms) && array_filter($perms))
            <section id="match-actions" class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-sm space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Match Actions</h2>
                    <p class="text-xs text-slate-600">Only actions you are allowed to do are shown.</p>
                </div>
                @if($actionSuccess)
                    <div class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ $actionSuccess }}</div>
                @endif
                @if($actionError)
                    <div class="rounded-lg border border-rose-300 bg-rose-50 px-3 py-2 text-sm text-rose-800">{{ $actionError }}</div>
                @endif

                <div class="flex flex-wrap gap-2">
                    @if($perms['start_late'] ?? false)
                        <button type="button" wire:click="startMatch" wire:loading.attr="disabled" class="min-h-[44px] px-4 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold disabled:opacity-60">Start Match</button>
                    @endif
                    @if($perms['delay_update'] ?? false)
                        <button type="button" wire:click="toggleActionForm('delay')" class="min-h-[44px] px-4 rounded-lg border border-amber-400 bg-amber-50 text-amber-800 text-sm font-semibold">{{ $showActionForm === 'delay' ? 'Close Delay Update' : 'Add Delay Update' }}</button>
                    @endif
                    @if($perms['reschedule_direct'] ?? false)
                        <button type="button" wire:click="toggleActionForm('reschedule')" class="min-h-[44px] px-4 rounded-lg border border-slate-300 text-slate-800 text-sm font-semibold">{{ $showActionForm === 'reschedule' ? 'Close Reschedule' : 'Reschedule Match' }}</button>
                    @endif
                    @if($perms['reduce_overs'] ?? false)
                        <button type="button" wire:click="toggleActionForm('overs')" class="min-h-[44px] px-4 rounded-lg border border-slate-300 text-slate-800 text-sm font-semibold">{{ $showActionForm === 'overs' ? 'Close Reduce Overs' : 'Reduce Overs' }}</button>
                    @endif
                    @if($perms['revised_target'] ?? false)
                        <button type="button" wire:click="toggleActionForm('target')" class="min-h-[44px] px-4 rounded-lg border border-slate-300 text-slate-800 text-sm font-semibold">{{ $showActionForm === 'target' ? 'Close Revised Target' : 'Revised Target' }}</button>
                    @endif
                    @if($perms['abandon'] ?? false)
                        <button type="button" wire:click="toggleActionForm('abandon')" class="min-h-[44px] px-4 rounded-lg border border-amber-400 bg-amber-50 text-amber-800 text-sm font-semibold">Abandon Match</button>
                    @endif
                    @if($perms['no_result'] ?? false)
                        <button type="button" wire:click="toggleActionForm('no_result')" class="min-h-[44px] px-4 rounded-lg border border-slate-300 text-slate-800 text-sm font-semibold">Mark No Result</button>
                    @endif
                    @if($perms['walkover'] ?? false)
                        <button type="button" wire:click="toggleActionForm('walkover')" @disabled(!$this->walkoverAvailable) class="min-h-[44px] px-4 rounded-lg border border-slate-300 text-slate-800 text-sm font-semibold disabled:opacity-50 disabled:cursor-not-allowed">Mark Walkover</button>
                    @endif
                    @if($perms['cancel'] ?? false)
                        <button type="button" wire:click="toggleActionForm('cancel')" class="min-h-[44px] px-4 rounded-lg border border-rose-300 bg-rose-50 text-rose-700 text-sm font-semibold">Cancel Match</button>
                    @endif
                </div>

                @if(($perms['walkover'] ?? false) && !$this->walkoverAvailable)
                    <p class="text-xs text-slate-600">Walkover can be marked after {{ $this->walkoverAvailableAtTime ?? 'the scheduled time' }} (30 minute grace period).</p>
                @endif

                @if($showActionForm === 'delay')
                    <form wire:submit.prevent="saveDelayUpdate" class="rounded-xl border border-amber-200 bg-amber-50/50 p-3 space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">Delay Update</h3>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Reason</label>
                            <select wire:model="delay_reason" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-white px-3 text-sm">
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
                            <textarea wire:model="delay_note" rows="2" placeholder="Short update for players and fans" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Next update expected at (optional)</label>
                            <input type="datetime-local" wire:model="delay_expected_update_at" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-white px-3 text-sm">
                        </div>
                        <button type="submit" wire:loading.attr="disabled" class="w-full min-h-[44px] rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-semibold disabled:opacity-60">Save Delay Update</button>
                    </form>
                @endif

                @if($showActionForm === 'reschedule')
                    <form wire:submit.prevent="rescheduleMatchAction" class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">Reschedule Match</h3>
                        <input type="datetime-local" wire:model="reschedule_at" required class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-white px-3 text-sm">
                        <textarea wire:model="reschedule_reason" rows="2" placeholder="Reason" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                        <button type="submit" wire:loading.attr="disabled" class="w-full min-h-[44px] rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold disabled:opacity-60">{{ $confirmAction === 'reschedule' ? 'Confirm Reschedule' : 'Review Reschedule' }}</button>
                        @if($confirmAction === 'reschedule')
                            <div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-xs text-slate-700 space-y-2">
                                <p>Reschedule this match to the new date and time? The old time is saved in history.</p>
                                <button type="button" wire:click="$set('confirmAction', '')" class="min-h-[40px] px-3 rounded-lg border border-slate-300 bg-white text-xs font-semibold">Go Back</button>
                            </div>
                        @endif
                    </form>
                @endif

                @if($showActionForm === 'overs')
                    <form wire:submit.prevent="reduceOversAction" class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">Reduce Overs</h3>
                        <input type="number" min="1" step="1" wire:model="new_overs" required placeholder="New overs" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-white px-3 text-sm">
                        <input type="text" wire:model="overs_reason" placeholder="Reason (optional)" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-white px-3 text-sm">
                        <button type="submit" wire:loading.attr="disabled" class="w-full min-h-[44px] rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold disabled:opacity-60">Save Reduced Overs</button>
                    </form>
                @endif

                @if($showActionForm === 'target')
                    <form wire:submit.prevent="revisedTargetAction" class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">Revised Target (Second Innings)</h3>
                        <input type="number" min="1" wire:model="revised_target_runs" required placeholder="Target runs" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-white px-3 text-sm">
                        <input type="text" wire:model="revised_target_reason" required placeholder="Reason (required)" class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-white px-3 text-sm">
                        <button type="submit" wire:loading.attr="disabled" class="w-full min-h-[44px] rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold disabled:opacity-60">Save Revised Target</button>
                    </form>
                @endif

                @if($showActionForm === 'abandon')
                    <form wire:submit.prevent="abandonMatch" class="rounded-xl border border-amber-300 bg-amber-50/60 p-3 space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">Abandon Match</h3>
                        <textarea wire:model="end_reason" rows="2" required placeholder="Reason for abandoning" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                        <button type="submit" wire:loading.attr="disabled" class="w-full min-h-[44px] rounded-lg bg-amber-600 hover:bg-amber-500 text-white text-sm font-semibold disabled:opacity-60">{{ $confirmAction === 'abandon' ? 'Confirm Abandon' : 'Review Abandon' }}</button>
                        @if($confirmAction === 'abandon')
                            <div class="text-xs text-slate-700 space-y-2">
                                <p>Confirm marking this match abandoned? @if($match->tournament_id) Tournament points will be updated using the tournament's points sharing setting. @endif</p>
                                <button type="button" wire:click="$set('confirmAction', '')" class="min-h-[40px] px-3 rounded-lg border border-slate-300 bg-white text-xs font-semibold">Go Back</button>
                            </div>
                        @endif
                    </form>
                @endif

                @if($showActionForm === 'no_result')
                    <form wire:submit.prevent="noResultMatch" class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">Mark No Result</h3>
                        <textarea wire:model="end_reason" rows="2" required placeholder="Reason for no result" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                        <button type="submit" wire:loading.attr="disabled" class="w-full min-h-[44px] rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold disabled:opacity-60">{{ $confirmAction === 'no_result' ? 'Confirm No Result' : 'Review No Result' }}</button>
                        @if($confirmAction === 'no_result')
                            <div class="text-xs text-slate-700 space-y-2">
                                <p>Confirm marking this match as no result? @if($match->tournament_id) Points will follow the tournament's sharing setting. @endif</p>
                                <button type="button" wire:click="$set('confirmAction', '')" class="min-h-[40px] px-3 rounded-lg border border-slate-300 bg-white text-xs font-semibold">Go Back</button>
                            </div>
                        @endif
                    </form>
                @endif

                @if($showActionForm === 'walkover')
                    <form wire:submit.prevent="walkoverMatch" class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">Mark Walkover</h3>
                        <select wire:model="walkover_present_team_id" required class="w-full min-h-[44px] rounded-lg border border-slate-300 bg-white px-3 text-sm">
                            <option value="">Select the team that was present</option>
                            @if($match->teamA)<option value="{{ $match->teamA->id }}">{{ $match->teamA->name }}</option>@endif
                            @if($match->teamB)<option value="{{ $match->teamB->id }}">{{ $match->teamB->name }}</option>@endif
                        </select>
                        <textarea wire:model="end_reason" rows="2" required placeholder="Walkover reason" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                        <button type="submit" wire:loading.attr="disabled" @disabled(!$this->walkoverAvailable) class="w-full min-h-[44px] rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold disabled:opacity-60">{{ $confirmAction === 'walkover' ? 'Confirm Walkover' : 'Review Walkover' }}</button>
                        @if($confirmAction === 'walkover')
                            <div class="text-xs text-slate-700 space-y-2">
                                <p>Confirm awarding the match by walkover to the selected team?</p>
                                <button type="button" wire:click="$set('confirmAction', '')" class="min-h-[40px] px-3 rounded-lg border border-slate-300 bg-white text-xs font-semibold">Go Back</button>
                            </div>
                        @endif
                    </form>
                @endif

                @if($showActionForm === 'cancel')
                    <form wire:submit.prevent="cancelMatchAction" class="rounded-xl border border-rose-200 bg-rose-50/60 p-3 space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">Cancel Match</h3>
                        <textarea wire:model="end_reason" rows="2" required placeholder="Cancellation reason" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                        <button type="submit" wire:loading.attr="disabled" class="w-full min-h-[44px] rounded-lg bg-rose-600 hover:bg-rose-500 text-white text-sm font-semibold disabled:opacity-60">{{ $confirmAction === 'cancel' ? 'Confirm Cancel' : 'Review Cancel' }}</button>
                        @if($confirmAction === 'cancel')
                            <div class="text-xs text-slate-700 space-y-2">
                                <p>Confirm cancelling this match? Cancelled matches give no points.</p>
                                <button type="button" wire:click="$set('confirmAction', '')" class="min-h-[40px] px-3 rounded-lg border border-slate-300 bg-white text-xs font-semibold">Go Back</button>
                            </div>
                        @endif
                    </form>
                @endif
            </section>
        @endif

        {{-- Public Match Timeline --}}
        @php
            $timelineEntries = collect();
            $timelineEntries->push(['at' => $match->created_at, 'text' => 'Match scheduled']);
            foreach ($match->statusHistories as $historyItem) {
                $timelineEntries->push(['at' => $historyItem->created_at, 'text' => $historyItem->publicSentence()]);
            }
        @endphp
        <section class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm space-y-3">
            <h2 class="text-sm font-semibold text-slate-900">Match timeline</h2>
            <ol class="space-y-2.5">
                @foreach($timelineEntries as $entry)
                    <li class="flex gap-2.5 text-xs sm:text-sm">
                        <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-amber-500"></span>
                        <div class="min-w-0 flex-1">
                            <div class="font-medium text-slate-800 break-words">{{ $entry['text'] }}</div>
                            <div class="text-[11px] text-slate-500">{{ $entry['at']?->copy()->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</div>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Toss is now declared only inside the Scorer Panel --}}

        {{-- Scorer Assignment & Invite Modal (Mobile bottom-sheet + sticky header/footer + smooth inner scroll) --}}
        @if($showScorerPanel && $this->canEditVenue)
            <div
                x-data="{
                    init() { document.body.classList.add('overflow-hidden'); },
                    destroy() { document.body.classList.remove('overflow-hidden'); }
                }"
                wire:click.self="$set('showScorerPanel', false)"
                @keydown.escape.window="$wire.set('showScorerPanel', false)"
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs p-0 sm:p-4"
            >
                <section class="flex flex-col w-full max-w-2xl max-h-[85dvh] sm:max-h-[90dvh] bg-white border border-emerald-500/40 rounded-t-2xl sm:rounded-2xl shadow-2xl overflow-hidden">
                    {{-- Sticky Header (Close button always reachable on mobile) --}}
                    <div class="shrink-0 flex items-start justify-between gap-3 px-4 sm:px-5 py-3.5 border-b border-slate-200 bg-white">
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-slate-900">Assign Match Scorers (Max 2)</h2>
                            <p class="text-xs text-slate-600 mt-0.5">Assign yourself or invite a scorer using a secret 4-digit PIN link. The scorer declares the toss and starts live scoring.</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700">
                                {{ $match->scorers->count() }} / 2
                            </span>
                            <button type="button" wire:click="$set('showScorerPanel', false)" aria-label="Close"
                                    class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 flex items-center justify-center text-lg font-bold cursor-pointer">
                                ×
                            </button>
                        </div>
                    </div>

                    {{-- Scrollable Body --}}
                    <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-4 sm:px-5 py-4 space-y-4">

                @if($match->scorers->isNotEmpty())
                    <div class="space-y-2">
                        @foreach($match->scorers as $sc)
                            <div class="flex items-center justify-between rounded-xl bg-slate-50 border border-slate-200 px-3 py-2">
                                <div class="text-sm text-slate-900">
                                    <span class="font-semibold">{{ $sc->user?->name ?? 'Scorer #' . $sc->user_id }}</span>
                                    <span class="ml-2 text-xs uppercase px-2 py-0.5 rounded bg-white text-slate-600">{{ $sc->scorer_role }}</span>
                                </div>
                                <button type="button" wire:click="removeScorer({{ $sc->id }})" class="text-xs text-rose-700 hover:text-rose-700 font-semibold">
                                    Remove
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif

                <label class="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer select-none">
                    <input type="checkbox" wire:model="assignSelfAsScorer" wire:click="toggleSelfAsScorer" class="rounded border-slate-600 bg-slate-50 text-emerald-500 focus:ring-emerald-500">
                    <span>Assign yourself as a scorer</span>
                </label>

                @if($this->timingPermissions['assign_scorer'] ?? false)
                    <div class="pt-3 border-t border-slate-200 space-y-2">
                        <label class="block text-xs font-semibold text-slate-700">Assign a scorer by username</label>
                        <div class="flex flex-col sm:flex-row gap-2">
                            <input type="text" wire:model="assign_scorer_username" placeholder="Scorer username" class="flex-1 min-h-[44px] rounded-lg bg-slate-50 border border-slate-300 px-3 text-sm text-slate-900">
                            <button type="button" wire:click="assignScorer" wire:loading.attr="disabled" class="min-h-[44px] px-4 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold disabled:opacity-60">Assign Scorer</button>
                        </div>
                    </div>
                @endif

                <div class="pt-3 border-t border-slate-200 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">4-Digit Secret PIN (optional)</label>
                            <input type="text" maxlength="4" wire:model="scorer_invite_pin" placeholder="e.g. 4829" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 tracking-widest">
                            @error('scorer_invite_pin') <span class="text-xs text-rose-700">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <div class="flex flex-wrap gap-2">
                                <button type="button" wire:click="generateScorerInvite" class="w-full sm:w-auto px-4 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-sm font-bold transition">
                                    {{ $match->scorer_invite_token ? 'Update PIN / Invite Link' : 'Generate Scorer Invite Link' }}
                                </button>
                                @if($match->scorer_invite_pin)
                                    <button type="button" wire:click="regenerateScorerPin" class="w-full sm:w-auto px-4 py-2 rounded-lg bg-white hover:bg-slate-100 border border-slate-300 text-slate-900 text-sm font-semibold transition">
                                        Regenerate PIN
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if($match->scorer_invite_token && $match->scorer_invite_pin)
                        @php
                            $inviteUrl = route('local-cricket.scorer-invite', ['token' => $match->scorer_invite_token]);
                            $waText = urlencode("You are invited to be a Scorer for {$match->teamA?->name} vs {$match->teamB?->name} on CricWire.\nOpen Link: {$inviteUrl}\n4-Digit Secret PIN: {$match->scorer_invite_pin}");
                        @endphp
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 space-y-2" x-data="{ copied: false }">
                            <div class="text-xs text-slate-600">
                                Invite Link: <span class="text-emerald-700 break-all">{{ $inviteUrl }}</span>
                            </div>
                            <div class="text-xs text-slate-600">
                                4-Digit Secret PIN: <span class="text-amber-700 font-bold tracking-widest text-sm">{{ $match->scorer_invite_pin }}</span>
                            </div>
                            @if($match->scorer_pin_expires_at)
                                <div class="text-xs text-slate-600">
                                    PIN valid until: <span class="font-semibold text-slate-900">{{ $match->scorer_pin_expires_at->format('d M Y, h:i A') }}</span>
                                    @if($match->isScorerPinExpired())
                                        <span class="text-rose-700 font-semibold">(expired — regenerate PIN)</span>
                                    @endif
                                </div>
                            @endif
                            <div class="flex flex-wrap gap-2 pt-1">
                                <button
                                    type="button"
                                    x-on:click="navigator.clipboard.writeText(@js("Scorer Invite: {$inviteUrl} | PIN: {$match->scorer_invite_pin}")); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-900 text-xs font-semibold transition"
                                >
                                    <span x-show="!copied">Copy Link &amp; PIN</span>
                                    <span x-show="copied" class="text-emerald-700">Copied!</span>
                                </button>
                                <a
                                    href="https://wa.me/?text={{ $waText }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="px-3 py-1.5 rounded-lg bg-green-600 hover:bg-green-700 text-white text-xs font-semibold transition"
                                >
                                    Share on WhatsApp
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
                    </div>

                    {{-- Sticky Footer (Always visible Close button on mobile) --}}
                    <div class="shrink-0 flex items-center justify-end gap-2 px-4 sm:px-5 py-3 border-t border-slate-200 bg-slate-50">
                        <button type="button" wire:click="$set('showScorerPanel', false)"
                                class="min-h-[40px] px-5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-semibold transition cursor-pointer">
                            Done
                        </button>
                    </div>
                </section>
            </div>
        @endif

        {{-- Venue Setup Modal (Mobile bottom-sheet + sticky header + smooth inner scroll) --}}
        @if($showVenueForm && $this->canEditVenue)
            <div
                x-data="{
                    init() { document.body.classList.add('overflow-hidden'); },
                    destroy() { document.body.classList.remove('overflow-hidden'); }
                }"
                wire:click.self="$set('showVenueForm', false)"
                @keydown.escape.window="$wire.set('showVenueForm', false)"
                class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/60 backdrop-blur-xs p-0 sm:p-4"
            >
                <section class="flex flex-col w-full max-w-2xl max-h-[85dvh] sm:max-h-[90dvh] bg-white border border-amber-500/40 rounded-t-2xl sm:rounded-2xl shadow-2xl overflow-hidden">
                    <div class="shrink-0 flex items-center justify-between gap-3 px-4 sm:px-5 py-3.5 border-b border-slate-200 bg-white">
                        <h2 class="text-base font-bold text-slate-900">Step 1: Venue &amp; Match Setup</h2>
                        <button type="button" wire:click="$set('showVenueForm', false)" aria-label="Close"
                                class="w-9 h-9 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-800 flex items-center justify-center text-lg font-bold cursor-pointer">
                            ×
                        </button>
                    </div>
                    <form wire:submit.prevent="saveVenue" class="flex-1 min-h-0 flex flex-col overflow-hidden">
                        <div class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-4 sm:px-5 py-4 grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Match Date (IST) *</label>
                        <input type="date" wire:model="venue_date" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        @error('venue_date') <span class="text-xs text-rose-700">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Start Time (IST) *</label>
                        <input type="time" wire:model="venue_time" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        @error('venue_time') <span class="text-xs text-rose-700">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-slate-600 mb-1">Ground Name *</label>
                        <input type="text" wire:model="ground_name" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        @error('ground_name') <span class="text-xs text-rose-700">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-slate-600 mb-1">Ground Address *</label>
                        <textarea wire:model="ground_address" rows="2" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900"></textarea>
                        @error('ground_address') <span class="text-xs text-rose-700">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">State *</label>
                        <select wire:model.live="venue_state" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                            <option value="">Select State</option>
                            @foreach($states as $st)
                                <option value="{{ $st }}">{{ $st }}</option>
                            @endforeach
                        </select>
                        @error('venue_state') <span class="text-xs text-rose-700">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">City / District *</label>
                        @if(!empty($cities))
                            <select wire:model="venue_city" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                                <option value="">Select City / District</option>
                                @foreach($cities as $ct)
                                    <option value="{{ $ct }}">{{ $ct }}</option>
                                @endforeach
                            </select>
                        @else
                            <input type="text" wire:model="venue_city" placeholder="City / District" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        @endif
                        @error('venue_city') <span class="text-xs text-rose-700">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Pitch Type</label>
                        <input type="text" wire:model="pitch_type" placeholder="e.g. Turf, Matting, Cement" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Ball Type</label>
                        <input type="text" wire:model="ball_type" placeholder="e.g. Leather, Tennis" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Umpire 1</label>
                        <input type="text" wire:model="umpire_1" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Umpire 2</label>
                        <input type="text" wire:model="umpire_2" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Reserve Umpire</label>
                        <input type="text" wire:model="reserve_umpire" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    </div>
                    @if($match->isChallenge())
                        <div>
                            <label class="block text-xs text-slate-600 mb-1">Sponsor Name (Optional)</label>
                            <input type="text" wire:model="sponsor_name" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        </div>
                    @endif
                        </div>
                        <div class="shrink-0 flex justify-end gap-2 px-4 sm:px-5 py-3 border-t border-slate-200 bg-slate-50">
                            <button type="button" wire:click="$set('showVenueForm', false)" class="min-h-[40px] px-4 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-sm font-semibold transition cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit" class="min-h-[40px] px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-bold transition cursor-pointer">
                                Save &amp; Lock Venue
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        @endif

        {{-- Direct Cancel Form --}}
        @if($showDirectCancelForm && $this->canDirectCancel)
            <section class="bg-white border border-rose-500/40 rounded-2xl p-5 space-y-3">
                <h2 class="text-sm font-bold text-rose-700">Cancel Match</h2>
                <form wire:submit.prevent="directCancel" class="space-y-3">
                    <textarea wire:model="direct_cancel_reason" rows="2" placeholder="Reason for cancellation..." class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900"></textarea>
                    @error('direct_cancel_reason') <span class="text-xs text-rose-700">{{ $message }}</span> @enderror
                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">Confirm Cancellation</button>
                    </div>
                </form>
            </section>
        @endif

        {{-- Request Reschedule / Cancel Form --}}
        @if($showRequestForm && $this->canRequestChange)
            <section class="bg-white border border-slate-300 rounded-2xl p-5 space-y-3">
                <h2 class="text-sm font-bold text-slate-900">Request Reschedule or Cancellation</h2>
                <form wire:submit.prevent="submitChangeRequest" class="space-y-3">
                    <div class="flex flex-wrap gap-4 text-sm">
                        <label class="flex items-center gap-2"><input type="radio" wire:model.live="request_type" value="reschedule"> Reschedule</label>
                        <label class="flex items-center gap-2"><input type="radio" wire:model.live="request_type" value="abandon"> Abandon</label>
                        <label class="flex items-center gap-2"><input type="radio" wire:model.live="request_type" value="no_result"> No Result</label>
                        <label class="flex items-center gap-2"><input type="radio" wire:model.live="request_type" value="walkover"> Walkover</label>
                        <label class="flex items-center gap-2"><input type="radio" wire:model.live="request_type" value="cancel"> Cancel</label>
                    </div>
                    @if($request_type === 'reschedule')
                        <div class="grid grid-cols-2 gap-3">
                            <input type="date" wire:model="request_proposed_date" class="rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                            <input type="time" wire:model="request_proposed_time" class="rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        </div>
                    @endif
                    @if($request_type === 'walkover')
                        <select wire:model="walkover_present_team_id" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                            <option value="">Team that was present</option>
                            @if($match->teamA)<option value="{{ $match->teamA->id }}">{{ $match->teamA->name }}</option>@endif
                            @if($match->teamB)<option value="{{ $match->teamB->id }}">{{ $match->teamB->name }}</option>@endif
                        </select>
                    @endif
                    <textarea wire:model="request_reason" rows="2" placeholder="Reason..." class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900"></textarea>
                    @error('request_reason') <span class="text-xs text-rose-700">{{ $message }}</span> @enderror
                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold">Submit Request</button>
                    </div>
                </form>
            </section>
        @endif

        {{-- Horizontally Scrollable Tabs --}}
        <nav class="flex items-center gap-2 overflow-x-auto pb-1 border-b border-slate-200 no-scrollbar">
            @foreach([
                'live' => 'Live',
                'commentary' => 'Commentary',
                'scorecard' => 'Scorecard',
                'squads' => 'Squads',
                'info' => 'Match Info',
                'venue' => 'Venue',
                'staff' => 'Match Staff',
            ] as $key => $label)
                <button
                    type="button"
                    wire:click="setTab('{{ $key }}')"
                    class="whitespace-nowrap px-4 py-2 rounded-t-xl text-xs font-bold transition {{ $activeTab === $key ? 'bg-white text-amber-700 border-b-2 border-amber-400' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
            @if($match->isTournament())
                <button
                    type="button"
                    wire:click="setTab('points')"
                    class="whitespace-nowrap px-4 py-2 rounded-t-xl text-xs font-bold transition {{ $activeTab === 'points' ? 'bg-white text-amber-700 border-b-2 border-amber-400' : 'text-slate-600 hover:text-slate-900' }}"
                >
                    Points Table
                </button>
            @endif
        </nav>

        {{-- Tab Contents --}}
        <section class="bg-white border border-slate-200 rounded-2xl p-5">
            @if($activeTab === 'live')
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-bold text-slate-900">Latest Commentary</h2>
                        <div class="flex items-center gap-2">
                            @if($this->canManageNotes)
                                <button type="button" wire:click="openMatchUpdateModal()" class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-1.5 text-xs font-bold text-amber-700 hover:bg-amber-500/20">
                                    + Match Update
                                </button>
                            @endif
                            <button type="button" wire:click="setTab('commentary')" class="text-xs font-semibold text-amber-700 hover:text-amber-700">
                                Full Commentary &rarr;
                            </button>
                        </div>
                    </div>

                    @if(!empty($livePreviewTimeline))
                        <div class="space-y-2.5">
                            @foreach($livePreviewTimeline as $entry)
                                @include('livewire.pages.partials.local-match-timeline-item', ['entry' => $entry, 'canManageNotes' => $this->canManageNotes])
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-slate-600 text-center py-6">No ball-by-ball commentary yet.</p>
                    @endif
                </div>
            @elseif($activeTab === 'commentary')
                <div class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach([
                                'all' => 'All',
                                'wickets' => 'Wickets',
                                'boundaries' => 'Boundaries',
                                'notes' => 'Notes & Updates',
                            ] as $filterKey => $filterLabel)
                                <button type="button"
                                        wire:click="setCommentaryFilter('{{ $filterKey }}')"
                                        class="rounded-full px-3 py-1 text-xs font-bold transition {{ $commentaryFilter === $filterKey ? 'bg-amber-500 text-slate-950' : 'border border-slate-300 bg-slate-50 text-slate-600 hover:text-slate-900' }}">
                                    {{ $filterLabel }}
                                </button>
                            @endforeach
                        </div>

                        @if($this->canManageNotes)
                            <button type="button" wire:click="openMatchUpdateModal()" class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-1.5 text-xs font-bold text-amber-700 hover:bg-amber-500/20">
                                + Match Update
                            </button>
                        @endif
                    </div>

                    @if(!empty($filteredTimeline))
                        @php
                            $inn1Overview = collect($scorecardInnings ?? [])->firstWhere('innings_number', 1);
                            $inn2Overview = collect($scorecardInnings ?? [])->firstWhere('innings_number', 2);
                            $shownInningsDivider = false;
                            $seenSecondInningsBall = false;
                        @endphp
                        <div class="space-y-2.5">
                            @foreach($filteredTimeline as $entry)
                                @if($entry['kind'] === 'ball')
                                    @php $entryInningsNum = (int) ($entry['item']->inning?->innings_number ?? 0); @endphp
                                    @if($entryInningsNum === 2)
                                        @php $seenSecondInningsBall = true; @endphp
                                    @elseif($entryInningsNum === 1 && $seenSecondInningsBall && !$shownInningsDivider && $inn1Overview)
                                        @php $shownInningsDivider = true; @endphp
                                        <div class="rounded-xl border border-emerald-500/35 bg-emerald-950/30 p-4 space-y-2 my-3">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <span class="text-xs font-bold uppercase tracking-wider text-emerald-700">1st Innings Complete &mdash; Overview</span>
                                                @if(!empty($inn2Overview['target_runs']))
                                                    <span class="text-xs font-bold text-amber-700">Target: {{ $inn2Overview['target_runs'] }} runs</span>
                                                @endif
                                            </div>
                                            <div class="flex items-baseline justify-between gap-2">
                                                <span class="text-sm font-bold text-slate-900">{{ $inn1Overview['batting_team_name'] }}</span>
                                                <span class="text-base font-black text-slate-900 tabular-nums">
                                                    {{ $inn1Overview['total_runs'] }}/{{ $inn1Overview['wickets'] }}
                                                    <span class="text-xs font-normal text-slate-600">({{ $inn1Overview['overs_display'] }} ov)</span>
                                                </span>
                                            </div>
                                            @if(!empty($inn2Overview))
                                                <p class="text-xs text-slate-600 pt-1 border-t border-white/10">
                                                    2nd Innings started: <strong class="text-slate-900">{{ $inn2Overview['batting_team_name'] }}</strong> chasing {{ $inn2Overview['target_runs'] ?? ($inn1Overview['total_runs'] + 1) }} runs.
                                                </p>
                                            @endif
                                        </div>
                                    @endif
                                @endif
                                @include('livewire.pages.partials.local-match-timeline-item', ['entry' => $entry, 'canManageNotes' => $this->canManageNotes])
                            @endforeach
                        </div>
                    @else
                        <p class="text-sm text-slate-600 text-center py-6">No commentary entries match this filter.</p>
                    @endif
                </div>
            @elseif($activeTab === 'scorecard')
                @if(!empty($scorecardInnings))
                    <div class="space-y-6">
                        @if(in_array($match->status, [\App\Models\LocalMatch::STATUS_COMPLETED, \App\Models\LocalMatch::STATUS_PENDING_CONFIRMATION, \App\Models\LocalMatch::STATUS_DISPUTED], true) && $match->result_text)
                            <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-2.5 text-sm font-bold text-emerald-700">
                                {{ $match->result_text }}
                            </div>
                        @elseif($match->toss_status === \App\Models\LocalMatch::TOSS_COMPLETED && $match->tossWinner)
                            <p class="text-xs text-amber-700 font-medium">
                                {{ $match->tossWinner->name }} won the toss and decided to {{ $match->toss_decision }} first.
                            </p>
                        @endif

                        @foreach($scorecardInnings as $inn)
                            <div class="rounded-xl border border-slate-200 bg-slate-100/80 overflow-hidden">
                                <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-100 px-3.5 py-2.5 border-b border-slate-200">
                                    <div>
                                        <span class="text-xs sm:text-sm font-medium text-slate-900">{{ $inn['batting_team_name'] }}</span>
                                        <span class="ml-2 text-[11px] font-light text-slate-600">{{ $inn['innings_number'] === 1 ? '1st Innings' : '2nd Innings' }}</span>
                                        @if($inn['target_runs'] !== null)
                                            <span class="ml-2 text-[11px] font-normal text-amber-700">Target: {{ $inn['target_runs'] }}</span>
                                        @endif
                                    </div>
                                    <div class="text-xs sm:text-sm font-medium text-slate-900 tabular-nums">
                                        {{ $inn['total_runs'] }}/{{ $inn['wickets'] }}
                                        <span class="text-[11px] font-light text-slate-600">({{ $inn['overs_display'] }} ov)</span>
                                    </div>
                                </div>

                                {{-- Batting Card --}}
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-[11px] sm:text-xs font-normal">
                                        <thead class="text-slate-600 border-b border-slate-200 bg-white/50">
                                            <tr>
                                                <th class="py-1.5 px-3 font-medium">Batter</th>
                                                <th class="py-1.5 px-2 font-medium">Dismissal</th>
                                                <th class="py-1.5 px-2 text-right font-medium">R</th>
                                                <th class="py-1.5 px-2 text-right font-medium">B</th>
                                                <th class="py-1.5 px-2 text-right font-medium">4s</th>
                                                <th class="py-1.5 px-2 text-right font-medium">6s</th>
                                                <th class="py-1.5 px-3 text-right font-medium">SR</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-800/70">
                                            @forelse($inn['batting'] as $bat)
                                                <tr>
                                                    <td class="py-1.5 px-3 font-normal text-slate-900">
                                                        <span class="inline-flex items-center gap-1.5">
                                                            <span>{{ $bat['name'] }}</span>
                                                            @if(!empty($bat['is_verified']))
                                                                <span title="Verified Player" class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-emerald-500/20 text-emerald-700 shrink-0">
                                                                    <svg class="w-2.5 h-2.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                                                </span>
                                                            @endif
                                                        </span>
                                                    </td>
                                                    <td class="py-1.5 px-2 font-light text-slate-600">{{ $bat['dismissal'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-medium text-slate-900 tabular-nums">{{ $bat['runs'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-light text-slate-600 tabular-nums">{{ $bat['balls'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-light text-slate-600 tabular-nums">{{ $bat['fours'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-light text-slate-600 tabular-nums">{{ $bat['sixes'] }}</td>
                                                    <td class="py-1.5 px-3 text-right font-light text-slate-600 tabular-nums">{{ $bat['strike_rate'] }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="7" class="py-3 px-3 text-center text-slate-500">No batting records yet.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                {{-- Extras & Total --}}
                                <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2 border-t border-slate-200 bg-white/40 text-[11px] sm:text-xs font-normal">
                                    <div class="text-slate-600">
                                        <span class="font-medium text-slate-700">Extras:</span>
                                        {{ $inn['extras']['total'] }}
                                        <span class="font-light text-slate-600">(wd {{ $inn['extras']['wides'] }}, nb {{ $inn['extras']['noballs'] }}, b {{ $inn['extras']['byes'] }}, lb {{ $inn['extras']['legbyes'] }})</span>
                                    </div>
                                    <div class="font-medium text-slate-900 tabular-nums">
                                        Total: {{ $inn['total_runs'] }}/{{ $inn['wickets'] }} ({{ $inn['overs_display'] }} Overs)
                                    </div>
                                </div>

                                {{-- Fall of Wickets --}}
                                @if(!empty($inn['fall_of_wickets']))
                                    <div class="px-3.5 py-2 border-t border-slate-200 text-[11px] sm:text-xs font-light text-slate-600">
                                        <span class="font-medium text-slate-700">Fall of Wickets:</span>
                                        <span class="text-slate-600">
                                            @foreach($inn['fall_of_wickets'] as $fow)
                                                {{ $fow['score'] }} ({{ $fow['batter_name'] }}, {{ $fow['over'] }} ov)@if(!$loop->last), @endif
                                            @endforeach
                                        </span>
                                    </div>
                                @endif

                                {{-- Yet to Bat --}}
                                @if(!empty($inn['yet_to_bat']))
                                    <div class="px-3.5 py-2 border-t border-slate-200 text-[11px] sm:text-xs font-light text-slate-600">
                                        <span class="font-medium text-slate-700">Yet to bat:</span>
                                        <span class="text-slate-600">{{ implode(', ', $inn['yet_to_bat']) }}</span>
                                    </div>
                                @endif

                                {{-- Bowling Card --}}
                                <div class="overflow-x-auto border-t border-slate-200">
                                    <table class="w-full text-left text-[11px] sm:text-xs font-normal">
                                        <thead class="text-slate-600 border-b border-slate-200 bg-white/50">
                                            <tr>
                                                <th class="py-1.5 px-3 font-medium">Bowler</th>
                                                <th class="py-1.5 px-2 text-right font-medium">O</th>
                                                <th class="py-1.5 px-2 text-right font-medium">M</th>
                                                <th class="py-1.5 px-2 text-right font-medium">R</th>
                                                <th class="py-1.5 px-2 text-right font-medium">W</th>
                                                <th class="py-1.5 px-3 text-right font-medium">Econ</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-800/70">
                                            @forelse($inn['bowling'] as $bowl)
                                                <tr>
                                                    <td class="py-1.5 px-3 font-normal text-slate-900">
                                                        <span class="inline-flex items-center gap-1.5">
                                                            <span>{{ $bowl['name'] }}</span>
                                                            @if(!empty($bowl['is_verified']))
                                                                <span title="Verified Player" class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-emerald-500/20 text-emerald-700 shrink-0">
                                                                    <svg class="w-2.5 h-2.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                                                </span>
                                                            @endif
                                                        </span>
                                                    </td>
                                                    <td class="py-1.5 px-2 text-right font-light text-slate-600 tabular-nums">{{ $bowl['overs'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-light text-slate-600 tabular-nums">{{ $bowl['maidens'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-light text-slate-600 tabular-nums">{{ $bowl['runs'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-medium text-amber-700 tabular-nums">{{ $bowl['wickets'] }}</td>
                                                    <td class="py-1.5 px-3 text-right font-light text-slate-600 tabular-nums">{{ $bowl['economy'] }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="6" class="py-3 px-3 text-center text-slate-500">No bowling records yet.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="space-y-3 text-center py-6">
                        @if($match->toss_status === \App\Models\LocalMatch::TOSS_COMPLETED && $match->tossWinner)
                            <p class="text-sm text-amber-700 font-medium">
                                {{ $match->tossWinner->name }} won the toss and decided to {{ $match->toss_decision }} first.
                            </p>
                        @endif
                        <p class="text-sm text-slate-600">Match not started yet.</p>
                    </div>
                @endif
            @elseif($activeTab === 'squads')
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    @foreach([
                        ['team' => $match->teamA, 'data' => $teamASquad],
                        ['team' => $match->teamB, 'data' => $teamBSquad],
                    ] as $side)
                        <div class="space-y-4">
                            <h3 class="text-sm font-bold text-slate-900 border-b border-slate-200 pb-2">{{ $side['team']?->name ?? 'Team' }}</h3>
                            @if($side['data']['has_playing_selection'])
                                <div>
                                    <div class="text-xs font-semibold uppercase tracking-wider text-emerald-700 mb-2">Playing Squad ({{ $side['data']['playing']->count() }})</div>
                                    <div class="space-y-2">
                                        @foreach($side['data']['playing'] as $member)
                                            @include('livewire.pages.partials.local-match-player-row', ['member' => $member, 'team' => $side['team']])
                                        @endforeach
                                    </div>
                                </div>
                                @if($side['data']['bench']->isNotEmpty())
                                    <div>
                                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Bench / Rest of Squad ({{ $side['data']['bench']->count() }})</div>
                                        <div class="space-y-2">
                                            @foreach($side['data']['bench'] as $member)
                                                @include('livewire.pages.partials.local-match-player-row', ['member' => $member, 'team' => $side['team']])
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @else
                                <div class="text-xs text-amber-700 mb-2">Playing squad to be announced.</div>
                                <div class="space-y-2">
                                    @foreach($side['data']['bench'] as $member)
                                        @include('livewire.pages.partials.local-match-player-row', ['member' => $member, 'team' => $side['team']])
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @elseif($activeTab === 'info')
                <div class="space-y-6">
                    <div>
                        <div class="text-xs uppercase tracking-wider text-slate-600">Toss</div>
                        <p class="text-sm text-slate-900 mt-1">
                            @if($match->toss_status === \App\Models\LocalMatch::TOSS_COMPLETED && $match->tossWinner)
                                {{ $match->tossWinner->name }} won the toss and decided to {{ $match->toss_decision }} first.
                            @elseif($match->toss_scheduled_at)
                                Toss scheduled at {{ $match->toss_scheduled_at->format('d M Y, h:i A') }}
                            @else
                                Toss is pending
                            @endif
                        </p>
                    </div>

                    @php $momDisplay = $match->resolveManOfTheMatch(); @endphp
                    @if($momDisplay)
                        <div>
                            <div class="text-xs uppercase tracking-wider text-slate-600">Man of the Match</div>
                            <p class="text-sm font-semibold text-amber-700 mt-1 inline-flex items-center gap-1.5">
                                <span>{{ $momDisplay['name'] }}</span>
                                @if(!empty($momDisplay['is_verified']))
                                    <span title="Verified Player" class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-emerald-500/20 text-emerald-700 shrink-0">
                                        <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    </span>
                                @endif
                            </p>
                        </div>
                    @endif

                    @if($this->canUpdateManOfMatch)
                        <form wire:submit.prevent="saveManOfMatch" class="flex flex-wrap items-end gap-2 pt-2 border-t border-slate-200">
                            <div>
                                <label class="block text-xs text-slate-600 mb-1">Update Man of the Match</label>
                                <select wire:model="man_of_match_member_id" class="rounded-lg bg-slate-50 border border-slate-300 px-3 py-1.5 text-sm text-slate-900">
                                    <option value="">Select Player</option>
                                    @foreach($momSquadGroups as $group)
                                        @if(!empty($group['players']))
                                            <optgroup label="{{ $group['team_name'] }}">
                                                @foreach($group['players'] as $pl)
                                                    <option value="{{ $pl['id'] }}">{{ $pl['name'] }}, {{ $group['team_name'] }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endif
                                    @endforeach
                                </select>
                                @error('man_of_match_member_id') <span class="block text-xs text-rose-700">{{ $message }}</span> @enderror
                                @if($momUsedLegacyFallback)
                                    <span class="block text-[11px] text-slate-600 mt-1">Showing players from match scorecard (no locked Playing Squad found).</span>
                                @elseif($momMissingLockedSquad && collect($momSquadGroups)->every(fn ($g) => empty($g['players'])))
                                    <span class="block text-[11px] text-amber-700/80 mt-1">Playing Squad is not locked yet for this match.</span>
                                @endif
                            </div>
                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold">Save</button>
                        </form>
                    @endif

                    @if($autoAwards['most_runs'] || $autoAwards['most_wickets'])
                        <div class="grid grid-cols-2 gap-4">
                            @if($autoAwards['most_runs'])
                                <div>Most Runs: {{ $autoAwards['most_runs'] }}</div>
                            @endif
                            @if($autoAwards['most_wickets'])
                                <div>Most Wickets: {{ $autoAwards['most_wickets'] }}</div>
                            @endif
                        </div>
                    @endif

                    {{-- YouTube Streaming Section --}}
                    <div class="pt-4 border-t border-slate-200 space-y-3">
                        <h3 class="text-sm font-bold text-slate-900">Live Streaming</h3>
                        @if($match->streaming_video_id)
                            @if(!$showStreamPlayer)
                                <button type="button" wire:click="$set('showStreamPlayer', true)" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition cursor-pointer">
                                    Watch Live
                                </button>
                            @else
                                <div class="aspect-video w-full rounded-xl overflow-hidden bg-black">
                                    <iframe
                                        class="w-full h-full"
                                        src="https://www.youtube-nocookie.com/embed/{{ $match->streaming_video_id }}"
                                        title="YouTube Live Stream"
                                        frameborder="0"
                                        allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                        allowfullscreen
                                    ></iframe>
                                </div>
                            @endif
                            <p class="text-xs text-slate-600">
                                @if($match->streaming_channel_name)
                                    Live stream by {{ $match->streaming_channel_name }} on YouTube
                                @else
                                    Watch this stream on YouTube
                                @endif
                            </p>
                            <p class="text-[11px] text-slate-600">
                                This is a free YouTube embed provided by the match organiser. CricWire does not host, download or monetize this stream and does not charge viewers for it.
                            </p>
                            <div>
                                <button type="button" wire:click="$toggle('showReportStreamForm')" class="text-xs text-rose-700 hover:underline">Report Stream</button>
                                @if($showReportStreamForm)
                                    <form wire:submit.prevent="reportStream" class="mt-2 flex gap-2">
                                        <input type="text" wire:model="stream_report_reason" placeholder="Reason for reporting..." class="flex-1 rounded-lg bg-slate-50 border border-slate-300 px-3 py-1.5 text-xs text-slate-900">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">Report</button>
                                    </form>
                                @endif
                            </div>
                        @else
                            <p class="text-xs text-slate-600">No live stream link added yet.</p>
                        @endif

                        @if($this->canManageStreaming)
                            <form wire:submit.prevent="saveStreamingLink" class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3">
                                <div class="text-xs font-semibold text-slate-600">
                                    {{ $match->streaming_video_id ? 'Replace YouTube Streaming Link' : 'Add YouTube Streaming Link' }}
                                </div>
                                <input type="url" wire:model="streaming_url" placeholder="https://www.youtube.com/watch?v=..." class="w-full rounded-lg bg-white border border-slate-300 px-3 py-2 text-xs text-slate-900">
                                @error('streaming_url') <span class="block text-xs text-rose-700">{{ $message }}</span> @enderror
                                <input type="text" wire:model="streaming_channel_name" placeholder="Channel name (optional)" class="w-full rounded-lg bg-white border border-slate-300 px-3 py-2 text-xs text-slate-900">
                                <label class="flex items-center gap-2 text-xs text-slate-600">
                                    <input type="checkbox" wire:model="streaming_consent">
                                    I own this stream or I have permission to share this stream.
                                </label>
                                @error('streaming_consent') <span class="block text-xs text-rose-700">{{ $message }}</span> @enderror
                                <div class="flex items-center gap-2">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold">
                                        {{ $match->streaming_video_id ? 'Replace Link' : 'Save Link' }}
                                    </button>
                                    @if($match->streaming_video_id)
                                        <button type="button" wire:click="removeStreamingLink" class="px-3 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-rose-700 text-xs font-semibold">
                                            Remove
                                        </button>
                                    @endif
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            @elseif($activeTab === 'venue')
                <div class="space-y-3 text-sm">
                    <div><span class="text-slate-600">Organised by:</span> <span class="text-slate-900">{{ $match->organizer?->name ?? $match->creator?->name ?? 'TBA' }}</span></div>
                    <div><span class="text-slate-600">Date &amp; Time:</span> <span class="text-slate-900">{{ $match->starts_at ? $match->starts_at->copy()->timezone('Asia/Kolkata')->format('D, d M Y &middot; h:i A') . ' IST' : 'TBA' }}</span></div>
                    <div><span class="text-slate-600">Ground Name:</span> <span class="text-slate-900">{{ $match->ground_name ?: 'TBA' }}</span></div>
                    <div><span class="text-slate-600">Ground Address:</span> <span class="text-slate-900">{{ $match->ground_address ?: 'TBA' }}</span></div>
                    <div><span class="text-slate-600">City &amp; State:</span> <span class="text-slate-900">{{ collect([$match->city, $match->state])->filter()->implode(', ') ?: 'TBA' }}</span></div>
                    @if($match->pitch_type)<div><span class="text-slate-600">Pitch Type:</span> <span class="text-slate-900">{{ $match->pitch_type }}</span></div>@endif
                    @if($match->ball_type)<div><span class="text-slate-600">Ball Type:</span> <span class="text-slate-900">{{ $match->ball_type }}</span></div>@endif
                    @if($match->ground_name || $match->ground_address)
                        <div class="pt-2">
                            <a
                                href="https://www.google.com/maps/search/?api=1&query={{ urlencode(collect([$match->ground_name, $match->ground_address, $match->city])->filter()->implode(', ')) }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-block px-4 py-2 rounded-lg bg-white hover:bg-slate-100 text-amber-700 text-xs font-semibold"
                            >
                                Open in Google Maps
                            </a>
                        </div>
                    @endif
                </div>
            @elseif($activeTab === 'staff')
                <div class="space-y-3 text-sm">
                    <div><span class="text-slate-600">Organiser:</span> <span class="text-slate-900">{{ $match->organizer?->name ?? $match->creator?->name ?? 'TBA' }}</span></div>
                    <div><span class="text-slate-600">Umpire 1:</span> <span class="text-slate-900">{{ $match->umpire_1 ?: 'TBA' }}</span></div>
                    <div><span class="text-slate-600">Umpire 2:</span> <span class="text-slate-900">{{ $match->umpire_2 ?: 'TBA' }}</span></div>
                    @if($match->reserve_umpire)<div><span class="text-slate-600">Reserve Umpire:</span> <span class="text-slate-900">{{ $match->reserve_umpire }}</span></div>@endif
                    <div><span class="text-slate-600">Scorer:</span> <span class="text-slate-900">{{ $match->scorer?->name ?? ($match->scorers->first()?->user?->name ?? 'To be announced') }}</span></div>
                    @if($match->sponsor_name)
                        <div><span class="text-slate-600">Sponsor:</span> <span class="text-slate-900">{{ $match->sponsor_name }}</span></div>
                    @endif
                </div>
            @elseif($activeTab === 'points' && $match->isTournament())
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-600 border-b border-slate-200">
                            <tr>
                                <th class="py-2 pr-3">Team</th>
                                <th class="py-2 px-2">P</th>
                                <th class="py-2 px-2">W</th>
                                <th class="py-2 px-2">L</th>
                                <th class="py-2 px-2">Pts</th>
                                <th class="py-2 pl-2">NRR</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800">
                            @forelse($match->tournament?->teams ?? [] as $t)
                                @php $isMatchTeam = in_array($t->id, [$match->team_a_id, $match->team_b_id], true); @endphp
                                <tr class="{{ $isMatchTeam ? 'bg-amber-500/10 text-amber-700 font-semibold' : 'text-slate-600' }}">
                                    <td class="py-2 pr-3">{{ $t->name }}</td>
                                    <td class="py-2 px-2">{{ $t->pivot->played ?? 0 }}</td>
                                    <td class="py-2 px-2">{{ $t->pivot->won ?? 0 }}</td>
                                    <td class="py-2 px-2">{{ $t->pivot->lost ?? 0 }}</td>
                                    <td class="py-2 px-2">{{ $t->pivot->points ?? 0 }}</td>
                                    <td class="py-2 pl-2">{{ number_format((float) ($t->pivot->nrr ?? 0), 3) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-4 text-center text-slate-600">No teams in points table yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </main>

    {{-- Organiser / Scorer Ball Note Modal --}}
    @if($showBallNoteModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/75 p-0 sm:p-4" wire:click.self="$set('showBallNoteModal', false)">
            <div class="w-full max-w-md max-h-[85dvh] overflow-y-auto rounded-t-2xl sm:rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">{{ $noteHasExisting ? 'Edit Ball Note' : 'Add Ball Note' }}</h3>
                    <button type="button" wire:click="$set('showBallNoteModal', false)" class="text-slate-600 hover:text-slate-900 text-sm font-bold">✕</button>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-600">
                    {{ $noteBallSummary }}
                </div>

                @if(!empty($noteQuickChips))
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($noteQuickChips as $chip)
                            <button type="button" wire:click="selectNoteChip(@js($chip))"
                                    class="rounded-full border border-slate-300 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:border-amber-400/60 hover:text-amber-700">
                                {{ $chip }}
                            </button>
                        @endforeach
                    </div>
                @endif

                <div x-data="{ len: {{ mb_strlen($noteText) }} }" x-init="$watch('$wire.noteText', v => len = (v || '').length)">
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-xs font-bold text-slate-600">Optional Note</label>
                        <span class="text-[11px] font-mono text-slate-600"><span x-text="len"></span>/120</span>
                    </div>
                    <textarea wire:model="noteText" maxlength="120" rows="2" @input="len = $event.target.value.length"
                              class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900"></textarea>
                    @error('noteText') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-between gap-2 pt-1">
                    <div>
                        @if($noteHasExisting)
                            <button type="button" wire:click="deleteBallNote" class="rounded-xl border border-rose-500/40 bg-rose-500/10 px-3 py-2 text-xs font-bold text-rose-700">Delete Note</button>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="$set('showBallNoteModal', false)" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600">Cancel</button>
                        <button type="button" wire:click="saveBallNote" class="rounded-xl bg-emerald-500 px-4 py-2 text-xs font-bold text-slate-950">Save note</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Organiser / Scorer Match Update Modal --}}
    @if($showMatchUpdateModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/75 p-0 sm:p-4" wire:click.self="$set('showMatchUpdateModal', false)">
            <div class="w-full max-w-md max-h-[85dvh] overflow-y-auto rounded-t-2xl sm:rounded-2xl border border-slate-200 bg-white p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">{{ $editingMatchUpdateId ? 'Edit Match Update' : 'Add Match Update' }}</h3>
                    <button type="button" wire:click="$set('showMatchUpdateModal', false)" class="text-slate-600 hover:text-slate-900 text-sm font-bold">✕</button>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-600 mb-1">Update Type</label>
                    <select wire:model="matchUpdateType" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                        @foreach(config('local_cricket.match_update_types', []) as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                    @error('matchUpdateType') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>

                <div x-data="{ len: {{ mb_strlen($matchUpdateMessage) }} }" x-init="$watch('$wire.matchUpdateMessage', v => len = (v || '').length)">
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-xs font-bold text-slate-600">Optional Message</label>
                        <span class="text-[11px] font-mono text-slate-600"><span x-text="len"></span>/160</span>
                    </div>
                    <textarea wire:model="matchUpdateMessage" maxlength="160" rows="2" @input="len = $event.target.value.length"
                              class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900"></textarea>
                    @error('matchUpdateMessage') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" wire:click="$set('showMatchUpdateModal', false)" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-600">Cancel</button>
                    <button type="button" wire:click="saveMatchUpdate" class="rounded-xl bg-emerald-500 px-4 py-2 text-xs font-bold text-slate-950">Save Update</button>
                </div>
            </div>
        </div>
    @endif
</div>
