<div class="min-h-screen bg-slate-950 text-slate-100 pb-24">
    <x-header />

    <main class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6 sm:space-y-8">
        <div>
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-amber-400 transition">
                â† Back to Local Cricket
            </a>
        </div>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-white">Local Teams</h1>
                <p class="text-sm text-slate-400">Create your squad, add verified or name-only players, and manage roles.</p>
            </div>
            <a href="{{ route('local-cricket.teams.create') }}" wire:navigate
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-500 px-6 py-3.5 text-sm font-extrabold text-slate-950 hover:bg-amber-400 transition">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Create Team
            </a>
        </div>

        @if (session('success'))
            <div class="rounded-xl border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-400">
                {{ session('success') }}
            </div>
        @endif

        <section class="space-y-4">
            <h2 class="text-xl sm:text-2xl font-extrabold text-white">My Teams</h2>
            @if ($myTeams->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-800 bg-slate-900 p-8 text-center space-y-3">
                    <div class="mx-auto h-12 w-12 rounded-xl bg-slate-950/70 border border-slate-800 flex items-center justify-center text-slate-400">
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                    </div>
                    <p class="text-sm text-slate-400">You are not part of any local team yet. Create one to get started.</p>
                    <a href="{{ route('local-cricket.teams.create') }}" wire:navigate
                       class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-6 py-3 text-sm font-extrabold text-slate-950 hover:bg-amber-400 transition">
                        Create Team
                    </a>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($myTeams as $team)
                        <a href="{{ route('local-cricket.teams.show', $team->slug) }}" wire:navigate
                           class="flex items-center gap-4 rounded-2xl border border-slate-800 bg-slate-900 p-5 hover:border-amber-500/40 transition">
                            @if ($team->logo_path)
                                <img src="{{ Storage::url($team->logo_path) }}" alt="{{ $team->name }}" class="w-12 h-12 rounded-xl object-cover border border-slate-800 shrink-0">
                            @else
                                <div class="w-12 h-12 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-400 flex items-center justify-center font-extrabold text-base shrink-0">
                                    {{ strtoupper(substr($team->name, 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="font-bold text-white truncate">{{ $team->name }}</div>
                                <div class="text-xs text-slate-400 mt-0.5">
                                    {{ collect([$team->city, $team->state])->filter()->implode(', ') ?: 'Location not set' }}
                                    &bull; {{ $team->active_members_count }} {{ Str::plural('player', $team->active_members_count) }}
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    Captain: {{ $team->captain?->name ?? 'N/A' }}
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif

            @if ($showInviteTeams)
                <div class="rounded-2xl border border-amber-500/30 bg-amber-500/5 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-bold text-white">Invite Teams in Your Area</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Share this link with other captains so they can log in on Cricwire, complete their profile, and register their team.</p>
                    </div>
                    <button type="button"
                            onclick="navigator.clipboard.writeText('{{ $inviteCreateTeamUrl }}'); this.innerText = 'Link Copied!'; setTimeout(() => this.innerText = 'Invite Teams', 2000);"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition shrink-0">
                        Invite Teams
                    </button>
                </div>
            @endif
        </section>

        <section class="space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-white">
                        Registered Teams in Your Area
                        @if ($userCity !== '')
                            <span class="text-amber-400">({{ $userCity }})</span>
                        @endif
                    </h2>
                    <p class="text-xs text-slate-400 mt-0.5">Showing teams registered in your profile city.</p>
                </div>
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search teams in your city..."
                       class="w-full sm:w-80 rounded-xl bg-slate-950 border border-slate-800 px-4 py-3 text-sm text-white placeholder:text-slate-500 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 outline-none">
            </div>

            @if ($userCity === '')
                <div class="rounded-2xl border border-dashed border-amber-500/30 bg-amber-500/5 p-6 text-center space-y-3">
                    <p class="text-sm text-slate-300">Add your city in your profile to see registered teams in your area.</p>
                    <a href="{{ route('more') }}" wire:navigate
                       class="inline-flex items-center gap-2 rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition">
                        Complete Your Profile
                    </a>
                </div>
            @elseif ($areaTeams->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-800 bg-slate-900 p-8 text-center space-y-3">
                    <p class="text-sm text-slate-400">No registered teams found in {{ $userCity }} yet.</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($areaTeams as $team)
                        <a href="{{ route('local-cricket.teams.show', $team->slug) }}" wire:navigate
                           class="flex items-center gap-4 rounded-2xl border border-slate-800 bg-slate-900 p-5 hover:border-amber-500/40 transition">
                            @if ($team->logo_path)
                                <img src="{{ Storage::url($team->logo_path) }}" alt="{{ $team->name }}" class="w-12 h-12 rounded-xl object-cover border border-slate-800 shrink-0">
                            @else
                                <div class="w-12 h-12 rounded-xl bg-slate-950 border border-slate-800 text-slate-300 flex items-center justify-center font-extrabold text-base shrink-0">
                                    {{ strtoupper(substr($team->name, 0, 2)) }}
                                </div>
                            @endif
                            <div class="min-w-0 flex-1">
                                <div class="font-bold text-white truncate">{{ $team->name }}</div>
                                <div class="text-xs text-slate-400 mt-0.5">
                                    {{ collect([$team->city, $team->state])->filter()->implode(', ') ?: 'Location not set' }}
                                    &bull; {{ $team->active_members_count }} {{ Str::plural('player', $team->active_members_count) }}
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    Captain: {{ $team->captain?->name ?? 'N/A' }}
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif

            @if ($showInviteTeams)
                <div class="rounded-2xl border border-amber-500/30 bg-amber-500/5 p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-sm font-bold text-white">Invite Teams in Your Area</h3>
                        <p class="text-xs text-slate-400 mt-0.5">Share this link with other captains so they can log in on Cricwire, complete their profile, and register their team.</p>
                    </div>
                    <button type="button"
                            onclick="navigator.clipboard.writeText('{{ $inviteCreateTeamUrl }}'); this.innerText = 'Link Copied!'; setTimeout(() => this.innerText = 'Invite Teams', 2000);"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-500 px-5 py-2.5 text-xs font-extrabold text-slate-950 hover:bg-amber-400 transition shrink-0">
                        Invite Teams
                    </button>
                </div>
            @endif
        </section>
    </main>

    <x-footer />
    <x-bottom-nav />
</div>
