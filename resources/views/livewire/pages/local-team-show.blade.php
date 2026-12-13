<div class="max-w-5xl mx-auto px-4 py-8 space-y-6">
    <div class="flex items-center justify-between">
        <a href="{{ route('local-cricket.teams.index') }}" wire:navigate class="text-sm text-emerald-600 hover:underline">&larr; All Teams</a>
        @if ($isMember)
            <button type="button" wire:click="leaveTeam" wire:confirm="Are you sure you want to leave this team?"
                    class="px-3 py-1.5 rounded-lg border border-red-300 text-red-600 text-xs font-semibold hover:bg-red-50 transition">
                Leave Team
            </button>
        @endif
    </div>

    @if (session('success'))
        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">{{ session('error') }}</div>
    @endif

    {{-- Team Header --}}
    <div class="p-6 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 flex flex-col sm:flex-row sm:items-center gap-5">
        @if ($team->logo_path)
            <img src="{{ Storage::url($team->logo_path) }}" alt="{{ $team->name }}" class="w-20 h-20 rounded-full object-cover border border-slate-200">
        @else
            <div class="w-20 h-20 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-2xl">
                {{ strtoupper(substr($team->name, 0, 2)) }}
            </div>
        @endif
        <div class="flex-1 space-y-1">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ $team->name }}</h1>
            <p class="text-sm text-slate-500">
                {{ collect([$team->city, $team->state])->filter()->implode(', ') ?: 'Location not set' }}
                @if ($team->coach_name)
                    &bull; Coach: {{ $team->coach_name }}
                @endif
            </p>
            <div class="flex flex-wrap gap-3 text-xs text-slate-600 dark:text-slate-300 pt-1">
                <span><strong>Captain:</strong> {{ $team->captain?->name ?? 'N/A' }}</span>
                <span><strong>Vice Captain:</strong> {{ $team->viceCaptain?->name ?? 'Not assigned' }}</span>
            </div>
        </div>
    </div>

    {{-- Team Role Counts --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
        @foreach ($counts as $label => $count)
            <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-center">
                <div class="text-xl font-bold text-slate-900 dark:text-white">{{ $count }}</div>
                <div class="text-xs text-slate-500">{{ $label }}</div>
            </div>
        @endforeach
    </div>

    {{-- Player Invite Link --}}
    @if ($team->team_token)
        <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-xs text-slate-600 dark:text-slate-300 break-all">
                <strong class="block text-slate-800 dark:text-slate-100 mb-0.5">Player Invite Link</strong>
                {{ url('/local-cricket/join-team/' . $team->team_token) }}
            </div>
            <button type="button"
                    onclick="navigator.clipboard.writeText('{{ url('/local-cricket/join-team/' . $team->team_token) }}')"
                    class="px-3 py-1.5 rounded-lg bg-slate-800 text-white text-xs font-semibold hover:bg-slate-700 shrink-0">
                Copy Link
            </button>
        </div>
    @endif

    {{-- Captain: Add Players --}}
    @if ($this->isCaptain)
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            {{-- Add Verified Cricwire Player --}}
            <div class="p-5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 space-y-3">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Add Registered Player (Verified)</h2>
                <div class="flex gap-2">
                    <input type="text" wire:model="playerSearch" placeholder="Username, User ID, or Email"
                           class="flex-1 px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-white">
                    <button type="button" wire:click="searchRegisteredPlayer"
                            class="px-3 py-2 rounded-lg bg-slate-800 text-white text-xs font-semibold hover:bg-slate-700">
                        Search
                    </button>
                </div>
                @if ($searchError)
                    <p class="text-xs text-red-500">{{ $searchError }}</p>
                @endif
                @if ($previewUser)
                    <div class="p-3 rounded-lg border border-emerald-200 bg-emerald-50/60 flex items-center justify-between gap-3">
                        <div class="text-xs">
                            <div class="font-semibold text-slate-900 flex items-center gap-1">
                                {{ $previewUser->name }}
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-semibold">&#10003; Verified</span>
                            </div>
                            <div class="text-slate-600">
                                @if ($previewUser->captain_username) {{ '@' . $previewUser->captain_username }} &bull; @endif
                                {{ $previewUser->city ?? 'City N/A' }}
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="number" wire:model="registeredAge" min="10" max="80" placeholder="Age*" required
                                   class="w-20 px-2 py-1.5 rounded-lg border border-slate-300 text-xs bg-white text-slate-900">
                            <button type="button" wire:click="addRegisteredPlayer"
                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">
                                Add
                            </button>
                        </div>
                    </div>
                    @error('registeredAge') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                @endif
            </div>

            {{-- Add Unverified Player by Name --}}
            <div class="p-5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 space-y-3">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Add Unverified Player (Name Only)</h2>
                <form wire:submit="addUnverifiedPlayer" class="space-y-2">
                    <input type="text" wire:model="unverifiedName" placeholder="Player full name" required
                           class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-white">
                    <div class="flex gap-2">
                        <input type="number" wire:model="unverifiedAge" min="10" max="80" placeholder="Age*" required
                               class="w-24 px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-white">
                        <select wire:model="unverifiedPlayingRole"
                                class="flex-1 px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-sm text-slate-900 dark:text-white">
                            <option value="Batsman">Batsman</option>
                            <option value="Bowler">Bowler</option>
                            <option value="All Rounder">All Rounder</option>
                            <option value="Wicket Keeper">Wicket Keeper</option>
                        </select>
                        <button type="submit"
                                class="px-4 py-2 rounded-lg bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">
                            Add Name
                        </button>
                    </div>
                    @error('unverifiedAge') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                </form>
            </div>
        </div>

        {{-- Pending Join Requests --}}
        @if ($pendingRequests->isNotEmpty())
            <div class="p-5 rounded-xl border border-amber-200 bg-amber-50/50 space-y-3">
                <h2 class="text-sm font-semibold text-amber-900">Pending Join Requests ({{ $pendingRequests->count() }})</h2>
                <div class="divide-y divide-amber-200/70">
                    @foreach ($pendingRequests as $req)
                        <div class="py-2 flex items-center justify-between gap-3 text-sm">
                            <div>
                                <span class="font-medium text-slate-900">{{ $req->user?->name ?? $req->player_name }}</span>
                                <span class="text-xs text-slate-500 ml-2">{{ $req->user?->city ?? '' }}</span>
                            </div>
                            <div class="flex gap-2">
                                <button type="button" wire:click="approveRequest({{ $req->id }})" class="px-2.5 py-1 rounded bg-emerald-600 text-white text-xs font-semibold">Approve</button>
                                <button type="button" wire:click="rejectRequest({{ $req->id }})" class="px-2.5 py-1 rounded bg-red-600 text-white text-xs font-semibold">Reject</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    @endif

    {{-- Squad List --}}
    <div class="p-5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 space-y-3">
        <h2 class="text-lg font-semibold text-slate-900 dark:text-white">Squad ({{ $activeMembers->count() }} / 15)</h2>
        <div class="divide-y divide-slate-200 dark:divide-slate-700">
            @forelse ($activeMembers as $member)
                @php
                    $isVerified = $member->is_verified && $member->user_id !== null;
                    $displayName = $member->user?->name ?? $member->player_name;
                    $roleBadge = match ($member->role_in_team) {
                        'captain' => 'Captain',
                        'vice_captain' => 'Vice Captain',
                        default => 'Player',
                    };
                @endphp
                <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-semibold text-slate-900 dark:text-white">{{ $displayName }}</span>
                            @if ($isVerified)
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 text-[10px] font-semibold" title="Verified Cricwire User">&#10003; Verified</span>
                            @else
                                <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-medium">Unverified</span>
                            @endif
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold
                                {{ $member->role_in_team === 'captain' ? 'bg-amber-100 text-amber-800' : ($member->role_in_team === 'vice_captain' ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-700') }}">
                                {{ $roleBadge }}
                            </span>
                        </div>
                        <div class="text-xs text-slate-500 mt-0.5">
                            @if ($member->age)
                                Age: {{ $member->age }} &bull;
                            @endif
                            @if ($isVerified)
                                {{ collect([$member->user?->batting_style, $member->user?->bowling_style, $member->user?->city])->filter()->implode(' • ') ?: 'Profile details not set' }}
                            @else
                                {{ $member->playing_role ?: 'Player' }}
                            @endif
                        </div>
                    </div>

                    @if ($this->isCaptain && $member->role_in_team !== 'captain')
                        <div class="flex flex-wrap gap-2">
                            @if ($member->role_in_team !== 'vice_captain')
                                <button type="button" wire:click="makeViceCaptain({{ $member->id }})"
                                        class="px-2.5 py-1 rounded border border-sky-300 text-sky-700 text-xs font-medium hover:bg-sky-50">
                                    Make Vice Captain
                                </button>
                            @endif
                            <button type="button" wire:click="transferCaptain({{ $member->id }})"
                                    wire:confirm="Transfer captaincy to {{ $displayName }}?"
                                    class="px-2.5 py-1 rounded border border-amber-300 text-amber-700 text-xs font-medium hover:bg-amber-50">
                                Transfer Captain
                            </button>
                            <button type="button" wire:click="removeMember({{ $member->id }})"
                                    wire:confirm="Remove {{ $displayName }} from the team?"
                                    class="px-2.5 py-1 rounded border border-red-300 text-red-600 text-xs font-medium hover:bg-red-50">
                                Remove
                            </button>
                        </div>
                    @endif
                </div>
            @empty
                <p class="py-4 text-sm text-slate-500">No players in this team yet.</p>
            @endforelse
        </div>
    </div>
</div>
