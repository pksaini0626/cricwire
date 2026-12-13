<div class="min-h-screen bg-slate-950 text-slate-100 pb-24">
    <x-header />

    <main class="max-w-5xl mx-auto px-4 py-6 space-y-6">
        @if(session('error'))
            <div class="rounded-2xl border border-rose-500/40 bg-rose-500/10 p-4 text-sm text-rose-300 font-medium">
                {{ session('error') }}
            </div>
        @elseif($user->isLocalBlocked())
            <div class="rounded-2xl border border-rose-500/40 bg-rose-500/10 p-4 text-sm text-rose-300 font-medium">
                {{ $user->localBlockedMessage() }}
            </div>
        @endif

        <x-local-cricket-disclaimer />

        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-3">
                <x-user-avatar :user="$user" size="md" />
                <div>
                    <h1 class="text-xl font-bold text-white tracking-tight">Local Cricket Hub</h1>
                    <p class="text-xs text-slate-400">
                        {{ $user->captainTitle() }} &middot; Single account, multiple roles
                    </p>
                </div>
            </div>

            <button
                type="button"
                wire:click="$toggle('showRoleSelector')"
                class="px-4 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-amber-400 transition"
            >
                {{ $showRoleSelector ? 'Hide Role Selector' : 'Manage Roles' }}
            </button>
        </div>

        @if (session('local_role_saved'))
            <div class="bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 px-4 py-3 rounded-xl text-sm">
                {{ session('local_role_saved') }}
            </div>
        @endif

        @if ($showRoleSelector || (!$isCreator && !$isOrganizer && !$isScorer))
            <section class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-white">Choose Your Local Cricket Roles</h2>
                    <p class="text-xs text-slate-400 mt-1">Select one or more roles. You can be Creator, Organizer, and Scorer at the same time.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    @php
                        $roleCards = [
                            [
                                'key' => 'creator',
                                'title' => 'Team Banao - Creator',
                                'desc' => 'Create and manage your own local cricket teams.',
                                'accent' => 'amber',
                            ],
                            [
                                'key' => 'organizer',
                                'title' => 'Tournament Karwao - Organizer',
                                'desc' => 'Organize tournaments, schedule matches, and assign scorers.',
                                'accent' => 'emerald',
                            ],
                            [
                                'key' => 'scorer',
                                'title' => 'Scorer Bano - Scorer',
                                'desc' => 'Score live ball-by-ball matches assigned to you.',
                                'accent' => 'amber',
                            ],
                        ];
                    @endphp

                    @foreach ($roleCards as $card)
                        @php $active = in_array($card['key'], $selectedRoles, true); @endphp
                        <button
                            type="button"
                            wire:click="toggleRole('{{ $card['key'] }}')"
                            class="text-left p-4 rounded-xl border transition {{ $active ? 'bg-amber-500/10 border-amber-400/60 ring-1 ring-amber-400/40' : 'bg-slate-950/70 border-slate-800 hover:border-slate-700' }}"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-bold text-white">{{ $card['title'] }}</span>
                                <span class="w-5 h-5 rounded-md flex items-center justify-center text-xs font-bold {{ $active ? 'bg-emerald-500 text-slate-950' : 'bg-slate-800 text-slate-500' }}">
                                    {{ $active ? '✓' : '+' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-400 mt-2">{{ $card['desc'] }}</p>
                        </button>
                    @endforeach
                </div>

                <div class="flex justify-end">
                    <button
                        type="button"
                        wire:click="saveRoles"
                        class="px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-sm transition"
                    >
                        Save Roles
                    </button>
                </div>
            </section>
        @endif

        @if ($isCreator)
            <section class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-amber-400">My Teams (Creator)</h2>
                    <span class="text-xs text-slate-400">{{ $myTeams->count() }} teams</span>
                </div>
                @if ($myTeams->isEmpty())
                    <p class="text-xs text-slate-400">No teams created yet. Team creation UI is coming in the next step.</p>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($myTeams as $team)
                            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800">
                                <div class="font-semibold text-sm text-white">{{ $team->name }}</div>
                                <div class="text-xs text-slate-400">{{ $team->city ?? 'City N/A' }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        @if ($isOrganizer)
            <section class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-emerald-400">My Tournaments & Matches (Organizer)</h2>
                    <span class="text-xs text-slate-400">{{ $myTournaments->count() }} matches</span>
                </div>
                @if ($myTournaments->isEmpty())
                    <p class="text-xs text-slate-400">No tournaments or matches created yet. Tournament UI is coming in the next step.</p>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($myTournaments as $match)
                            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800">
                                <div class="font-semibold text-sm text-white">Match #{{ $match->id }} ({{ strtoupper($match->match_type) }})</div>
                                <div class="text-xs text-slate-400">Status: {{ $match->status }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        @if ($isScorer)
            <section class="bg-slate-900 border border-slate-800 rounded-2xl p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-bold text-amber-400">My Scoring Matches (Scorer)</h2>
                    <span class="text-xs text-slate-400">{{ $myScoringMatches->count() }} assigned</span>
                </div>
                @if ($myScoringMatches->isEmpty())
                    <p class="text-xs text-slate-400">No matches assigned to you yet.</p>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($myScoringMatches as $match)
                            <div class="p-3 rounded-xl bg-slate-950 border border-slate-800">
                                <div class="font-semibold text-sm text-white">Match #{{ $match->id }} ({{ strtoupper($match->match_type) }})</div>
                                <div class="text-xs text-slate-400">Status: {{ $match->status }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif
    </main>

    <x-footer />
    <x-bottom-nav />
</div>
