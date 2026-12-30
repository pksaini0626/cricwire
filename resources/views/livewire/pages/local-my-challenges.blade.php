<div class="min-h-screen bg-slate-50 text-slate-900 pb-24">
    <x-header />
    <main class="mx-auto max-w-5xl px-4 py-5 sm:px-6 lg:px-8 space-y-5">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-emerald-700 mb-1">
                    ← Local Cricket
                </a>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">Challenges</h1>
                <p class="text-xs sm:text-sm text-slate-600">
                    Accept incoming requests, track sent challenges, and manage open matches.
                </p>
            </div>
            <div class="grid grid-cols-2 sm:flex gap-2">
                <a href="{{ route('local-cricket.challenges.open') }}"
                   class="inline-flex items-center justify-center min-h-[42px] rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs sm:text-sm font-bold text-slate-700 hover:bg-slate-50 transition">
                    Browse Open
                </a>
                <a href="{{ route('local-cricket.challenges.create') }}"
                   class="inline-flex items-center justify-center min-h-[42px] rounded-xl bg-emerald-600 px-4 py-2 text-xs sm:text-sm font-bold text-white hover:bg-emerald-700 shadow-sm transition">
                    + New Challenge
                </a>
            </div>
        </div>

        @if (session('challenge_status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs sm:text-sm font-semibold text-emerald-800">
                {{ session('challenge_status') }}
            </div>
        @endif

        @if (session('challenge_error'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs sm:text-sm font-semibold text-rose-800">
                {{ session('challenge_error') }}
            </div>
        @endif

        @error('status')
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs sm:text-sm font-semibold text-rose-800">{{ $message }}</div>
        @enderror
        @error('auth')
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs sm:text-sm font-semibold text-rose-800">{{ $message }}</div>
        @enderror
        @error('opponent_team_id')
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs sm:text-sm font-semibold text-rose-800">{{ $message }}</div>
        @enderror
        @error('challenger_team_id')
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs sm:text-sm font-semibold text-rose-800">{{ $message }}</div>
        @enderror

        {{-- Tabs --}}
        <div class="flex gap-1.5 overflow-x-auto pb-1 -mx-4 px-4 sm:mx-0 sm:px-0">
            @php
                $tabs = [
                    'inbox' => ['label' => 'Requests', 'count' => $inboxChallenges->count()],
                    'accepted' => ['label' => 'Accepted', 'count' => $acceptedChallenges->count()],
                    'sent' => ['label' => 'Sent', 'count' => $sentChallenges->count()],
                    'open_matches' => ['label' => 'My Open', 'count' => $myOpenMatches->count()],
                    'history' => ['label' => 'History', 'count' => $historyChallenges->count()],
                ];
            @endphp
            @foreach ($tabs as $key => $info)
                <button type="button" wire:click="setTab('{{ $key }}')"
                        class="shrink-0 inline-flex items-center gap-1.5 min-h-[40px] whitespace-nowrap rounded-xl px-3.5 py-2 text-xs sm:text-sm font-bold border transition {{ $tab === $key ? 'bg-emerald-600 border-emerald-600 text-white shadow-sm' : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                    {{ $info['label'] }}
                    <span class="rounded-full px-1.5 py-0.5 text-[11px] font-bold tabular-nums {{ $tab === $key ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                        {{ $info['count'] }}
                    </span>
                </button>
            @endforeach
        </div>

    {{-- Cancel Modal --}}
    @if ($cancellingChallengeId)
        <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 p-4 dark:border-amber-700 dark:bg-amber-950/40">
            <h3 class="text-sm font-semibold text-amber-900 dark:text-amber-200">Cancel Challenge</h3>
            <p class="mt-1 text-xs text-amber-800 dark:text-amber-300">Add a short reason (required if the match is already accepted).</p>
            <input type="text" wire:model="cancelReason" placeholder="Reason for cancelling..."
                   class="mt-2 w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-500">
            <div class="mt-3 flex gap-2">
                <button type="button" wire:click="confirmCancel"
                        class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700">
                    Confirm Cancel
                </button>
                <button type="button" wire:click="$set('cancellingChallengeId', null)"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700">
                    Keep Challenge
                </button>
            </div>
        </div>
    @endif

    {{-- Open Match Cancel Confirmation Modal --}}
    @if ($cancellingOpenMatchId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-5 shadow-xl space-y-3.5">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Cancel Open Match?</h3>
                    <p class="mt-1 text-xs text-slate-600">
                        This will close the Open Match and notify any teams that have already challenged you.
                    </p>
                </div>
                <input type="text" wire:model="openMatchCancelReason" placeholder="Optional reason..."
                       class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2 text-xs text-slate-900 placeholder:text-slate-400">
                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                    <button type="button" wire:click="closeCancelOpenMatchModal"
                            class="w-full sm:w-auto rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700">
                        Keep Open Match
                    </button>
                    <button type="button" wire:click="confirmCancelOpenMatch"
                            class="w-full sm:w-auto rounded-xl bg-rose-600 px-4 py-2 text-xs font-black uppercase tracking-wide text-white hover:bg-rose-700">
                        Confirm Cancel
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Tab Content --}}
    @if ($tab === 'open_matches')
        @if ($myOpenMatches->isEmpty())
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center space-y-3 shadow-sm">
                <p class="text-base font-extrabold text-slate-900">No Open Matches yet</p>
                <p class="text-xs text-slate-600">Create an Open Match for your team and share the link to get opponents.</p>
                <a href="{{ route('local-cricket.matches.create') }}"
                   class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-5 py-2.5 text-xs font-black uppercase tracking-wide text-white hover:bg-emerald-500 shadow-sm">
                    Create Open Match
                </a>
            </div>
        @else
            <div class="space-y-3.5 pb-16">
                @foreach ($myOpenMatches as $om)
                    @php
                        $isExpired = $om->status === \App\Models\TeamChallenge::STATUS_EXPIRED
                            || ($om->status === \App\Models\TeamChallenge::STATUS_OPEN && $om->isExpired());
                        $isLive = $om->status === \App\Models\TeamChallenge::STATUS_OPEN && ! $isExpired;
                        $pendingCount = (int) ($om->pending_interest_count ?? 0);
                        $hasChallenges = $isLive && $pendingCount > 0;
                        $isAccepted = $om->status === \App\Models\TeamChallenge::STATUS_ACCEPTED;
                        $isCancelled = $om->status === \App\Models\TeamChallenge::STATUS_CANCELLED;

                        $statusLabel = match (true) {
                            $hasChallenges => 'Challenge Received',
                            $isLive => 'Live',
                            $isAccepted => 'Accepted',
                            $isExpired => 'Expired',
                            $isCancelled => 'Cancelled',
                            default => $om->statusLabel(),
                        };

                        $badgeClass = match (true) {
                            $hasChallenges => 'bg-amber-100 text-amber-800 border-amber-300',
                            $isLive => 'bg-emerald-100 text-emerald-800 border-emerald-300',
                            $isAccepted => 'bg-sky-100 text-sky-800 border-sky-300',
                            $isExpired => 'bg-slate-200 text-slate-700 border-slate-300',
                            $isCancelled => 'bg-rose-100 text-rose-800 border-rose-300',
                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                        };

                        $acceptedMatch = $isAccepted ? ($openMatchLocalMatches[$om->id] ?? null) : null;
                        $shareUrl = $om->shareUrl();
                        $whatsappUrl = $om->whatsappShareUrl();
                    @endphp

                    <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm space-y-3" x-data="{ copied: false }">
                        {{-- Header: Team Logo + Name + Status Badge --}}
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                @if ($om->challengerTeam?->logo_path)
                                    <img src="{{ asset('storage/' . $om->challengerTeam->logo_path) }}"
                                         alt="{{ $om->challengerTeam->name }}"
                                         class="w-11 h-11 rounded-xl object-cover border border-slate-200 bg-slate-50 shrink-0">
                                @else
                                    <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-800 font-extrabold text-xs flex items-center justify-center shrink-0">
                                        {{ strtoupper(mb_substr(trim($om->challengerTeam?->name ?? 'TM'), 0, 2)) }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ $om->openMatchCode() }}</div>
                                    <h3 class="text-sm sm:text-base font-extrabold text-slate-900 truncate">
                                        {{ $om->challengerTeam?->name ?? 'Team' }}
                                        @if ($isAccepted && $om->opponentTeam)
                                            <span class="font-normal text-slate-500">vs</span> {{ $om->opponentTeam->name }}
                                        @endif
                                    </h3>
                                </div>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $badgeClass }}">
                                    {{ $statusLabel }}
                                    @if ($hasChallenges)
                                        <span class="rounded-full bg-amber-600 px-1.5 py-0.2 text-[10px] font-black text-white">{{ $pendingCount }}</span>
                                    @endif
                                </span>
                            </div>
                        </div>

                        {{-- Expiry Line --}}
                        @if ($isLive && $om->expires_at)
                            <div class="text-[11px] font-semibold text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-2.5 py-1.5 inline-block">
                                Live till {{ $om->expires_at->format('d M, h:i A') }}
                            </div>
                        @endif

                        {{-- Details Grid --}}
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 rounded-xl bg-slate-50 border border-slate-200 p-3 text-xs">
                            <div>
                                <div class="text-slate-500">Date &amp; Time</div>
                                <div class="font-bold text-slate-900">
                                    {{ $om->match_date?->format('d M Y') }},
                                    {{ $om->start_time ? \Carbon\Carbon::parse($om->start_time)->format('h:i A') : '' }}
                                </div>
                            </div>
                            <div>
                                <div class="text-slate-500">Ground &amp; City</div>
                                <div class="font-bold text-slate-900 truncate">{{ $om->ground_name ?: 'TBD' }}, {{ $om->target_district }}</div>
                            </div>
                            <div>
                                <div class="text-slate-500">Format</div>
                                <div class="font-bold text-slate-900">
                                    {{ ucfirst($om->ball_type) }} • {{ $om->overs }} Ov • {{ $om->players_per_side }}v{{ $om->players_per_side }}
                                </div>
                            </div>
                            @if (filled($om->match_fee) || filled($om->prize))
                                <div>
                                    @if (filled($om->match_fee))
                                        <div class="text-slate-500">Fee: <span class="font-bold text-slate-900">{{ $om->match_fee }}</span></div>
                                    @endif
                                    @if (filled($om->prize))
                                        <div class="text-slate-500">Prize: <span class="font-bold text-slate-900">{{ $om->prize }}</span></div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        {{-- Actions by Status --}}
                        <div class="flex flex-wrap gap-2 pt-1">
                            @if ($hasChallenges)
                                <a href="{{ $shareUrl }}"
                                   class="rounded-xl bg-amber-500 hover:bg-amber-400 px-3.5 py-2 text-xs font-black uppercase tracking-wide text-slate-950">
                                    View Challenges ({{ $pendingCount }})
                                </a>
                                <button type="button"
                                        @click="navigator.clipboard.writeText('{{ $shareUrl }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                        class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                    <span x-show="!copied">Copy Link</span>
                                    <span x-show="copied" x-cloak class="text-emerald-700">✓ Copied</span>
                                </button>
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
                                   class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-3 py-2 text-xs font-bold text-white">
                                    WhatsApp Share
                                </a>
                                <a href="{{ route('local-cricket.matches.create', ['create_again' => $om->id]) }}"
                                   class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                    Create Again
                                </a>
                                <button type="button" wire:click="startCancelOpenMatch({{ $om->id }})"
                                        class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100">
                                    Cancel
                                </button>
                            @elseif ($isLive)
                                <a href="{{ $shareUrl }}"
                                   class="rounded-xl bg-slate-900 hover:bg-slate-800 px-3.5 py-2 text-xs font-bold text-white">
                                    View Public Page
                                </a>
                                <button type="button"
                                        @click="navigator.clipboard.writeText('{{ $shareUrl }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                        class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                    <span x-show="!copied">Copy Link</span>
                                    <span x-show="copied" x-cloak class="text-emerald-700">✓ Copied</span>
                                </button>
                                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
                                   class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-3 py-2 text-xs font-bold text-white">
                                    WhatsApp Share
                                </a>
                                <a href="{{ route('local-cricket.matches.create', ['edit' => $om->id]) }}"
                                   class="rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-bold text-amber-800 hover:bg-amber-100">
                                    Edit
                                </a>
                                <a href="{{ route('local-cricket.matches.create', ['create_again' => $om->id]) }}"
                                   class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                    Create Again
                                </a>
                                <button type="button" wire:click="startCancelOpenMatch({{ $om->id }})"
                                        class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100">
                                    Cancel
                                </button>
                            @elseif ($isAccepted)
                                @if ($acceptedMatch)
                                    <a href="{{ $acceptedMatch->canonicalUrl() }}"
                                       class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-4 py-2 text-xs font-black uppercase tracking-wide text-white">
                                        View Match
                                    </a>
                                @endif
                                <a href="{{ route('local-cricket.matches.create', ['create_again' => $om->id]) }}"
                                   class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                    Create Again
                                </a>
                            @else
                                {{-- Expired or Cancelled --}}
                                <a href="{{ route('local-cricket.matches.create', ['create_again' => $om->id]) }}"
                                   class="rounded-xl bg-emerald-600 hover:bg-emerald-500 px-4 py-2 text-xs font-black uppercase tracking-wide text-white">
                                    Create Again
                                </a>
                                <a href="{{ $shareUrl }}"
                                   class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                    View Public Page
                                </a>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @else
    @php
        $items = match ($tab) {
            'inbox' => $inboxChallenges,
            'sent' => $sentChallenges,
            'accepted' => $acceptedChallenges,
            default => $historyChallenges,
        };
    @endphp

    @if ($items->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center shadow-sm">
            <p class="text-sm font-bold text-slate-800">No challenges in {{ ucfirst($tab) }} yet.</p>
            <p class="mt-1 text-xs text-slate-500">Create a new challenge or browse open challenges near you.</p>
            <a href="{{ route('local-cricket.challenges.create') }}"
               class="mt-4 inline-flex items-center justify-center min-h-[42px] rounded-xl bg-emerald-600 px-5 py-2 text-xs font-bold text-white hover:bg-emerald-700">
                + New Challenge
            </a>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($items as $ch)
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm space-y-3">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($ch->status === \App\Models\TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL)
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                        Captain Approval
                                    </span>
                                @elseif ($ch->status === \App\Models\TeamChallenge::STATUS_ACCEPTED)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">
                                        Accepted
                                    </span>
                                @elseif ($ch->status === \App\Models\TeamChallenge::STATUS_EXPIRED)
                                    <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">
                                        Expired
                                    </span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-700">
                                        {{ $ch->statusLabel() }}
                                    </span>
                                @endif
                                <span class="text-xs font-medium text-slate-500">
                                    {{ $ch->match_date?->format('d M Y') }} · {{ $ch->start_time ? \Carbon\Carbon::parse($ch->start_time)->format('h:i A') : '' }}
                                </span>
                            </div>

                            <h3 class="text-sm sm:text-base font-extrabold text-slate-900 leading-snug">
                                {{ $ch->challengerTeam?->name ?? 'Team' }}
                                @if ($ch->opponentTeam)
                                    <span class="font-normal text-slate-400">vs</span> {{ $ch->opponentTeam->name }}
                                @else
                                    <span class="font-normal text-emerald-600">(Open Match)</span>
                                @endif
                            </h3>

                            <p class="text-xs text-slate-600">
                                {{ $ch->players_per_side }}v{{ $ch->players_per_side }}
                                @if ($ch->overs) · {{ $ch->overs }} Ov @endif
                                · {{ ucfirst(str_replace('_', ' ', (string) $ch->ball_type)) }}
                                @if ($ch->target_district) · {{ $ch->target_district }} @endif
                            </p>
                        </div>

                        <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 shrink-0">
                            @if ($tab === 'inbox' && $ch->status === \App\Models\TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL && in_array($ch->challenger_team_id, $ledTeamIds, true))
                                <button type="button" wire:click="approveProposal({{ $ch->id }})"
                                        class="min-h-[40px] rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-emerald-700">
                                    Approve
                                </button>
                                <button type="button" wire:click="rejectProposal({{ $ch->id }})"
                                        class="min-h-[40px] rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100">
                                    Reject
                                </button>
                            @endif

                            @if ($tab === 'inbox' && $ch->status === \App\Models\TeamChallenge::STATUS_PENDING && in_array($ch->opponent_team_id, $ledTeamIds, true))
                                <button type="button" wire:click="acceptChallenge({{ $ch->id }})"
                                        class="min-h-[40px] rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700 shadow-sm">
                                    Accept
                                </button>
                                <button type="button" wire:click="declineChallenge({{ $ch->id }})"
                                        class="min-h-[40px] rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100">
                                    Decline
                                </button>
                            @endif

                            @if ($tab === 'accepted' && isset($matchLinks[$ch->id]))
                                <a href="{{ route('local-cricket.matches.show', $matchLinks[$ch->id]) }}"
                                   class="min-h-[40px] inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700">
                                    Open Match
                                </a>
                            @endif

                            <a href="{{ route('local-cricket.challenges.show', $ch->id) }}"
                               class="min-h-[40px] inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                Details
                            </a>

                            @if (in_array($tab, ['sent', 'accepted'], true) && in_array($ch->challenger_team_id, $ledTeamIds, true))
                                <button type="button" wire:click="startCancel({{ $ch->id }})"
                                        class="min-h-[40px] rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-xs font-bold text-rose-700 hover:bg-rose-50">
                                    Cancel
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
    @endif
    </main>
</div>
