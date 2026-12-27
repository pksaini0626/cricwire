<div class="mx-auto max-w-5xl px-4 py-6 sm:px-6 lg:px-8">
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-900">My Challenges</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400">
                Manage incoming requests, team proposals, sent challenges, and upcoming matches.
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('local-cricket.challenges.open') }}"
               class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-300 dark:bg-slate-800 dark:text-slate-200">
                Open Challenges
            </a>
            <a href="{{ route('local-cricket.challenges.create') }}"
               class="inline-flex items-center rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-slate-900 hover:bg-emerald-700">
                + New Challenge
            </a>
        </div>
    </div>

    @if (session('challenge_status'))
        <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200">
            {{ session('challenge_status') }}
        </div>
    @endif

    @error('status')
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $message }}</div>
    @enderror
    @error('auth')
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $message }}</div>
    @enderror
    @error('opponent_team_id')
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $message }}</div>
    @enderror
    @error('challenger_team_id')
        <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $message }}</div>
    @enderror

    {{-- Tabs --}}
    <div class="mb-6 flex gap-2 overflow-x-auto border-b border-slate-200 pb-2 dark:border-slate-300">
        @php
            $tabs = [
                'inbox' => ['label' => 'Inbox', 'count' => $inboxChallenges->count()],
                'sent' => ['label' => 'Sent', 'count' => $sentChallenges->count()],
                'accepted' => ['label' => 'Accepted', 'count' => $acceptedChallenges->count()],
                'history' => ['label' => 'History', 'count' => $historyChallenges->count()],
            ];
        @endphp
        @foreach ($tabs as $key => $info)
            <button type="button" wire:click="setTab('{{ $key }}')"
                    class="whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold transition {{ $tab === $key ? 'bg-emerald-600 text-slate-900' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                {{ $info['label'] }}
                <span class="ml-1 rounded-full px-1.5 py-0.5 text-xs {{ $tab === $key ? 'bg-white/20 text-slate-900' : 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200' }}">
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
                   class="mt-2 w-full rounded-lg border border-amber-300 bg-white px-3 py-2 text-sm text-slate-900">
            <div class="mt-3 flex gap-2">
                <button type="button" wire:click="confirmCancel"
                        class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-slate-900 hover:bg-rose-700">
                    Confirm Cancel
                </button>
                <button type="button" wire:click="$set('cancellingChallengeId', null)"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700">
                    Keep Challenge
                </button>
            </div>
        </div>
    @endif

    {{-- Tab Content --}}
    @php
        $items = match ($tab) {
            'inbox' => $inboxChallenges,
            'sent' => $sentChallenges,
            'accepted' => $acceptedChallenges,
            default => $historyChallenges,
        };
    @endphp

    @if ($items->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center dark:border-slate-300 dark:bg-white">
            <p class="text-sm font-medium text-slate-700 dark:text-slate-300">No challenges in {{ ucfirst($tab) }} yet.</p>
            <p class="mt-1 text-xs text-slate-500">Create a new challenge or browse open challenges near you.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($items as $ch)
                <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-300 dark:bg-white">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($ch->status === \App\Models\TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL)
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                                        Team Member Proposal
                                    </span>
                                @else
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                        {{ $ch->statusLabel() }}
                                    </span>
                                @endif
                                <span class="text-xs text-slate-500">
                                    {{ $ch->match_date?->format('d M Y') }} · {{ $ch->start_time }}
                                </span>
                            </div>

                            <h3 class="mt-1.5 text-base font-bold text-slate-900 dark:text-slate-900">
                                {{ $ch->challengerTeam?->name ?? 'Team' }}
                                @if ($ch->opponentTeam)
                                    <span class="font-normal text-slate-400">vs</span> {{ $ch->opponentTeam->name }}
                                @else
                                    <span class="font-normal text-emerald-600">(Open Challenge)</span>
                                @endif
                            </h3>

                            <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">
                                {{ $ch->players_per_side }} a side
                                @if ($ch->overs) · {{ $ch->overs }} overs @endif
                                · {{ ucfirst(str_replace('_', ' ', (string) $ch->ball_type)) }}
                                @if ($ch->target_district) · {{ $ch->target_district }} @endif
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('local-cricket.challenges.show', $ch->id) }}"
                               class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200">
                                View Details
                            </a>

                            @if ($tab === 'inbox' && $ch->status === \App\Models\TeamChallenge::STATUS_PENDING_CAPTAIN_APPROVAL && in_array($ch->challenger_team_id, $ledTeamIds, true))
                                <button type="button" wire:click="approveProposal({{ $ch->id }})"
                                        class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-slate-900 hover:bg-emerald-700">
                                    Approve and Send
                                </button>
                                <button type="button" wire:click="rejectProposal({{ $ch->id }})"
                                        class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-semibold text-slate-900 hover:bg-rose-700">
                                    Reject
                                </button>
                            @endif

                            @if ($tab === 'inbox' && $ch->status === \App\Models\TeamChallenge::STATUS_PENDING && in_array($ch->opponent_team_id, $ledTeamIds, true))
                                <button type="button" wire:click="declineChallenge({{ $ch->id }})"
                                        class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                    Decline
                                </button>
                            @endif

                            @if ($tab === 'accepted' && isset($matchLinks[$ch->id]))
                                <a href="{{ route('local-cricket.matches.show', $matchLinks[$ch->id]) }}"
                                   class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-slate-900 hover:bg-emerald-700">
                                    Open Match
                                </a>
                            @endif

                            @if (in_array($tab, ['sent', 'accepted'], true) && in_array($ch->challenger_team_id, $ledTeamIds, true))
                                <button type="button" wire:click="startCancel({{ $ch->id }})"
                                        class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                    Cancel
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
