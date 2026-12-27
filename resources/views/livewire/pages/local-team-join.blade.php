<div class="min-h-screen bg-slate-50 text-slate-900 pb-24">
    <x-header />
    <main class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6 sm:space-y-8">
    <div class="max-w-3xl mx-auto">
        <div class="mb-4">
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-amber-400 transition">
                ← Back to Local Cricket
            </a>
        </div>
        @if ($isPlayerInvite && $team)
            <div class="mb-6">
                <a href="{{ route('local-cricket.teams.index') }}" class="text-xs text-amber-400 hover:underline">&larr; All Local Teams</a>
                <h1 class="text-2xl font-bold text-slate-900 mt-2">Join {{ $team->name }}</h1>
                <p class="text-sm text-slate-400">
                    Captain: {{ $team->captain?->name ?? 'N/A' }}
                    @if ($team->city || $team->state)
                        &bull; {{ collect([$team->city, $team->state])->filter()->implode(', ') }}
                    @endif
                </p>
            </div>

            @if (session()->has('success'))
                <div class="mb-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-300">
                    {{ session('success') }}
                </div>
            @endif

            <div class="p-6 rounded-xl border border-slate-200 bg-white space-y-4">
                @if ($joinStatus === 'active')
                    <p class="text-sm text-emerald-300 font-medium">You are already an active member of this team.</p>
                    <a href="{{ route('local-cricket.teams.show', $team->slug) }}" class="inline-block px-4 py-2 rounded-lg bg-emerald-600 text-slate-900 text-sm font-semibold">View Team</a>
                @elseif ($joinStatus === 'pending')
                    <p class="text-sm text-amber-300 font-medium">Your join request is pending approval from the team captain.</p>
                @elseif ($isSquadFull)
                    <div class="rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300 font-medium">
                        Sorry, squad is already full (maximum 15 players).
                    </div>
                    <div class="flex flex-wrap gap-3 pt-1">
                        <a href="{{ route('local-cricket.teams.show', $team->slug) }}" wire:navigate
                           class="inline-flex items-center justify-center rounded-lg bg-amber-500 px-4 py-2 text-sm font-bold text-slate-950 hover:bg-amber-400 transition">
                            View Team
                        </a>
                        <a href="{{ route('local-cricket.teams.index') }}" wire:navigate
                           class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-slate-50 px-4 py-2 text-sm font-bold text-slate-900 hover:border-amber-400/50 transition">
                            Browse More Teams
                        </a>
                    </div>
                @else
                    <p class="text-sm text-slate-300">Click below to send a request to join <strong>{{ $team->name }}</strong>.</p>
                    <button type="button" wire:click="requestToJoinTeam" class="px-5 py-2.5 rounded-lg bg-emerald-600 text-slate-900 text-sm font-semibold hover:bg-emerald-700">
                        Request to Join Team
                    </button>
                @endif
            </div>
        @else
        <div class="mb-6">
            <a href="{{ route('local-cricket.tournaments.show', $invite->tournament->slug) }}" class="text-xs text-amber-400 hover:underline">
                &larr; Back to {{ $invite->tournament->name }}
            </a>
            <h1 class="text-2xl font-bold text-slate-900 mt-2">Team Slot: {{ $invite->team_slot_name }}</h1>
            <p class="text-sm text-slate-400">Tournament: {{ $invite->tournament->name }}</p>
        </div>

        @if (session()->has('success'))
            <div class="mb-4 rounded-xl bg-emerald-500/10 border border-emerald-500/30 px-4 py-3 text-sm text-emerald-300">
                {{ session('success') }}
            </div>
        @endif

        @error('invite')
            <div class="mb-4 rounded-xl bg-rose-500/10 border border-rose-500/30 px-4 py-3 text-sm text-rose-300">
                {{ $message }}
            </div>
        @enderror

        @if ($invite->status === 'pending')
            <div class="bg-white border border-slate-200 rounded-2xl p-6 text-center space-y-4">
                <p class="text-slate-300 text-sm">You have been invited to manage the team slot <strong class="text-slate-900">{{ $invite->team_slot_name }}</strong>.</p>
                <button wire:click="acceptInvite" class="px-6 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-semibold text-sm">
                    Accept Team Slot
                </button>
            </div>
        @elseif ($invite->invited_creator_id === auth()->id())
            <div class="space-y-6">
                @if ($invite->status === 'rejected')
                    <div class="rounded-xl bg-rose-500/10 border border-rose-500/30 p-4 text-sm text-rose-300">
                        <strong>Rejected by Organizer:</strong> {{ $invite->rejection_reason ?: 'Please update your squad and resubmit.' }}
                    </div>
                @elseif ($invite->status === 'submitted')
                    <div class="rounded-xl bg-amber-500/10 border border-amber-500/30 p-4 text-sm text-amber-300">
                        Team submitted! Waiting for Organizer approval.
                    </div>
                @elseif ($invite->status === 'approved')
                    <div class="rounded-xl bg-emerald-500/10 border border-emerald-500/30 p-4 text-sm text-emerald-300">
                        Team Approved! Your team is now in the tournament fixtures &amp; points table.
                    </div>
                @endif

                @if (in_array($invite->status, ['accepted', 'rejected']))
                    <div class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
                        <h2 class="text-lg font-semibold text-slate-900">Add Players</h2>
                        <input type="text" wire:model.live.debounce.300ms="playerSearch" placeholder="Search by captain_username or name..." class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900">

                        @if ($searchResults->isNotEmpty())
                            <div class="divide-y divide-slate-800 border border-slate-200 rounded-xl bg-slate-50">
                                @foreach ($searchResults as $user)
                                    <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                                        <div>
                                            <span class="text-slate-900 font-medium">{{ $user->name }}</span>
                                            @if ($user->captain_username)
                                                <span class="text-xs text-slate-400 ml-2">@{{ $user->captain_username }}</span>
                                            @endif
                                        </div>
                                        <button wire:click="addPlayer({{ $user->id }})" class="px-3 py-1 rounded-lg bg-emerald-500/20 text-emerald-300 hover:bg-emerald-500/30 text-xs font-semibold">
                                            + Add
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="space-y-2 pt-2">
                            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-400">Squad ({{ $members->count() }})</h3>
                            @forelse ($members as $member)
                                <div class="flex items-center justify-between px-3.5 py-2 rounded-xl bg-slate-50 border border-slate-200 text-sm">
                                    <span class="text-slate-200">{{ $member->user->name ?? 'Player' }}</span>
                                    <button wire:click="removePlayer({{ $member->id }})" class="text-xs text-rose-400 hover:underline">Remove</button>
                                </div>
                            @empty
                                <p class="text-xs text-slate-500">No players added yet.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
                        <h2 class="text-lg font-semibold text-slate-900">Team Roles &amp; Submit</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Captain *</label>
                                <select wire:model="captainUserId" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900">
                                    <option value="">Select Captain</option>
                                    @foreach ($members as $member)
                                        <option value="{{ $member->user_id }}">{{ $member->user->name }}</option>
                                    @endforeach
                                </select>
                                @error('captainUserId') <p class="text-xs text-rose-400 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Vice Captain (Optional)</label>
                                <select wire:model="viceCaptainUserId" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900">
                                    <option value="">None</option>
                                    @foreach ($members as $member)
                                        <option value="{{ $member->user_id }}">{{ $member->user->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Coach Name (Optional)</label>
                            <input type="text" wire:model="coachName" placeholder="e.g. Coach Sharma" class="w-full rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2.5 text-sm text-slate-900">
                        </div>

                        <button wire:click="submitToOrganizer" class="w-full py-3 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-sm">
                            Submit to Organizer
                        </button>
                    </div>
                @endif
            </div>
        @else
            <div class="bg-white border border-slate-200 rounded-2xl p-6 text-center text-sm text-slate-400">
                This team slot is currently managed by another creator.
            </div>
        @endif
        @endif
    </div>
    </main>
    <x-footer />
    <x-bottom-nav />
</div>
