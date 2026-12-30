<div class="max-w-5xl mx-auto px-4 py-6 pb-24 space-y-6">
    <x-organizer-nav :tournament="$tournament" />
    {{-- Header / Tournament Summary --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <a href="{{ route('local-cricket.tournaments.manage', $tournament->slug) }}" class="text-xs text-slate-500 hover:underline">&larr; Back to Manage Tournament</a>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 mt-1">Browse &amp; Invite Teams</h1>
                <p class="text-sm text-slate-700 font-medium">{{ $tournament->name }}</p>
            </div>
            @if($entryClosed)
                <span class="self-start px-3 py-1 rounded-full bg-rose-100 text-rose-800 text-xs font-bold">Entries Closed</span>
            @elseif($slotsFull)
                <span class="self-start px-3 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">Slots Full</span>
            @endif
        </div>

        <div class="flex flex-wrap gap-x-5 gap-y-2 text-xs sm:text-sm text-slate-600 pt-2 border-t border-slate-100">
            @if($tournament->entry_fee_amount > 0)
                <span>Entry Fee <strong class="text-slate-900">₹{{ number_format($tournament->entry_fee_amount) }} per team</strong></span>
            @endif
            <span>Teams Joined: <strong class="text-slate-900">{{ $approvedCount }}{{ $tournament->max_teams ? ' / ' . $tournament->max_teams : '' }}</strong></span>
            @if($tournament->entry_deadline)
                <span>Last Date: <strong class="text-slate-900">{{ $tournament->entry_deadline->format('d M Y, h:i A') }}</strong></span>
            @endif
        </div>

        @if(!$hasContactNumber)
            <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-xs sm:text-sm">
                Invite bhejne se pehle apna contact number <a href="{{ route('local-cricket.organizer.edit') }}" class="font-bold underline">organiser profile</a> me add karo.
            </div>
        @endif
    </div>

    @if($flashMessage)
        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ $flashMessage }}</div>
    @endif
    @if($errorMessage)
        <div class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-sm">{{ $errorMessage }}</div>
    @endif

    {{-- Filters --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-4 space-y-3">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div>
                <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Search Team</label>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by team name..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">State</label>
                <select wire:model.live="stateId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="">All States</option>
                    @foreach($states as $st)
                        <option value="{{ $st->id }}">{{ $st->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">District / Area</label>
                <select wire:model.live="cityId" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white" @disabled(!$stateId)>
                    <option value="">All Districts</option>
                    @foreach($cities as $ct)
                        <option value="{{ $ct->id }}">{{ $ct->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold uppercase text-slate-500 mb-1">Sort By</label>
                <select wire:model.live="sort" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="name_asc">Name A to Z</option>
                    <option value="most_played">Most Played</option>
                    <option value="newest">New Teams</option>
                    <option value="oldest">Older Teams</option>
                </select>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
            <span class="text-xs text-slate-500">Tumhara contact number team admin ko dikhega.</span>
            <button type="button" wire:click="clearFilters" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-medium text-slate-700 hover:bg-slate-50">
                Clear Filters
            </button>
        </div>
    </div>

    {{-- Team Cards --}}
    @if($teams->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-8 text-center space-y-4">
            <p class="text-sm text-slate-600 font-medium">No teams are listed in this area yet. Try changing the filters.</p>
            <a href="{{ route('local-cricket.teams.create', ['tournament' => $tournament->slug]) }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-sm font-bold shadow-sm transition">
                + Create Team
            </a>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($teams as $team)
                @php
                    $isJoined = in_array((int) $team->id, $joinedTeamIds, true);
                    $latestInvite = $latestInvites->get($team->id);
                    $inviteStatus = $latestInvite?->status;
                    $isMyTeam = $team->isAdmin($user) || $team->isCaptainUserId($user?->id);
                    $location = trim(implode(', ', array_filter([$team->cityRecord?->name ?? $team->city, $team->stateRecord?->name ?? $team->state])));
                    $initial = strtoupper(mb_substr($team->name, 0, 1));
                @endphp
                <div class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col justify-between gap-3">
                    <div class="flex items-start gap-3">
                        @if($team->logo_path)
                            <img src="{{ asset('storage/' . $team->logo_path) }}" alt="{{ $team->name }}" class="w-11 h-11 rounded-full object-cover border border-slate-200 shrink-0">
                        @else
                            <div class="w-11 h-11 rounded-full bg-slate-900 text-amber-400 flex items-center justify-center font-bold text-base shrink-0">
                                {{ $initial }}
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <h3 class="font-bold text-slate-900 truncate">{{ $team->name }}</h3>
                            <p class="text-xs text-slate-500 truncate">{{ $location ?: 'Location not set' }}</p>
                            <p class="text-xs text-slate-600 mt-1">Captain: <span class="font-medium">{{ $team->captain?->name ?? 'Not set' }}</span></p>
                            <div class="flex items-center gap-3 text-[11px] text-slate-500 mt-1">
                                <span>{{ $team->members_count }} players</span>
                                <span>·</span>
                                <span>{{ (int) ($team->played_matches_count ?? 0) }} matches played</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                        @if($isJoined)
                            <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">Joined</span>
                        @elseif($isMyTeam)
                            <button type="button" wire:click="addMyTeam({{ $team->id }})" class="w-full px-3 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition" @disabled($slotsFull || $entryClosed)>
                                Add My Team
                            </button>
                        @elseif($entryClosed)
                            <span class="px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 text-xs font-bold">Entries Closed</span>
                        @elseif($slotsFull)
                            <span class="px-2.5 py-1 rounded-full bg-amber-100 text-amber-800 text-xs font-bold">Slots Full</span>
                        @elseif($inviteStatus === 'pending')
                            <span class="px-2.5 py-1 rounded-full bg-blue-100 text-blue-800 text-xs font-bold">Invited, Pending</span>
                            <button type="button" wire:click="cancelInvite({{ $team->id }})" class="text-xs text-rose-600 hover:underline font-medium">Cancel Invite</button>
                        @elseif($inviteStatus === 'rejected')
                            <button type="button" wire:click="sendInvite({{ $team->id }})" class="w-full px-3 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition" @disabled(!$hasContactNumber)>
                                Invite Again
                            </button>
                        @else
                            <button type="button" wire:click="sendInvite({{ $team->id }})" class="w-full px-3 py-2 rounded-lg bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition" @disabled(!$hasContactNumber)>
                                Send Invite
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="pt-2">
            {{ $teams->links() }}
        </div>
    @endif
</div>
