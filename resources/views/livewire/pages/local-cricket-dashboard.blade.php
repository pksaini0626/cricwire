<div class="min-h-screen bg-slate-50 text-slate-900 pb-24">
    <x-header />

    <main class="max-w-5xl mx-auto px-4 py-6 space-y-6">
        @if(session('error'))
            <div class="rounded-2xl border border-rose-300 bg-rose-50 p-4 text-sm text-rose-800 font-medium">
                {{ session('error') }}
            </div>
        @elseif($user->isLocalBlocked())
            <div class="rounded-2xl border border-rose-300 bg-rose-50 p-4 text-sm text-rose-800 font-medium">
                {{ $user->localBlockedMessage() }}
            </div>
        @endif

        <x-local-cricket-disclaimer />

        @if($venuePendingCreatorMatches->isNotEmpty())
            <div class="rounded-2xl border border-amber-300 bg-amber-50 p-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-amber-800 uppercase tracking-wider">Complete your match venue and time</h2>
                    <span class="px-2 py-0.5 rounded-full bg-amber-500 text-slate-950 text-xs font-bold">{{ $venuePendingCreatorMatches->count() }}</span>
                </div>
                <div class="space-y-2">
                    @foreach($venuePendingCreatorMatches as $vm)
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white border border-amber-200 rounded-xl p-3">
                            <div>
                                <div class="text-sm font-semibold text-slate-900">{{ $vm->teamA?->name }} vs {{ $vm->teamB?->name }}</div>
                                <div class="text-xs text-slate-600">Match #{{ $vm->public_id }} &middot; {{ $vm->overs }} Overs &middot; {{ $vm->players_per_side ?? 11 }} Players/Side</div>
                            </div>
                            <a href="{{ $vm->canonicalUrl() }}?setup=venue" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold text-center transition">
                                Complete Venue &amp; Time
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($venuePendingOpponentMatches->isNotEmpty())
            <div class="rounded-2xl border border-sky-300 bg-sky-50 p-4 space-y-2">
                <h2 class="text-sm font-bold text-sky-800 uppercase tracking-wider">Match accepted, waiting for venue details</h2>
                @foreach($venuePendingOpponentMatches as $vm)
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-white border border-sky-200 rounded-xl p-3">
                        <div>
                            <div class="text-sm font-semibold text-slate-900">{{ $vm->teamA?->name }} vs {{ $vm->teamB?->name }}</div>
                            <div class="text-xs text-slate-600">Match #{{ $vm->public_id }} &middot; Venue &amp; time awaited</div>
                        </div>
                        <a href="{{ $vm->canonicalUrl() }}" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold text-center transition">
                            View Match
                        </a>
                    </div>
                @endforeach
            </div>
        @endif

        @if($pendingChangeRequests->isNotEmpty())
            <div class="rounded-2xl border border-rose-300 bg-rose-50 p-4 space-y-3">
                <h2 class="text-sm font-bold text-rose-800 uppercase tracking-wider">Pending Match Requests</h2>
                @foreach($pendingChangeRequests as $req)
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white border border-rose-200 rounded-xl p-3">
                        <div>
                            <div class="text-sm font-semibold text-slate-900">
                                {{ ucfirst($req->type) }} Request: {{ $req->localMatch?->teamA?->name }} vs {{ $req->localMatch?->teamB?->name }}
                            </div>
                            <div class="text-xs text-slate-600">
                                By {{ $req->requester?->name }} &middot; Reason: {{ $req->reason }}
                                @if($req->type === 'reschedule' && $req->proposed_date)
                                    &middot; Proposed: {{ $req->proposed_date->format('d M Y') }} {{ $req->proposed_time }} IST
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="approveChangeRequest({{ $req->id }})" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer">
                                Approve
                            </button>
                            <button type="button" wire:click="rejectChangeRequest({{ $req->id }})" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 border border-rose-300 text-rose-700 text-xs font-semibold transition cursor-pointer">
                                Reject
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        @if(($actionRequiredMatches ?? collect())->isNotEmpty())
            <div class="rounded-2xl border border-amber-400 bg-amber-50 p-4 space-y-3">
                <h2 class="text-sm font-bold text-amber-800 uppercase tracking-wider">Action Required</h2>
                @foreach($actionRequiredMatches as $arm)
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 bg-white border border-amber-200 rounded-xl p-3">
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-slate-900 truncate">{{ $arm->teamA?->name ?? 'Team A' }} vs {{ $arm->teamB?->name ?? 'Team B' }}</div>
                            <div class="text-xs text-slate-600">
                                {{ $arm->displayStatusLabel() }}
                                @if($arm->scheduled_at) &middot; Scheduled {{ $arm->scheduled_at->copy()->timezone('Asia/Kolkata')->format('d M, h:i A') }} IST @endif
                            </div>
                        </div>
                        <a href="{{ route('local-cricket.matches.show', $arm) }}#match-actions" wire:navigate class="min-h-[44px] inline-flex items-center justify-center px-4 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-semibold shrink-0">Open Match Actions</a>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <x-user-avatar :user="$user" size="md" />
                <div>
                    <h1 class="text-xl font-bold text-slate-900 tracking-tight">Local Cricket Hub</h1>
                    <p class="text-xs text-slate-400">
                        {{ $user->captainTitle() }} &middot; Single account, multiple roles
                    </p>
                </div>
            </div>

            <button
                type="button"
                wire:click="$toggle('showRoleSelector')"
                class="px-4 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-300 text-xs font-bold text-amber-800 transition cursor-pointer"
            >
                {{ $showRoleSelector ? 'Hide Role Selector' : 'Manage Roles' }}
            </button>
        </div>

        @if (session('local_role_saved'))
            <div class="bg-emerald-50 border border-emerald-300 text-emerald-800 px-4 py-3 rounded-xl text-sm font-medium">
                {{ session('local_role_saved') }}
            </div>
        @endif

        {{-- Challenge a Team Hub --}}
        <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-slate-900">Team Challenges</h2>
                        @if($actionBadgeCount > 0)
                            <span class="px-2 py-0.5 rounded-full bg-amber-500 text-slate-950 text-xs font-bold">
                                {{ $actionBadgeCount }} Action Needed
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-400 mt-0.5">Challenge another local team or post an open challenge in your district.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('local-cricket.challenges.open') }}"
                       class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 border border-slate-300 text-xs font-semibold text-slate-700 transition">
                        Open Challenges
                    </a>
                    <a href="{{ route('local-cricket.challenges.create') }}"
                       class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition">
                        + Challenge a Team
                    </a>
                </div>
            </div>

            {{-- Tabs --}}
            <div class="flex items-center gap-2 border-b border-slate-200 pb-2 overflow-x-auto">
                <button type="button" wire:click="setChallengeTab('received')"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $challengeTab === 'received' ? 'bg-amber-50 text-amber-800 border border-amber-300' : 'text-slate-600 hover:text-slate-900' }}">
                    Received ({{ $receivedChallenges->count() }})
                </button>
                <button type="button" wire:click="setChallengeTab('sent')"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $challengeTab === 'sent' ? 'bg-amber-50 text-amber-800 border border-amber-300' : 'text-slate-600 hover:text-slate-900' }}">
                    Sent ({{ $sentChallenges->count() }})
                </button>
                <button type="button" wire:click="setChallengeTab('upcoming')"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer {{ $challengeTab === 'upcoming' ? 'bg-amber-50 text-amber-800 border border-amber-300' : 'text-slate-600 hover:text-slate-900' }}">
                    Upcoming ({{ $upcomingChallenges->count() }})
                </button>
            </div>

            @php
                $activeList = match($challengeTab) {
                    'sent' => $sentChallenges,
                    'upcoming' => $upcomingChallenges,
                    default => $receivedChallenges,
                };
            @endphp

            @if($activeList->isEmpty())
                <div class="text-xs text-slate-400 py-4 text-center">
                    No {{ $challengeTab }} challenges right now.
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($activeList as $ch)
                        <a href="{{ route('local-cricket.challenges.show', $ch->id) }}"
                           class="block rounded-xl bg-slate-100/80 border border-slate-200 hover:border-amber-500/50 p-3.5 transition">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-slate-900 truncate">
                                    {{ $ch->challengerTeam?->name }}
                                    @if($ch->opponentTeam)
                                        <span class="text-slate-400 font-normal">vs</span> {{ $ch->opponentTeam->name }}
                                    @else
                                        <span class="text-amber-400 font-normal">• Open ({{ $ch->target_district }})</span>
                                    @endif
                                </span>
                                <span class="shrink-0 px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-[10px] font-semibold text-amber-800">
                                    {{ $ch->statusLabel() }}
                                </span>
                            </div>
                            <div class="mt-2 text-[11px] text-slate-400 flex flex-wrap gap-x-3 gap-y-1">
                                <span>{{ $ch->match_date?->format('d M Y') }} • {{ \Carbon\Carbon::parse($ch->start_time)->format('h:i A') }}</span>
                                <span>{{ $ch->overs ? $ch->overs . ' Overs' : ucfirst(str_replace('_', ' ', $ch->match_type)) }}</span>
                                <span>{{ $ch->players_per_side }}v{{ $ch->players_per_side }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif

            @if($openChallengesNearYou->isNotEmpty())
                <div class="pt-3 border-t border-slate-200 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400">Open Challenges Near You</h3>
                        <a href="{{ route('local-cricket.challenges.open') }}" class="text-xs text-amber-400 hover:underline">View all</a>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        @foreach($openChallengesNearYou as $openCh)
                            <a href="{{ route('local-cricket.challenges.show', $openCh->id) }}"
                               class="block rounded-xl bg-slate-50/40 border border-slate-200 hover:border-emerald-500/40 p-3 transition">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-slate-900">{{ $openCh->challengerTeam?->name }}</span>
                                    <span class="text-[11px] text-emerald-400 font-semibold">{{ $openCh->target_district }}</span>
                                </div>
                                <div class="text-[11px] text-slate-400 mt-1">
                                    {{ $openCh->match_date?->format('d M') }} • {{ $openCh->overs ? $openCh->overs . ' Overs' : ucfirst(str_replace('_', ' ', $openCh->match_type)) }} • {{ $openCh->players_per_side }}v{{ $openCh->players_per_side }}
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        @if ($showRoleSelector || (!$isCreator && !$isOrganizer && !$isScorer))
            <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Choose Your Local Cricket Roles</h2>
                    <p class="text-xs text-slate-400 mt-1">Select one or more roles. You can be Creator, Organizer, and Scorer at the same time.</p>
                </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @php
                            $roleCards = [
                                [
                                    'key' => 'creator',
                                    'title' => 'Team Banao',
                                    'subtitle' => 'Creator',
                                    'desc' => 'Create and manage your own local cricket teams.',
                                    'icon' => 'M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z',
                                ],
                                [
                                    'key' => 'organizer',
                                    'title' => 'Tournament Karwao',
                                    'subtitle' => 'Organizer',
                                    'desc' => 'Organize tournaments, schedule matches, and assign scorers.',
                                    'icon' => 'M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0',
                                ],
                                [
                                    'key' => 'scorer',
                                    'title' => 'Scorer Bano',
                                    'subtitle' => 'Scorer',
                                    'desc' => 'Score live ball-by-ball matches assigned to you.',
                                    'icon' => 'M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m8.9-4.414c.376.023.75.05 1.124.08 1.131.094 1.976 1.057 1.976 2.192V16.5A2.25 2.25 0 0 1 18 18.75h-2.25m-7.5-10.5H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V18.75m-7.5-10.5h6.375c.621 0 1.125.504 1.125 1.125v9.375m-8.25-3 1.5 1.5 3-3.75',
                                ],
                            ];
                        @endphp

                        @foreach ($roleCards as $card)
                            @php $active = in_array($card['key'], $selectedRoles, true); @endphp
                            <button
                                type="button"
                                wire:click="toggleRole('{{ $card['key'] }}')"
                                class="text-left p-4 rounded-2xl border transition {{ $active ? 'bg-amber-500/10 border-amber-500/50 ring-1 ring-amber-500/30' : 'bg-slate-50 border-slate-200 hover:border-amber-500/40' }}"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="h-10 w-10 rounded-xl flex items-center justify-center {{ $active ? 'bg-amber-500 text-slate-950' : 'bg-white border border-slate-200 text-amber-400' }}">
                                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $card['icon'] }}" />
                                            </svg>
                                        </div>
                                        <div>
                                            <div class="text-sm font-extrabold text-slate-900">{{ $card['title'] }}</div>
                                            <div class="text-[11px] font-semibold text-amber-400">{{ $card['subtitle'] }}</div>
                                        </div>
                                    </div>
                                    <span class="w-5 h-5 rounded-md flex items-center justify-center text-xs font-bold shrink-0 {{ $active ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-600' }}">
                                        @if($active)
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                            </svg>
                                        @else
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                            </svg>
                                        @endif
                                    </span>
                                </div>
                                <p class="text-xs text-slate-400 mt-3">{{ $card['desc'] }}</p>
                            </button>
                        @endforeach
                    </div>

                    <div class="flex justify-end">
                        <button
                            type="button"
                            wire:click="saveRoles"
                            wire:loading.attr="disabled"
                            class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-sm transition disabled:opacity-50"
                        >
                            <svg wire:loading wire:target="saveRoles" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span>Save Roles</span>
                        </button>
                    </div>
            </section>
        @endif

        @if ($isCreator)
            <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900">My Teams</h2>
                        <p class="text-xs text-slate-400">{{ $myTeams->count() }} teams managed</p>
                    </div>
                    <a href="{{ route('local-cricket.teams.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 px-4 py-2 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Create Team
                    </a>
                </div>
                @if ($myTeams->isEmpty())
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center space-y-3">
                        <div class="mx-auto h-10 w-10 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm6 3a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Zm-13.5 0a2.25 2.25 0 1 1-4.5 0 2.25 2.25 0 0 1 4.5 0Z" />
                            </svg>
                        </div>
                        <p class="text-sm text-slate-400">No team yet. Create your first local cricket team.</p>
                        <a href="{{ route('local-cricket.teams.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition">
                            Create Team
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($myTeams as $team)
                            <div class="flex flex-col gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200 hover:border-amber-500/40 transition">
                                <a href="{{ route('local-cricket.teams.show', ['slug' => $team->slug]) }}" class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        @if(!empty($team->logo_path))
                                            <img src="{{ Storage::url($team->logo_path) }}" alt="{{ $team->name }}" class="h-10 w-10 rounded-xl object-cover border border-slate-200 shrink-0">
                                        @else
                                            <div class="h-10 w-10 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-xs font-extrabold text-amber-400 shrink-0">
                                                {{ strtoupper(substr($team->name, 0, 2)) }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="font-bold text-sm text-slate-900 truncate">{{ $team->name }}</div>
                                            <div class="text-xs text-slate-400 truncate">{{ $team->city ?? 'City N/A' }}</div>
                                        </div>
                                    </div>
                                    <span class="rounded-full bg-amber-500/10 border border-amber-500/30 px-2.5 py-0.5 text-[11px] font-bold text-amber-400 shrink-0">Created by you</span>
                                </a>
                                @if ($team->team_token)
                                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/80">
                                        <span class="text-[11px] text-slate-400 truncate">Join link: {{ route('local-cricket.join-team', $team->team_token) }}</span>
                                        <button type="button"
                                                onclick="navigator.clipboard.writeText('{{ route('local-cricket.join-team', $team->team_token) }}'); this.innerText = 'Copied!'; setTimeout(() => this.innerText = 'Copy Join Link', 2000);"
                                                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-bold text-amber-400 hover:border-amber-400/50 transition shrink-0">
                                            Copy Join Link
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- Matches Feed: Live / Upcoming / Recent --}}
        <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900">
                        {{ $showAreaMatches ? 'Area Matches' : 'My Local Matches' }}
                    </h2>
                    <p class="text-xs text-slate-400">
                        {{ $showAreaMatches ? 'Showing matches in ' . ($user->city ?: ($user->state ?: 'your area')) : 'Your team, organised, and scoring matches' }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if($user->city || $user->state)
                        <button type="button" wire:click="$toggle('showAreaMatches')" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-slate-50 hover:bg-white text-xs font-semibold text-amber-700 transition">
                            {{ $showAreaMatches ? 'Show My Matches' : 'View All Area Matches' }}
                        </button>
                    @endif
                    <div class="flex items-center gap-1 bg-slate-100 p-1 rounded-xl border border-slate-200">
                        <button type="button" wire:click="$set('matchFeedTab', 'live')" class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer {{ $matchFeedTab === 'live' ? 'bg-rose-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                            Live ({{ $dashboardLiveMatches->count() }})
                        </button>
                        <button type="button" wire:click="$set('matchFeedTab', 'upcoming')" class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer {{ $matchFeedTab === 'upcoming' ? 'bg-amber-500 text-slate-950' : 'text-slate-600 hover:text-slate-900' }}">
                            Upcoming ({{ $dashboardUpcomingMatches->count() }})
                        </button>
                        <button type="button" wire:click="$set('matchFeedTab', 'recent')" class="px-3 py-1.5 rounded-lg text-xs font-bold transition cursor-pointer {{ $matchFeedTab === 'recent' ? 'bg-emerald-600 text-white' : 'text-slate-600 hover:text-slate-900' }}">
                            Recent ({{ $dashboardRecentMatches->count() }})
                        </button>
                    </div>
                </div>
            </div>

            @php
                $feedList = match ($matchFeedTab) {
                    'upcoming' => $dashboardUpcomingMatches,
                    'recent' => $dashboardRecentMatches,
                    default => $dashboardLiveMatches,
                };
            @endphp

            @if($feedList->isEmpty())
                <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 p-6 text-center text-sm text-slate-400">
                    No {{ $matchFeedTab }} matches found.
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($feedList as $dm)
                        @php
                            $isLiveDm = in_array($dm->status, [\App\Models\LocalMatch::STATUS_LIVE, \App\Models\LocalMatch::STATUS_INNINGS_BREAK], true);
                            $isScorerForDm = in_array($dm->id, $assignedScorerMatchIds, true) || (int) $dm->scorer_id === (int) $user->id;
                            $innA = $dm->innings->firstWhere('batting_team_id', $dm->team_a_id);
                            $innB = $dm->innings->firstWhere('batting_team_id', $dm->team_b_id);
                        @endphp
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-semibold text-slate-400">
                                    {{ $dm->city ?: ($dm->ground_city ?: 'Local') }} • {{ $dm->overs }} Overs
                                </span>
                                @if($isLiveDm)
                                    <span class="px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-bold">● LIVE</span>
                                @elseif($dm->status === \App\Models\LocalMatch::STATUS_VENUE_PENDING)
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-bold">Venue Pending</span>
                                @elseif($dm->status === \App\Models\LocalMatch::STATUS_CANCELLED)
                                    <span class="px-2 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-[10px] font-bold">Cancelled</span>
                                @elseif($dm->status === \App\Models\LocalMatch::STATUS_COMPLETED)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold">Completed</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-blue-50 border border-blue-200 text-blue-700 text-[10px] font-bold">Scheduled</span>
                                @endif
                            </div>

                            <div class="space-y-1 text-sm font-bold text-slate-900">
                                <div class="flex items-center justify-between">
                                    <span class="truncate">{{ $dm->teamA?->name ?? 'Team A' }}</span>
                                    @if($innA)
                                        <span class="text-emerald-700 tabular-nums">{{ $innA->total_runs }}/{{ $innA->wickets }} ({{ intdiv($innA->legal_balls, 6) }}.{{ $innA->legal_balls % 6 }})</span>
                                    @endif
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="truncate">{{ $dm->teamB?->name ?? 'Team B' }}</span>
                                    @if($innB)
                                        <span class="text-emerald-700 tabular-nums">{{ $innB->total_runs }}/{{ $innB->wickets }} ({{ intdiv($innB->legal_balls, 6) }}.{{ $innB->legal_balls % 6 }})</span>
                                    @endif
                                </div>
                            </div>

                            @if($dm->status === \App\Models\LocalMatch::STATUS_CANCELLED && $dm->cancellation_reason)
                                <div class="text-[11px] text-rose-700">Reason: {{ $dm->cancellation_reason }}</div>
                            @elseif($dm->starts_at && $matchFeedTab === 'upcoming')
                                <div class="text-[11px] text-slate-600">
                                    {{ $dm->starts_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST • {{ $dm->ground_name ?: 'Ground TBA' }}
                                </div>
                            @endif

                            <div class="flex flex-wrap gap-2 pt-1">
                                <a href="{{ $dm->canonicalUrl() }}" wire:navigate class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold transition">
                                    {{ $isLiveDm ? 'View Match Centre' : 'View Match' }}
                                </a>
                                @if($isScorerForDm && $isLiveDm)
                                    <a href="{{ route('local-cricket.matches.score', $dm->id) }}" class="px-3 py-1.5 rounded-lg bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-bold transition">
                                        Score Match
                                    </a>
                                @elseif($dm->status === \App\Models\LocalMatch::STATUS_VENUE_PENDING && (int) $dm->creator_id === (int) $user->id)
                                    <a href="{{ $dm->canonicalUrl() }}?setup=venue" class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition">
                                        Setup Venue
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        @if ($isOrganizer)
            <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900">My Tournaments &amp; Matches</h2>
                        <p class="text-xs text-slate-400">{{ $myTournaments->count() }} tournaments, {{ $myMatches->count() }} matches</p>
                    </div>
                    <a href="{{ route('local-cricket.tournaments.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 px-4 py-2 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Create Tournament
                    </a>
                </div>
                @if ($myTournaments->isEmpty() && $myMatches->isEmpty())
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center space-y-3">
                        <div class="mx-auto h-10 w-10 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497" />
                            </svg>
                        </div>
                        <p class="text-sm text-slate-400">No tournaments or matches created yet.</p>
                        <a href="{{ route('local-cricket.tournaments.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition">
                            Create Tournament
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($myTournaments as $tournament)
                            @php
                                $tStatus = strtolower((string) ($tournament->status ?? 'upcoming'));
                                $tBadgeClass = match($tStatus) {
                                    'live', 'ongoing' => 'bg-red-500/10 border-red-500/30 text-red-400',
                                    'completed' => 'bg-emerald-500/10 border-emerald-500/30 text-emerald-400',
                                    default => 'bg-slate-100 border-slate-300 text-slate-700',
                                };
                            @endphp
                            <a href="{{ route('local-cricket.tournaments.show', ['slug' => $tournament->slug]) }}" class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200 hover:border-amber-500/40 transition">
                                <div class="min-w-0">
                                    <div class="font-bold text-sm text-slate-900 truncate">{{ $tournament->name }}</div>
                                    <div class="text-xs text-slate-400 mt-0.5 truncate">
                                        {{ $tournament->city ?: ($tournament->ground_city ?: 'Tournament') }}
                                        @if ($tournament->start_date)
                                            · {{ $tournament->start_date->format('d M Y') }}
                                        @endif
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-bold uppercase shrink-0 {{ $tBadgeClass }}">
                                    @if(in_array($tStatus, ['live', 'ongoing'], true))
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-500 animate-pulse"></span>
                                    @endif
                                    {{ $tStatus }}
                                </span>
                            </a>
                        @endforeach

                        @foreach ($myMatches as $match)
                            <a href="{{ route('local-cricket.matches.show', $match) }}#match-actions" wire:navigate class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200 hover:border-amber-500/40 transition">
                                <div class="min-w-0">
                                    <div class="font-bold text-sm text-slate-900 truncate">Match #{{ $match->id }} ({{ strtoupper($match->match_type) }})</div>
                                    <div class="text-xs text-slate-500 mt-0.5">Tap to view match and actions</div>
                                </div>
                                <span class="{{ $match->displayStatusBadgeClasses() }} shrink-0">{{ $match->displayStatusLabel() }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        @if ($isScorer)
            <section class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900">My Scoring Matches</h2>
                        <p class="text-xs text-slate-400">{{ $myScoringMatches->count() }} assigned</p>
                    </div>
                </div>
                @if ($myScoringMatches->isEmpty())
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center space-y-3">
                        <div class="mx-auto h-10 w-10 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25" />
                            </svg>
                        </div>
                        <p class="text-sm text-slate-400">No matches assigned to you yet.</p>
                        <a href="{{ route('local-cricket.tournaments.index') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-xs font-bold text-slate-900 hover:border-amber-400/50 transition">
                            Browse Tournaments
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($myScoringMatches as $match)
                            @php $isLive = strtolower((string) ($match->status ?? '')) === 'live'; @endphp
                            <a href="{{ route('local-cricket.matches.score', $match) }}" class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200 hover:border-amber-500/40 transition">
                                <div class="min-w-0">
                                    <div class="font-bold text-sm text-slate-900 truncate">Match #{{ $match->id }} ({{ strtoupper($match->match_type) }})</div>
                                    <div class="text-xs text-slate-400 mt-0.5">Open live scorer</div>
                                </div>
                                @if($isLive)
                                    <span class="inline-flex items-center gap-1.5 rounded-full border border-red-500/30 bg-red-500/10 px-2.5 py-0.5 text-[11px] font-bold uppercase text-red-400 shrink-0">
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-500 animate-pulse"></span>
                                        LIVE
                                    </span>
                                @else
                                    <span class="rounded-full border border-slate-300 bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold uppercase text-slate-700 shrink-0">{{ $match->status }}</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
    </main>

    <x-footer />
    <x-bottom-nav />
</div>
