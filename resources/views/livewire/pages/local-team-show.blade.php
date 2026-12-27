<div class="min-h-screen bg-slate-50 text-slate-900 pb-24">
    <x-header />

    <main class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6 sm:space-y-8">
        <div class="flex items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-4">
                <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700 hover:text-amber-600 transition">
                    ← Back to Local Cricket
                </a>
                <a href="{{ route('local-cricket.teams.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 hover:text-amber-600 transition">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    All Teams
                </a>
            </div>
            @if ($isMember)
                <button type="button" wire:click="leaveTeam" wire:confirm="Are you sure you want to leave this team?"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-xs font-bold text-red-700 hover:bg-red-100 transition">
                    Leave Team
                </button>
            @endif
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800">{{ session('error') }}</div>
        @endif

        {{-- Team Header with Banner --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="relative h-36 sm:h-48 w-full bg-slate-100">
                <img src="{{ $team->banner_path ? Storage::url($team->banner_path) : asset('images/default-team-banner.svg') }}"
                     alt="{{ $team->name }} Banner"
                     class="h-full w-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-900/60 via-slate-900/20 to-transparent"></div>
                @if (auth()->check() && ((int) $team->created_by === (int) auth()->id() || (int) $team->created_by_user_id === (int) auth()->id()))
                    <a href="{{ route('local-cricket.teams.edit', $team->slug) }}" wire:navigate
                       class="absolute top-3 right-3 inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white/95 backdrop-blur px-3.5 py-2 text-xs font-bold text-slate-900 shadow-sm hover:border-amber-400 hover:text-amber-700 transition">
                        Edit Team
                    </a>
                @endif
            </div>

            <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center gap-5 -mt-10 sm:-mt-12 relative">
                @if ($team->logo_path)
                    <img src="{{ Storage::url($team->logo_path) }}" alt="{{ $team->name }}" class="w-20 h-20 rounded-2xl object-cover border-2 border-white bg-slate-100 shrink-0 shadow-md">
                @else
                    <div class="w-20 h-20 rounded-2xl bg-amber-50 border-2 border-amber-300 text-amber-700 flex items-center justify-center font-extrabold text-2xl shrink-0 shadow-md">
                        {{ strtoupper(substr($team->name, 0, 2)) }}
                    </div>
                @endif
                <div class="flex-1 space-y-2 pt-4 sm:pt-4">
                    <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">{{ $team->name }}</h1>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs sm:text-sm text-slate-600">
                        <span><strong class="text-slate-900">City:</strong> {{ $team->city ?: 'Not set' }}</span>
                        <span><strong class="text-slate-900">State:</strong> {{ $team->state ?: 'Not set' }}</span>
                        <span><strong class="text-slate-900">Coach:</strong> {{ $team->coach_name ?: 'Not assigned' }}</span>
                    </div>
                    <div class="flex flex-wrap gap-3 text-xs pt-1">
                        <span class="rounded-full bg-indigo-50 border border-indigo-200 px-3 py-1 text-indigo-700 font-bold">Admin: {{ $team->admin?->name ?? $team->creator?->name ?? 'N/A' }}</span>
                        <span class="rounded-full bg-amber-50 border border-amber-200 px-3 py-1 text-amber-800 font-bold">Captain: {{ $team->captain?->name ?? 'Not assigned' }}</span>
                        <span class="rounded-full bg-slate-100 border border-slate-200 px-3 py-1 text-slate-700 font-semibold">Vice Captain: {{ $team->viceCaptain?->name ?? 'Not assigned' }}</span>
                    </div>
                    <div class="flex flex-wrap items-center gap-4 text-xs text-slate-700 pt-1">
                        <span>Played: <strong class="text-slate-900">{{ (int) $team->matches_played }}</strong></span>
                        <span>Won: <strong class="text-emerald-700">{{ (int) $team->matches_won }}</strong></span>
                        <span>Lost: <strong class="text-rose-700">{{ (int) $team->matches_lost }}</strong></span>
                    </div>
                    @if(auth()->check() && !\App\Models\TeamChallenge::isMember($team, auth()->user()))
                        <div class="pt-2">
                            <a href="{{ route('local-cricket.challenges.create', ['opponent' => $team->id]) }}"
                               class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition">
                                Challenge Team
                            </a>
                        </div>
                    @elseif(!auth()->check())
                        <div class="pt-2">
                            <a href="{{ route('google.redirect', ['intended' => route('local-cricket.challenges.create', ['opponent' => $team->id], false)]) }}"
                               class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#22C55E] hover:underline underline-offset-4">
                                Challenge Team &rarr;
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Team Role Counts --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            @foreach ($counts as $label => $count)
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 text-center">
                    <div class="text-xl font-extrabold text-slate-900">{{ $count }}</div>
                    <div class="text-xs font-medium text-slate-600 mt-0.5">{{ $label }}</div>
                </div>
            @endforeach
        </div>

        {{-- Player Invite Link --}}
        @if ($team->team_token)
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-xs text-slate-600 break-all">
                    <strong class="block text-slate-900 font-bold mb-0.5">Player Invite Link</strong>
                    {{ url('/local-cricket/join-team/' . $team->team_token) }}
                </div>
                <button type="button"
                        onclick="navigator.clipboard.writeText('{{ url('/local-cricket/join-team/' . $team->team_token) }}')"
                        class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-slate-50 px-4 py-2.5 text-xs font-bold text-slate-900 hover:border-amber-400 hover:bg-amber-50 transition shrink-0">
                    <svg class="h-4 w-4 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0 0 13.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 0 1-.75.75H9a.75.75 0 0 1-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 0 1 1.927-.184" />
                    </svg>
                    Copy Link
                </button>
            </div>

            {{-- Send Team Invite via Email --}}
            <form wire:submit.prevent="sendEmailInvite" class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 sm:p-5 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                    <div class="flex-1">
                        <label class="block text-xs font-bold text-slate-900 mb-1">Invite Friend via Email</label>
                        <input type="email"
                               wire:model="inviteEmail"
                               placeholder="friend@example.com"
                               class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-500 focus:border-amber-500 focus:outline-none" />
                        @error('inviteEmail')
                            <span class="text-xs text-rose-600 mt-1 block">{{ $message }}</span>
                        @enderror
                    </div>
                    <button type="submit"
                            class="sm:mt-5 inline-flex items-center justify-center rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition shrink-0">
                        Send Email Invite
                    </button>
                </div>
                @if($inviteEmailMessage)
                    <div class="text-xs font-bold text-emerald-700">{{ $inviteEmailMessage }}</div>
                @endif
                @if($inviteEmailError)
                    <div class="text-xs font-bold text-rose-700">{{ $inviteEmailError }}</div>
                @endif
            </form>
        @endif

        {{-- Admin / Captain: Add Players --}}
        @if ($this->canManageTeam)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Add Verified Cricwire Player --}}
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-5 space-y-3">
                    <h2 class="text-sm font-extrabold text-slate-900">Add Registered Player (Verified)</h2>
                    <div class="flex gap-2">
                        <input type="text" wire:model="playerSearch" placeholder="@username, User ID, or Email"
                               class="flex-1 rounded-xl bg-slate-50 border border-slate-300 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 outline-none">
                        <button type="button" wire:click="searchRegisteredPlayer" wire:loading.attr="disabled"
                                class="cursor-pointer rounded-xl bg-amber-500 px-4 py-2.5 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition disabled:opacity-50 disabled:cursor-not-allowed">
                            Search
                        </button>
                    </div>
                    @if ($searchError)
                        <p class="text-xs text-red-600">{{ $searchError }}</p>
                    @endif
                    @if ($previewUser)
                        <div class="p-3.5 rounded-xl border border-emerald-200 bg-emerald-50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="text-xs">
                                <div class="font-bold text-slate-900 flex items-center gap-1.5">
                                    {{ $previewUser->name }}
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">Verified</span>
                                </div>
                                <div class="text-slate-700 mt-0.5">
                                    @if ($previewUser->captain_username) {{ '@' . $previewUser->captain_username }} &bull; @endif
                                    {{ $previewUser->city ?? 'City N/A' }}
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="number" wire:model="registeredAge" min="10" max="80" placeholder="Age*" required
                                       class="w-20 rounded-xl bg-white border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-amber-500 outline-none">
                                <button type="button" wire:click="addRegisteredPlayer" wire:loading.attr="disabled"
                                        class="cursor-pointer rounded-xl bg-amber-500 px-4 py-2 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition disabled:opacity-50 disabled:cursor-not-allowed">
                                    Add
                                </button>
                            </div>
                        </div>
                        @error('registeredAge') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    @endif
                </div>

                {{-- Add Unverified Player by Name --}}
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-5 space-y-3">
                    <h2 class="text-sm font-extrabold text-slate-900">Add Unverified Player (Name Only)</h2>
                    <form wire:submit="addUnverifiedPlayer" class="space-y-3">
                        <div>
                            <input type="text" wire:model="unverifiedName" placeholder="Player full name" required
                                   class="w-full rounded-xl bg-slate-50 border border-slate-300 px-4 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 outline-none">
                            @error('unverifiedName') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <div>
                                <input type="email" wire:model="unverifiedEmail" placeholder="Email (optional)"
                                       class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 outline-none">
                                @error('unverifiedEmail') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <input type="tel" wire:model="unverifiedContactNumber" maxlength="10" placeholder="Contact number (optional)"
                                       class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 outline-none">
                                @error('unverifiedContactNumber') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-[5.5rem_1fr_auto] gap-2">
                            <input type="number" wire:model="unverifiedAge" min="10" max="80" placeholder="Age*" required
                                   class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 focus:border-amber-500 outline-none">
                            <select wire:model="unverifiedPlayingRole"
                                    class="w-full rounded-xl bg-slate-50 border border-slate-300 px-3 py-2.5 text-sm text-slate-900 focus:border-amber-500 outline-none">
                                <option value="Batsman">Batsman</option>
                                <option value="Bowler">Bowler</option>
                                <option value="All Rounder">All Rounder</option>
                                <option value="Wicket Keeper">Wicket Keeper</option>
                            </select>
                            <button type="submit" wire:loading.attr="disabled"
                                    class="cursor-pointer rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition shrink-0 disabled:opacity-50 disabled:cursor-not-allowed">
                                Add
                            </button>
                        </div>
                        @error('unverifiedAge') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        @error('unverifiedPlayingRole') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    </form>
                </div>
            </div>

            {{-- Pending Join Requests --}}
            @if ($pendingRequests->isNotEmpty())
                <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 space-y-3">
                    <h2 class="text-sm font-extrabold text-amber-800">Pending Join Requests ({{ $pendingRequests->count() }})</h2>
                    <div class="divide-y divide-amber-200">
                        @foreach ($pendingRequests as $req)
                            <div class="py-2.5 flex items-center justify-between gap-3 text-sm">
                                <div>
                                    <span class="font-bold text-slate-900">{{ $req->user?->name ?? $req->player_name }}</span>
                                    <span class="text-xs text-slate-600 ml-2">{{ $req->user?->city ?? '' }}</span>
                                </div>
                                <div class="flex gap-2">
                                    <button type="button" wire:click="approveRequest({{ $req->id }})" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-extrabold text-slate-900 hover:bg-emerald-700 transition">Approve</button>
                                    <button type="button" wire:click="rejectRequest({{ $req->id }})" class="rounded-lg bg-red-50 border border-red-200 px-3 py-1.5 text-xs font-bold text-red-700 hover:bg-red-100 transition">Reject</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif

        {{-- Squad List --}}
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-5 space-y-4">
            <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900">Squad ({{ $activeMembers->count() }} / 15)</h2>
            <div class="divide-y divide-slate-200">
                @forelse ($activeMembers as $member)
                    @php
                        $isVerified = $member->is_verified && $member->user_id !== null;
                        $displayName = $member->user?->name ?? $member->player_name;
                        $handle = $member->user?->captain_username ? '@' . $member->user->captain_username : null;
                        $isAdminMember = (bool) $member->is_admin || ($member->user_id && $team->isAdminUserId((int) $member->user_id));
                        $roleBadge = match ($member->role_in_team) {
                            'captain' => 'Captain',
                            'vice_captain' => 'Vice Captain',
                            default => 'Player',
                        };
                    @endphp
                    <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="h-10 w-10 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-center text-xs font-extrabold text-amber-700 shrink-0">
                                {{ strtoupper(substr($displayName, 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    @if($member->user_id)
                                        <a href="{{ route('local-cricket.players.show', ['identifier' => $member->user?->captain_username ?: $member->user_id]) }}" wire:navigate class="font-bold text-slate-900 hover:text-emerald-700 hover:underline underline-offset-4">
                                            {{ $displayName }}
                                        </a>
                                    @else
                                        <span class="font-bold text-slate-900">{{ $displayName }}</span>
                                    @endif
                                    @if ($handle)
                                        <span class="text-xs text-slate-600">{{ $handle }}</span>
                                    @endif
                                    @if ($isVerified)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-bold">Verified</span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-semibold">Not joined yet</span>
                                    @endif
                                    @if ($isAdminMember)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 border border-indigo-200 text-indigo-700">
                                            Admin
                                        </span>
                                    @endif
                                    @if ($member->role_in_team !== 'player' || !$isAdminMember)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold
                                            {{ $member->role_in_team === 'captain' ? 'bg-amber-50 border border-amber-200 text-amber-800' : ($member->role_in_team === 'vice_captain' ? 'bg-emerald-50 border border-emerald-200 text-emerald-700' : 'bg-slate-100 text-slate-700') }}">
                                            {{ $roleBadge }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-600 mt-0.5">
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
                        </div>

                        @if ($this->canManageTeam && $member->role_in_team !== 'captain')
                            @php($canLead = (bool) ($member->user_id && $member->is_verified && $member->user?->phone_verified_at))
                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if (! $member->user_id && $member->contact_number)
                                    @if ($member->invite_token && ! $member->isInviteUsed() && ! $member->isInviteExpired())
                                        @php($claimUrl = url('/claim/' . $member->invite_token))
                                        @php($waText = rawurlencode("Hi {$displayName}, you have been added to {$team->name} on Cricwire. Claim your player profile here: {$claimUrl}"))
                                        <a href="https://wa.me/91{{ $member->contact_number }}?text={{ $waText }}"
                                           target="_blank" rel="noopener noreferrer"
                                           class="inline-flex items-center gap-1 rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-100 transition">
                                            Share invite on WhatsApp
                                        </a>
                                    @else
                                        <button type="button" wire:click="regenerateInviteLink({{ $member->id }})"
                                                class="cursor-pointer rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-bold text-emerald-700 hover:bg-emerald-100 transition">
                                            New WhatsApp Invite
                                        </button>
                                    @endif
                                @endif
                                @if ($member->role_in_team !== 'vice_captain')
                                    <button type="button" wire:click="makeViceCaptain({{ $member->id }})"
                                            @disabled(! $canLead)
                                            title="{{ $canLead ? 'Assign as Vice Captain' : 'Only OTP-verified players can be assigned as Captain or Vice Captain' }}"
                                            class="rounded-lg border px-3 py-1.5 text-xs font-bold transition {{ $canLead ? 'cursor-pointer border-slate-300 bg-slate-50 text-slate-900 hover:border-amber-400 hover:bg-amber-50' : 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-500' }}">
                                        Make Vice Captain
                                    </button>
                                @endif
                                <button type="button" wire:click="transferCaptain({{ $member->id }})"
                                        wire:confirm="Assign {{ $displayName }} as Captain?"
                                        @disabled(! $canLead)
                                        title="{{ $canLead ? 'Assign Captain Role' : 'Only OTP-verified players can be assigned as Captain or Vice Captain' }}"
                                        class="rounded-lg border px-3 py-1.5 text-xs font-bold transition {{ $canLead ? 'cursor-pointer border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-500' }}">
                                    Make Captain
                                </button>
                                @if (! $isAdminMember)
                                    <button type="button" wire:click="removeMember({{ $member->id }})"
                                            wire:confirm="Remove {{ $displayName }} from the team?"
                                            class="cursor-pointer rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-bold text-red-700 hover:bg-red-100 transition">
                                        Remove
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="py-8 text-center space-y-2">
                        <p class="text-sm text-slate-600">No players in this team yet.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </main>

    <x-footer />
    <x-bottom-nav />
</div>
