@push('meta')
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta name="description" content="{{ $metaDescription }}">
@endpush

<div class="min-h-screen bg-slate-50 text-slate-900 pb-24"
     @if(in_array($match->status, [\App\Models\LocalMatch::STATUS_LIVE, \App\Models\LocalMatch::STATUS_INNINGS_BREAK, \App\Models\LocalMatch::STATUS_PENDING_CONFIRMATION], true)) wire:poll.10s @endif>
    <x-header />

    <main class="max-w-4xl mx-auto px-4 py-6 space-y-5">
        <div class="flex items-center justify-between">
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-amber-400 transition">
                &larr; Back to Local Cricket
            </a>
        </div>
        @if(session('match_success'))
            <div class="rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300 font-medium">
                {{ session('match_success') }}
            </div>
        @endif
        @if(session('match_error'))
            <div class="rounded-xl border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-sm text-rose-300 font-medium">
                {{ session('match_error') }}
            </div>
        @endif

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <div class="text-xs font-semibold uppercase tracking-wider text-amber-400">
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
                <p class="text-xs text-slate-400 mt-1">
                    {{ $match->overs ?? '-' }} Overs &middot; {{ $match->players_per_side ?? 11 }} Players Per Side
                </p>
            </div>

            <div x-data="{ copied: false }" class="flex items-center gap-2">
                <button
                    type="button"
                    @click="navigator.clipboard.writeText('{{ $canonicalUrl }}'); copied = true; setTimeout(() => copied = false, 2000)"
                    class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-300 text-xs font-semibold text-slate-200 transition"
                >
                    <span x-show="!copied">Copy Link</span>
                    <span x-show="copied" class="text-emerald-400">Copied!</span>
                </button>
                <a
                    href="https://wa.me/?text={{ urlencode(($match->teamA?->name ?? 'Team A') . ' vs ' . ($match->teamB?->name ?? 'Team B') . ' ' . $canonicalUrl) }}"
                    target="_blank"
                    rel="noopener"
                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-xs font-semibold text-slate-900 transition"
                >
                    WhatsApp
                </a>
            </div>
        </div>

        {{-- Black Score Box --}}
        <section class="bg-black border border-slate-200 rounded-2xl p-5 shadow-xl space-y-3">
            @if($match->status === \App\Models\LocalMatch::STATUS_CANCELLED)
                <div class="rounded-xl bg-rose-500/15 border border-rose-500/40 p-4">
                    <div class="text-xs font-bold uppercase tracking-wider text-rose-400">Cancelled</div>
                    <p class="text-sm text-rose-200 mt-1">{{ $match->cancellation_reason ?: 'This match has been cancelled.' }}</p>
                </div>
            @elseif($match->status === \App\Models\LocalMatch::STATUS_VENUE_PENDING)
                <div class="text-center py-3 space-y-1">
                    <div class="inline-block px-2.5 py-0.5 rounded-full bg-amber-500/20 text-amber-300 text-xs font-semibold">Venue Pending</div>
                    <p class="text-sm font-medium text-slate-900">Match accepted. Venue and time to be announced.</p>
                    @if($match->city || $match->state)
                        <p class="text-xs text-slate-400">{{ collect([$match->city, $match->state])->filter()->implode(', ') }}</p>
                    @endif
                </div>
            @elseif($match->status === \App\Models\LocalMatch::STATUS_SCHEDULED)
                @php
                    $istTime = $match->starts_at?->copy()->timezone('Asia/Kolkata');
                @endphp
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="text-xs font-semibold uppercase tracking-wider text-emerald-400">Scheduled</div>
                        <div class="text-base font-bold text-slate-900 mt-0.5">
                            {{ $istTime ? $istTime->format('D, d M Y &middot; h:i A') . ' IST' : 'Time TBA' }}
                        </div>
                        <div class="text-xs text-slate-400 mt-0.5">
                            {{ collect([$match->ground_name, $match->city, $match->state])->filter()->implode(', ') }}
                        </div>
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
                            <div class="text-[10px] uppercase tracking-wider text-slate-400">Starts In</div>
                            <div class="text-sm font-bold text-amber-400" x-text="label"></div>
                        </div>
                    @endif
                </div>
            @else
                <div class="space-y-2">
                    @php
                        $statusBadgeClass = match ($match->status) {
                            \App\Models\LocalMatch::STATUS_COMPLETED => 'bg-emerald-500/20 text-emerald-300 border-emerald-500/40',
                            \App\Models\LocalMatch::STATUS_PENDING_CONFIRMATION => 'bg-amber-500/20 text-amber-300 border-amber-500/40',
                            \App\Models\LocalMatch::STATUS_DISPUTED => 'bg-rose-500/20 text-rose-300 border-rose-500/40',
                            \App\Models\LocalMatch::STATUS_INNINGS_BREAK => 'bg-amber-500/20 text-amber-300 border-amber-500/40',
                            \App\Models\LocalMatch::STATUS_LIVE => 'bg-rose-500/20 text-rose-300 border-rose-500/40',
                            default => 'bg-slate-800 text-slate-300 border-slate-300',
                        };
                        $statusLabel = match ($match->status) {
                            \App\Models\LocalMatch::STATUS_COMPLETED => 'Completed',
                            \App\Models\LocalMatch::STATUS_PENDING_CONFIRMATION => 'Result Pending Confirmation',
                            \App\Models\LocalMatch::STATUS_DISPUTED => 'Disputed',
                            \App\Models\LocalMatch::STATUS_INNINGS_BREAK => 'Innings Break',
                            \App\Models\LocalMatch::STATUS_LIVE => 'Live',
                            default => str_replace('_', ' ', $match->status),
                        };
                    @endphp
                    <span class="inline-block rounded-full border px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider {{ $statusBadgeClass }}">
                        {{ $statusLabel }}
                    </span>

                    @if(!empty($scorecardInnings))
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                            @foreach($scorecardInnings as $inn)
                                <div class="flex items-baseline justify-between rounded-xl bg-white/90 border border-slate-200 px-3 py-2">
                                    <span class="text-xs sm:text-sm font-normal text-slate-200">{{ $inn['batting_team_name'] }}</span>
                                    <span class="text-xs sm:text-sm font-medium text-slate-900 tabular-nums">
                                        {{ $inn['total_runs'] }}/{{ $inn['wickets'] }}
                                        <span class="text-[11px] font-light text-slate-400">({{ $inn['overs_display'] }} ov)</span>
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
                        <p class="text-sm sm:text-base font-bold {{ $match->status === \App\Models\LocalMatch::STATUS_DISPUTED ? 'text-rose-300' : 'text-emerald-400' }} pt-1">{{ $computedResult }}</p>
                        @if($momScoreBox)
                            <p class="text-xs sm:text-sm font-semibold text-amber-300">
                                Man of the Match: {{ $momScoreBox['name'] }}
                            </p>
                        @endif
                        @if($match->status === \App\Models\LocalMatch::STATUS_PENDING_CONFIRMATION)
                            <div class="text-xs text-slate-400">
                                Captain A: {{ $match->captain_a_confirmed_at ? 'Confirmed' : 'Pending' }} &middot;
                                Captain B: {{ $match->captain_b_confirmed_at ? 'Confirmed' : 'Pending' }}
                            </div>
                        @elseif($match->status === \App\Models\LocalMatch::STATUS_DISPUTED && $match->dispute_reason)
                            <p class="text-xs text-rose-300">Dispute reason: {{ $match->dispute_reason }}</p>
                        @endif
                    @elseif($match->toss_status === \App\Models\LocalMatch::TOSS_COMPLETED && $match->tossWinner)
                        <p class="text-sm text-slate-200">
                            {{ $match->tossWinner->name }} won the toss and decided to {{ $match->toss_decision }} first.
                        </p>
                    @else
                        <p class="text-sm text-slate-400">Match centre ready for live scorer updates.</p>
                    @endif

                    @if($this->canConfirmOrDispute)
                        <div class="pt-2 flex flex-wrap items-center gap-2">
                            <button type="button" wire:click="confirmResult" class="px-4 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold transition">
                                Confirm Result
                            </button>
                            <button type="button" wire:click="$toggle('showDisputeForm')" class="px-4 py-2 rounded-lg bg-rose-600/20 hover:bg-rose-600/30 border border-rose-500/40 text-rose-300 text-xs font-semibold transition">
                                Dispute Result
                            </button>
                        </div>
                        @if($showDisputeForm)
                            <form wire:submit.prevent="disputeResult" class="mt-2 space-y-2 rounded-xl border border-rose-500/30 bg-white p-3">
                                <textarea wire:model="dispute_reason" rows="2" placeholder="Explain why you are disputing this result..." class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-xs text-slate-900"></textarea>
                                @error('dispute_reason') <span class="block text-xs text-rose-400">{{ $message }}</span> @enderror
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-500 text-slate-900 text-xs font-bold">Submit Dispute</button>
                            </form>
                        @endif
                    @endif
                </div>
            @endif

            {{-- Authorized Action Buttons --}}
            @if($this->canEditVenue || $this->canDirectCancel || $this->canRequestChange)
                <div class="pt-3 border-t border-slate-200 flex flex-wrap gap-2">
                    @if($this->canEditVenue)
                        <button type="button" wire:click="$toggle('showVenueForm')" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition">
                            {{ $showVenueForm ? 'Close Venue Form' : ($match->status === 'venue_pending' ? 'Setup Venue & Time' : 'Edit Venue / Time') }}
                        </button>
                        <button type="button" wire:click="$toggle('showTossForm')" class="px-3 py-1.5 rounded-lg bg-indigo-500 hover:bg-indigo-400 text-slate-900 text-xs font-bold transition">
                            {{ $showTossForm ? 'Close Toss Panel' : 'Toss & Timing' }}
                        </button>
                        <button type="button" wire:click="$toggle('showScorerPanel')" class="px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold transition">
                            {{ $showScorerPanel ? 'Close Scorer Panel' : 'Assign Scorer (' . $match->scorers->count() . '/2)' }}
                        </button>
                    @endif
                    @if(auth()->check() && $match->scorers->contains('user_id', auth()->id()))
                        <a href="{{ route('local-cricket.matches.score', $match->id) }}" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-500 text-slate-900 text-xs font-bold transition">
                            Open Scorer Panel
                        </a>
                    @endif
                    @if($this->canDirectCancel)
                        <button type="button" wire:click="$toggle('showDirectCancelForm')" class="px-3 py-1.5 rounded-lg bg-rose-600/20 hover:bg-rose-600/30 border border-rose-500/40 text-rose-300 text-xs font-semibold transition">
                            Cancel Match
                        </button>
                    @endif
                    @if($this->canRequestChange)
                        <button type="button" wire:click="$toggle('showRequestForm')" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 border border-slate-300 text-slate-200 text-xs font-semibold transition">
                            Request Reschedule / Cancel
                        </button>
                    @endif
                </div>
            @endif
        </section>

        {{-- Toss Timing & Result Panel --}}
        @if($showTossForm && $this->canEditVenue)
            <section class="bg-white border border-indigo-500/40 rounded-2xl p-5 space-y-5">
                <h2 class="text-base font-bold text-slate-900">Toss Timing &amp; Result</h2>

                <form wire:submit.prevent="saveTossTiming" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end border-b border-slate-200 pb-4">
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Toss Date</label>
                        <input type="date" wire:model="toss_date" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        @error('toss_date') <span class="text-xs text-rose-400">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Toss Time</label>
                        <input type="time" wire:model="toss_time" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        @error('toss_time') <span class="text-xs text-rose-400">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <button type="submit" class="w-full px-4 py-2 rounded-lg bg-indigo-500 hover:bg-indigo-400 text-slate-900 text-sm font-bold transition">
                            Save Toss Timing
                        </button>
                    </div>
                </form>

                <form wire:submit.prevent="saveTossResult" class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Toss Winner</label>
                        <select wire:model="toss_winner_team_id" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                            @if($match->teamA)
                                <option value="{{ $match->teamA->id }}">{{ $match->teamA->name }}</option>
                            @endif
                            @if($match->teamB)
                                <option value="{{ $match->teamB->id }}">{{ $match->teamB->name }}</option>
                            @endif
                        </select>
                        @error('toss_winner_team_id') <span class="text-xs text-rose-400">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Elected To</label>
                        <select wire:model="toss_decision" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                            <option value="bat">Bat First</option>
                            <option value="bowl">Bowl First</option>
                        </select>
                        @error('toss_decision') <span class="text-xs text-rose-400">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <button type="submit" class="w-full px-4 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-sm font-bold transition">
                            Save Toss Result
                        </button>
                    </div>
                </form>
            </section>
        @endif

        {{-- Scorer Assignment & Invite Panel --}}
        @if($showScorerPanel && $this->canEditVenue)
            <section class="bg-white border border-emerald-500/40 rounded-2xl p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Assign Match Scorers (Max 2)</h2>
                        <p class="text-xs text-slate-400">Assign yourself or invite a scorer using a secret 4-digit PIN link.</p>
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-800 text-emerald-300">
                        {{ $match->scorers->count() }} / 2 Assigned
                    </span>
                </div>

                @if($match->scorers->isNotEmpty())
                    <div class="space-y-2">
                        @foreach($match->scorers as $sc)
                            <div class="flex items-center justify-between rounded-xl bg-slate-50 border border-slate-200 px-3 py-2">
                                <div class="text-sm text-slate-900">
                                    <span class="font-semibold">{{ $sc->user?->name ?? 'Scorer #' . $sc->user_id }}</span>
                                    <span class="ml-2 text-xs uppercase px-2 py-0.5 rounded bg-slate-800 text-slate-300">{{ $sc->scorer_role }}</span>
                                </div>
                                <button type="button" wire:click="removeScorer({{ $sc->id }})" class="text-xs text-rose-400 hover:text-rose-300 font-semibold">
                                    Remove
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif

                <label class="flex items-center gap-2.5 text-sm text-slate-200 cursor-pointer select-none">
                    <input type="checkbox" wire:model="assignSelfAsScorer" wire:click="toggleSelfAsScorer" class="rounded border-slate-600 bg-slate-50 text-emerald-500 focus:ring-emerald-500">
                    <span>Assign yourself as a scorer</span>
                </label>

                <div class="pt-3 border-t border-slate-200 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                        <div>
                            <label class="block text-xs text-slate-400 mb-1">4-Digit Secret PIN (optional)</label>
                            <input type="text" maxlength="4" wire:model="scorer_invite_pin" placeholder="e.g. 4829" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900 tracking-widest">
                            @error('scorer_invite_pin') <span class="text-xs text-rose-400">{{ $message }}</span> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <button type="button" wire:click="generateScorerInvite" class="w-full sm:w-auto px-4 py-2 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-sm font-bold transition">
                                {{ $match->scorer_invite_token ? 'Update PIN / Invite Link' : 'Generate Scorer Invite Link' }}
                            </button>
                        </div>
                    </div>

                    @if($match->scorer_invite_token && $match->scorer_invite_pin)
                        @php
                            $inviteUrl = route('local-cricket.scorer-invite', ['token' => $match->scorer_invite_token]);
                            $waText = urlencode("You are invited to be a Scorer for {$match->teamA?->name} vs {$match->teamB?->name} on CricWire.\nOpen Link: {$inviteUrl}\n4-Digit Secret PIN: {$match->scorer_invite_pin}");
                        @endphp
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 space-y-2" x-data="{ copied: false }">
                            <div class="text-xs text-slate-400">
                                Invite Link: <span class="text-emerald-300 break-all">{{ $inviteUrl }}</span>
                            </div>
                            <div class="text-xs text-slate-400">
                                4-Digit Secret PIN: <span class="text-amber-300 font-bold tracking-widest text-sm">{{ $match->scorer_invite_pin }}</span>
                            </div>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <button
                                    type="button"
                                    x-on:click="navigator.clipboard.writeText(@js("Scorer Invite: {$inviteUrl} | PIN: {$match->scorer_invite_pin}")); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-900 text-xs font-semibold transition"
                                >
                                    <span x-show="!copied">Copy Link &amp; PIN</span>
                                    <span x-show="copied" class="text-emerald-400">Copied!</span>
                                </button>
                                <a
                                    href="https://wa.me/?text={{ $waText }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="px-3 py-1.5 rounded-lg bg-green-600 hover:bg-green-500 text-slate-900 text-xs font-semibold transition"
                                >
                                    Share on WhatsApp
                                </a>
                            </div>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- Venue Setup Form --}}
        @if($showVenueForm && $this->canEditVenue)
            <section class="bg-white border border-amber-500/40 rounded-2xl p-5 space-y-4">
                <h2 class="text-base font-bold text-slate-900">Venue &amp; Match Setup</h2>
                <form wire:submit.prevent="saveVenue" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Match Date (IST) *</label>
                        <input type="date" wire:model="venue_date" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        @error('venue_date') <span class="text-xs text-rose-400">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Start Time (IST) *</label>
                        <input type="time" wire:model="venue_time" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        @error('venue_time') <span class="text-xs text-rose-400">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-slate-400 mb-1">Ground Name *</label>
                        <input type="text" wire:model="ground_name" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        @error('ground_name') <span class="text-xs text-rose-400">{{ $message }}</span> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs text-slate-400 mb-1">Ground Address *</label>
                        <textarea wire:model="ground_address" rows="2" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900"></textarea>
                        @error('ground_address') <span class="text-xs text-rose-400">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">State *</label>
                        <select wire:model.live="venue_state" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                            <option value="">Select State</option>
                            @foreach($states as $st)
                                <option value="{{ $st }}">{{ $st }}</option>
                            @endforeach
                        </select>
                        @error('venue_state') <span class="text-xs text-rose-400">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">City / District *</label>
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
                        @error('venue_city') <span class="text-xs text-rose-400">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Pitch Type</label>
                        <input type="text" wire:model="pitch_type" placeholder="e.g. Turf, Matting, Cement" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Ball Type</label>
                        <input type="text" wire:model="ball_type" placeholder="e.g. Leather, Tennis" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Umpire 1</label>
                        <input type="text" wire:model="umpire_1" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Umpire 2</label>
                        <input type="text" wire:model="umpire_2" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-400 mb-1">Reserve Umpire</label>
                        <input type="text" wire:model="reserve_umpire" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                    </div>
                    @if($match->isChallenge())
                        <div>
                            <label class="block text-xs text-slate-400 mb-1">Sponsor Name (Optional)</label>
                            <input type="text" wire:model="sponsor_name" class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        </div>
                    @endif
                    <div class="sm:col-span-2 flex justify-end gap-2">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-bold transition">
                            Save Venue &amp; Schedule
                        </button>
                    </div>
                </form>
            </section>
        @endif

        {{-- Direct Cancel Form --}}
        @if($showDirectCancelForm && $this->canDirectCancel)
            <section class="bg-white border border-rose-500/40 rounded-2xl p-5 space-y-3">
                <h2 class="text-sm font-bold text-rose-300">Cancel Match</h2>
                <form wire:submit.prevent="directCancel" class="space-y-3">
                    <textarea wire:model="direct_cancel_reason" rows="2" placeholder="Reason for cancellation..." class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900"></textarea>
                    @error('direct_cancel_reason') <span class="text-xs text-rose-400">{{ $message }}</span> @enderror
                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-500 text-slate-900 text-xs font-bold">Confirm Cancellation</button>
                    </div>
                </form>
            </section>
        @endif

        {{-- Request Reschedule / Cancel Form --}}
        @if($showRequestForm && $this->canRequestChange)
            <section class="bg-white border border-slate-300 rounded-2xl p-5 space-y-3">
                <h2 class="text-sm font-bold text-slate-900">Request Reschedule or Cancellation</h2>
                <form wire:submit.prevent="submitChangeRequest" class="space-y-3">
                    <div class="flex gap-4 text-sm">
                        <label class="flex items-center gap-2"><input type="radio" wire:model.live="request_type" value="reschedule"> Reschedule</label>
                        <label class="flex items-center gap-2"><input type="radio" wire:model.live="request_type" value="cancel"> Cancel</label>
                    </div>
                    @if($request_type === 'reschedule')
                        <div class="grid grid-cols-2 gap-3">
                            <input type="date" wire:model="request_proposed_date" class="rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                            <input type="time" wire:model="request_proposed_time" class="rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900">
                        </div>
                    @endif
                    <textarea wire:model="request_reason" rows="2" placeholder="Reason..." class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-sm text-slate-900"></textarea>
                    @error('request_reason') <span class="text-xs text-rose-400">{{ $message }}</span> @enderror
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
                    class="whitespace-nowrap px-4 py-2 rounded-t-xl text-xs font-bold transition {{ $activeTab === $key ? 'bg-white text-amber-400 border-b-2 border-amber-400' : 'text-slate-400 hover:text-slate-900' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
            @if($match->isTournament())
                <button
                    type="button"
                    wire:click="setTab('points')"
                    class="whitespace-nowrap px-4 py-2 rounded-t-xl text-xs font-bold transition {{ $activeTab === 'points' ? 'bg-white text-amber-400 border-b-2 border-amber-400' : 'text-slate-400 hover:text-slate-900' }}"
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
                                <button type="button" wire:click="openMatchUpdateModal()" class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-1.5 text-xs font-bold text-amber-300 hover:bg-amber-500/20">
                                    + Match Update
                                </button>
                            @endif
                            <button type="button" wire:click="setTab('commentary')" class="text-xs font-semibold text-amber-400 hover:text-amber-300">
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
                        <p class="text-sm text-slate-400 text-center py-6">No ball-by-ball commentary yet.</p>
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
                                        class="rounded-full px-3 py-1 text-xs font-bold transition {{ $commentaryFilter === $filterKey ? 'bg-amber-500 text-slate-950' : 'border border-slate-300 bg-slate-50 text-slate-300 hover:text-slate-900' }}">
                                    {{ $filterLabel }}
                                </button>
                            @endforeach
                        </div>

                        @if($this->canManageNotes)
                            <button type="button" wire:click="openMatchUpdateModal()" class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-1.5 text-xs font-bold text-amber-300 hover:bg-amber-500/20">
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
                                                <span class="text-xs font-bold uppercase tracking-wider text-emerald-400">1st Innings Complete &mdash; Overview</span>
                                                @if(!empty($inn2Overview['target_runs']))
                                                    <span class="text-xs font-bold text-amber-300">Target: {{ $inn2Overview['target_runs'] }} runs</span>
                                                @endif
                                            </div>
                                            <div class="flex items-baseline justify-between gap-2">
                                                <span class="text-sm font-bold text-slate-900">{{ $inn1Overview['batting_team_name'] }}</span>
                                                <span class="text-base font-black text-slate-900 tabular-nums">
                                                    {{ $inn1Overview['total_runs'] }}/{{ $inn1Overview['wickets'] }}
                                                    <span class="text-xs font-normal text-slate-400">({{ $inn1Overview['overs_display'] }} ov)</span>
                                                </span>
                                            </div>
                                            @if(!empty($inn2Overview))
                                                <p class="text-xs text-slate-300 pt-1 border-t border-white/10">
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
                        <p class="text-sm text-slate-400 text-center py-6">No commentary entries match this filter.</p>
                    @endif
                </div>
            @elseif($activeTab === 'scorecard')
                @if(!empty($scorecardInnings))
                    <div class="space-y-6">
                        @if(in_array($match->status, [\App\Models\LocalMatch::STATUS_COMPLETED, \App\Models\LocalMatch::STATUS_PENDING_CONFIRMATION, \App\Models\LocalMatch::STATUS_DISPUTED], true) && $match->result_text)
                            <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-2.5 text-sm font-bold text-emerald-300">
                                {{ $match->result_text }}
                            </div>
                        @elseif($match->toss_status === \App\Models\LocalMatch::TOSS_COMPLETED && $match->tossWinner)
                            <p class="text-xs text-amber-300 font-medium">
                                {{ $match->tossWinner->name }} won the toss and decided to {{ $match->toss_decision }} first.
                            </p>
                        @endif

                        @foreach($scorecardInnings as $inn)
                            <div class="rounded-xl border border-slate-200 bg-slate-100/80 overflow-hidden">
                                <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-800/60 px-3.5 py-2.5 border-b border-slate-200">
                                    <div>
                                        <span class="text-xs sm:text-sm font-medium text-slate-900">{{ $inn['batting_team_name'] }}</span>
                                        <span class="ml-2 text-[11px] font-light text-slate-400">{{ $inn['innings_number'] === 1 ? '1st Innings' : '2nd Innings' }}</span>
                                        @if($inn['target_runs'] !== null)
                                            <span class="ml-2 text-[11px] font-normal text-amber-300">Target: {{ $inn['target_runs'] }}</span>
                                        @endif
                                    </div>
                                    <div class="text-xs sm:text-sm font-medium text-slate-900 tabular-nums">
                                        {{ $inn['total_runs'] }}/{{ $inn['wickets'] }}
                                        <span class="text-[11px] font-light text-slate-400">({{ $inn['overs_display'] }} ov)</span>
                                    </div>
                                </div>

                                {{-- Batting Card --}}
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-[11px] sm:text-xs font-normal">
                                        <thead class="text-slate-400 border-b border-slate-200 bg-white/50">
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
                                                                <span title="Verified Player" class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-emerald-500/20 text-emerald-400 shrink-0">
                                                                    <svg class="w-2.5 h-2.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                                                </span>
                                                            @endif
                                                        </span>
                                                    </td>
                                                    <td class="py-1.5 px-2 font-light text-slate-400">{{ $bat['dismissal'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-medium text-slate-900 tabular-nums">{{ $bat['runs'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-light text-slate-300 tabular-nums">{{ $bat['balls'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-light text-slate-300 tabular-nums">{{ $bat['fours'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-light text-slate-300 tabular-nums">{{ $bat['sixes'] }}</td>
                                                    <td class="py-1.5 px-3 text-right font-light text-slate-300 tabular-nums">{{ $bat['strike_rate'] }}</td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="7" class="py-3 px-3 text-center text-slate-500">No batting records yet.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                {{-- Extras & Total --}}
                                <div class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2 border-t border-slate-200 bg-white/40 text-[11px] sm:text-xs font-normal">
                                    <div class="text-slate-300">
                                        <span class="font-medium text-slate-200">Extras:</span>
                                        {{ $inn['extras']['total'] }}
                                        <span class="font-light text-slate-400">(wd {{ $inn['extras']['wides'] }}, nb {{ $inn['extras']['noballs'] }}, b {{ $inn['extras']['byes'] }}, lb {{ $inn['extras']['legbyes'] }})</span>
                                    </div>
                                    <div class="font-medium text-slate-900 tabular-nums">
                                        Total: {{ $inn['total_runs'] }}/{{ $inn['wickets'] }} ({{ $inn['overs_display'] }} Overs)
                                    </div>
                                </div>

                                {{-- Fall of Wickets --}}
                                @if(!empty($inn['fall_of_wickets']))
                                    <div class="px-3.5 py-2 border-t border-slate-200 text-[11px] sm:text-xs font-light text-slate-300">
                                        <span class="font-medium text-slate-200">Fall of Wickets:</span>
                                        <span class="text-slate-400">
                                            @foreach($inn['fall_of_wickets'] as $fow)
                                                {{ $fow['score'] }} ({{ $fow['batter_name'] }}, {{ $fow['over'] }} ov)@if(!$loop->last), @endif
                                            @endforeach
                                        </span>
                                    </div>
                                @endif

                                {{-- Yet to Bat --}}
                                @if(!empty($inn['yet_to_bat']))
                                    <div class="px-3.5 py-2 border-t border-slate-200 text-[11px] sm:text-xs font-light text-slate-300">
                                        <span class="font-medium text-slate-200">Yet to bat:</span>
                                        <span class="text-slate-400">{{ implode(', ', $inn['yet_to_bat']) }}</span>
                                    </div>
                                @endif

                                {{-- Bowling Card --}}
                                <div class="overflow-x-auto border-t border-slate-200">
                                    <table class="w-full text-left text-[11px] sm:text-xs font-normal">
                                        <thead class="text-slate-400 border-b border-slate-200 bg-white/50">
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
                                                                <span title="Verified Player" class="inline-flex items-center justify-center w-3.5 h-3.5 rounded-full bg-emerald-500/20 text-emerald-400 shrink-0">
                                                                    <svg class="w-2.5 h-2.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                                                </span>
                                                            @endif
                                                        </span>
                                                    </td>
                                                    <td class="py-1.5 px-2 text-right font-light text-slate-300 tabular-nums">{{ $bowl['overs'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-light text-slate-300 tabular-nums">{{ $bowl['maidens'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-light text-slate-300 tabular-nums">{{ $bowl['runs'] }}</td>
                                                    <td class="py-1.5 px-2 text-right font-medium text-amber-300 tabular-nums">{{ $bowl['wickets'] }}</td>
                                                    <td class="py-1.5 px-3 text-right font-light text-slate-300 tabular-nums">{{ $bowl['economy'] }}</td>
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
                            <p class="text-sm text-amber-300 font-medium">
                                {{ $match->tossWinner->name }} won the toss and decided to {{ $match->toss_decision }} first.
                            </p>
                        @endif
                        <p class="text-sm text-slate-400">Match not started yet.</p>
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
                                    <div class="text-xs font-semibold uppercase tracking-wider text-emerald-400 mb-2">Playing Squad ({{ $side['data']['playing']->count() }})</div>
                                    <div class="space-y-2">
                                        @foreach($side['data']['playing'] as $member)
                                            @include('livewire.pages.partials.local-match-player-row', ['member' => $member, 'team' => $side['team']])
                                        @endforeach
                                    </div>
                                </div>
                                @if($side['data']['bench']->isNotEmpty())
                                    <div>
                                        <div class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Bench / Rest of Squad ({{ $side['data']['bench']->count() }})</div>
                                        <div class="space-y-2">
                                            @foreach($side['data']['bench'] as $member)
                                                @include('livewire.pages.partials.local-match-player-row', ['member' => $member, 'team' => $side['team']])
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @else
                                <div class="text-xs text-amber-300 mb-2">Playing squad to be announced.</div>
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
                        <div class="text-xs uppercase tracking-wider text-slate-400">Toss</div>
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
                            <div class="text-xs uppercase tracking-wider text-slate-400">Man of the Match</div>
                            <p class="text-sm font-semibold text-amber-300 mt-1 inline-flex items-center gap-1.5">
                                <span>{{ $momDisplay['name'] }}</span>
                                @if(!empty($momDisplay['is_verified']))
                                    <span title="Verified Player" class="inline-flex items-center justify-center w-4 h-4 rounded-full bg-emerald-500/20 text-emerald-400 shrink-0">
                                        <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                    </span>
                                @endif
                            </p>
                        </div>
                    @endif

                    @if($this->canUpdateManOfMatch)
                        <form wire:submit.prevent="saveManOfMatch" class="flex flex-wrap items-end gap-2 pt-2 border-t border-slate-200">
                            <div>
                                <label class="block text-xs text-slate-400 mb-1">Update Man of the Match</label>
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
                                @error('man_of_match_member_id') <span class="block text-xs text-rose-400">{{ $message }}</span> @enderror
                                @if($momUsedLegacyFallback)
                                    <span class="block text-[11px] text-slate-400 mt-1">Showing players from match scorecard (no locked Playing Squad found).</span>
                                @elseif($momMissingLockedSquad && collect($momSquadGroups)->every(fn ($g) => empty($g['players'])))
                                    <span class="block text-[11px] text-amber-300/80 mt-1">Playing Squad is not locked yet for this match.</span>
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
                                <button type="button" wire:click="$set('showStreamPlayer', true)" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-500 text-slate-900 text-xs font-bold transition">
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
                            <p class="text-xs text-slate-300">
                                @if($match->streaming_channel_name)
                                    Live stream by {{ $match->streaming_channel_name }} on YouTube
                                @else
                                    Watch this stream on YouTube
                                @endif
                            </p>
                            <p class="text-[11px] text-slate-400">
                                This is a free YouTube embed provided by the match organiser. CricWire does not host, download or monetize this stream and does not charge viewers for it.
                            </p>
                            <div>
                                <button type="button" wire:click="$toggle('showReportStreamForm')" class="text-xs text-rose-400 hover:underline">Report Stream</button>
                                @if($showReportStreamForm)
                                    <form wire:submit.prevent="reportStream" class="mt-2 flex gap-2">
                                        <input type="text" wire:model="stream_report_reason" placeholder="Reason for reporting..." class="flex-1 rounded-lg bg-slate-50 border border-slate-300 px-3 py-1.5 text-xs text-slate-900">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 text-slate-900 text-xs font-bold">Report</button>
                                    </form>
                                @endif
                            </div>
                        @else
                            <p class="text-xs text-slate-400">No live stream link added yet.</p>
                        @endif

                        @if($this->canManageStreaming)
                            <form wire:submit.prevent="saveStreamingLink" class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3">
                                <div class="text-xs font-semibold text-slate-300">
                                    {{ $match->streaming_video_id ? 'Replace YouTube Streaming Link' : 'Add YouTube Streaming Link' }}
                                </div>
                                <input type="url" wire:model="streaming_url" placeholder="https://www.youtube.com/watch?v=..." class="w-full rounded-lg bg-white border border-slate-300 px-3 py-2 text-xs text-slate-900">
                                @error('streaming_url') <span class="block text-xs text-rose-400">{{ $message }}</span> @enderror
                                <input type="text" wire:model="streaming_channel_name" placeholder="Channel name (optional)" class="w-full rounded-lg bg-white border border-slate-300 px-3 py-2 text-xs text-slate-900">
                                <label class="flex items-center gap-2 text-xs text-slate-300">
                                    <input type="checkbox" wire:model="streaming_consent">
                                    I own this stream or I have permission to share this stream.
                                </label>
                                @error('streaming_consent') <span class="block text-xs text-rose-400">{{ $message }}</span> @enderror
                                <div class="flex items-center gap-2">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold">
                                        {{ $match->streaming_video_id ? 'Replace Link' : 'Save Link' }}
                                    </button>
                                    @if($match->streaming_video_id)
                                        <button type="button" wire:click="removeStreamingLink" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-rose-300 text-xs font-semibold">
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
                    <div><span class="text-slate-400">Organised by:</span> <span class="text-slate-900">{{ $match->organizer?->name ?? $match->creator?->name ?? 'TBA' }}</span></div>
                    <div><span class="text-slate-400">Date &amp; Time:</span> <span class="text-slate-900">{{ $match->starts_at ? $match->starts_at->copy()->timezone('Asia/Kolkata')->format('D, d M Y &middot; h:i A') . ' IST' : 'TBA' }}</span></div>
                    <div><span class="text-slate-400">Ground Name:</span> <span class="text-slate-900">{{ $match->ground_name ?: 'TBA' }}</span></div>
                    <div><span class="text-slate-400">Ground Address:</span> <span class="text-slate-900">{{ $match->ground_address ?: 'TBA' }}</span></div>
                    <div><span class="text-slate-400">City &amp; State:</span> <span class="text-slate-900">{{ collect([$match->city, $match->state])->filter()->implode(', ') ?: 'TBA' }}</span></div>
                    @if($match->pitch_type)<div><span class="text-slate-400">Pitch Type:</span> <span class="text-slate-900">{{ $match->pitch_type }}</span></div>@endif
                    @if($match->ball_type)<div><span class="text-slate-400">Ball Type:</span> <span class="text-slate-900">{{ $match->ball_type }}</span></div>@endif
                    @if($match->ground_name || $match->ground_address)
                        <div class="pt-2">
                            <a
                                href="https://www.google.com/maps/search/?api=1&query={{ urlencode(collect([$match->ground_name, $match->ground_address, $match->city])->filter()->implode(', ')) }}"
                                target="_blank"
                                rel="noopener"
                                class="inline-block px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-700 text-amber-400 text-xs font-semibold"
                            >
                                Open in Google Maps
                            </a>
                        </div>
                    @endif
                </div>
            @elseif($activeTab === 'staff')
                <div class="space-y-3 text-sm">
                    <div><span class="text-slate-400">Organiser:</span> <span class="text-slate-900">{{ $match->organizer?->name ?? $match->creator?->name ?? 'TBA' }}</span></div>
                    <div><span class="text-slate-400">Umpire 1:</span> <span class="text-slate-900">{{ $match->umpire_1 ?: 'TBA' }}</span></div>
                    <div><span class="text-slate-400">Umpire 2:</span> <span class="text-slate-900">{{ $match->umpire_2 ?: 'TBA' }}</span></div>
                    @if($match->reserve_umpire)<div><span class="text-slate-400">Reserve Umpire:</span> <span class="text-slate-900">{{ $match->reserve_umpire }}</span></div>@endif
                    <div><span class="text-slate-400">Scorer:</span> <span class="text-slate-900">{{ $match->scorer?->name ?? ($match->scorers->first()?->user?->name ?? 'To be announced') }}</span></div>
                    @if($match->sponsor_name)
                        <div><span class="text-slate-400">Sponsor:</span> <span class="text-slate-900">{{ $match->sponsor_name }}</span></div>
                    @endif
                </div>
            @elseif($activeTab === 'points' && $match->isTournament())
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="text-slate-400 border-b border-slate-200">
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
                                <tr class="{{ $isMatchTeam ? 'bg-amber-500/10 text-amber-300 font-semibold' : 'text-slate-300' }}">
                                    <td class="py-2 pr-3">{{ $t->name }}</td>
                                    <td class="py-2 px-2">{{ $t->pivot->played ?? 0 }}</td>
                                    <td class="py-2 px-2">{{ $t->pivot->won ?? 0 }}</td>
                                    <td class="py-2 px-2">{{ $t->pivot->lost ?? 0 }}</td>
                                    <td class="py-2 px-2">{{ $t->pivot->points ?? 0 }}</td>
                                    <td class="py-2 pl-2">{{ number_format((float) ($t->pivot->nrr ?? 0), 3) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="py-4 text-center text-slate-400">No teams in points table yet.</td></tr>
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
                    <button type="button" wire:click="$set('showBallNoteModal', false)" class="text-slate-400 hover:text-slate-900 text-sm font-bold">✕</button>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-300">
                    {{ $noteBallSummary }}
                </div>

                @if(!empty($noteQuickChips))
                    <div class="flex flex-wrap gap-1.5">
                        @foreach($noteQuickChips as $chip)
                            <button type="button" wire:click="selectNoteChip(@js($chip))"
                                    class="rounded-full border border-slate-300 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-200 hover:border-amber-400/60 hover:text-amber-300">
                                {{ $chip }}
                            </button>
                        @endforeach
                    </div>
                @endif

                <div x-data="{ len: {{ mb_strlen($noteText) }} }" x-init="$watch('$wire.noteText', v => len = (v || '').length)">
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-xs font-bold text-slate-400">Optional Note</label>
                        <span class="text-[11px] font-mono text-slate-400"><span x-text="len"></span>/120</span>
                    </div>
                    <textarea wire:model="noteText" maxlength="120" rows="2" @input="len = $event.target.value.length"
                              class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900"></textarea>
                    @error('noteText') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="flex items-center justify-between gap-2 pt-1">
                    <div>
                        @if($noteHasExisting)
                            <button type="button" wire:click="deleteBallNote" class="rounded-xl border border-rose-500/40 bg-rose-500/10 px-3 py-2 text-xs font-bold text-rose-300">Delete Note</button>
                        @endif
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="$set('showBallNoteModal', false)" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-300">Cancel</button>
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
                    <button type="button" wire:click="$set('showMatchUpdateModal', false)" class="text-slate-400 hover:text-slate-900 text-sm font-bold">✕</button>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-400 mb-1">Update Type</label>
                    <select wire:model="matchUpdateType" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900">
                        @foreach(config('local_cricket.match_update_types', []) as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                        @endforeach
                    </select>
                    @error('matchUpdateType') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div x-data="{ len: {{ mb_strlen($matchUpdateMessage) }} }" x-init="$watch('$wire.matchUpdateMessage', v => len = (v || '').length)">
                    <div class="flex items-center justify-between mb-1">
                        <label class="text-xs font-bold text-slate-400">Optional Message</label>
                        <span class="text-[11px] font-mono text-slate-400"><span x-text="len"></span>/160</span>
                    </div>
                    <textarea wire:model="matchUpdateMessage" maxlength="160" rows="2" @input="len = $event.target.value.length"
                              class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-sm text-slate-900"></textarea>
                    @error('matchUpdateMessage') <p class="mt-1 text-xs text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" wire:click="$set('showMatchUpdateModal', false)" class="rounded-xl border border-slate-300 px-4 py-2 text-xs font-bold text-slate-300">Cancel</button>
                    <button type="button" wire:click="saveMatchUpdate" class="rounded-xl bg-emerald-500 px-4 py-2 text-xs font-bold text-slate-950">Save Update</button>
                </div>
            </div>
        </div>
    @endif
</div>
