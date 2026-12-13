<div class="max-w-5xl mx-auto px-4 py-8 space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Local Teams</h1>
            <p class="text-sm text-slate-600 dark:text-slate-400">Create your squad, add verified or name-only players, and manage roles.</p>
        </div>
        <a href="{{ route('local-cricket.teams.create') }}" wire:navigate
           class="inline-flex items-center justify-center px-4 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition">
            + Create Team
        </a>
    </div>

    @if (session('success'))
        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
            {{ session('success') }}
        </div>
    @endif

    <section class="space-y-3">
        <h2 class="text-lg font-semibold text-slate-800 dark:text-slate-100">My Teams</h2>
        @if ($myTeams->isEmpty())
            <div class="p-6 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-500">
                You are not part of any local team yet. Create one to get started!
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($myTeams as $team)
                    <a href="{{ route('local-cricket.teams.show', $team->slug) }}" wire:navigate
                       class="flex items-center gap-4 p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:border-emerald-500 transition">
                        @if ($team->logo_path)
                            <img src="{{ Storage::url($team->logo_path) }}" alt="{{ $team->name }}" class="w-12 h-12 rounded-full object-cover border border-slate-200">
                        @else
                            <div class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-lg">
                                {{ strtoupper(substr($team->name, 0, 2)) }}
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-slate-900 dark:text-white truncate">{{ $team->name }}</div>
                            <div class="text-xs text-slate-500">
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
    </section>

    <section class="space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <h2 class="text-lg font-semibold text-slate-800 dark:text-slate-100">All Teams</h2>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by team name, city, or state..."
                   class="w-full sm:w-72 px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-white">
        </div>

        @if ($allTeams->isEmpty())
            <div class="p-6 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-500">
                No teams found.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($allTeams as $team)
                    <a href="{{ route('local-cricket.teams.show', $team->slug) }}" wire:navigate
                       class="flex items-center gap-4 p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:border-emerald-500 transition">
                        @if ($team->logo_path)
                            <img src="{{ Storage::url($team->logo_path) }}" alt="{{ $team->name }}" class="w-12 h-12 rounded-full object-cover border border-slate-200">
                        @else
                            <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-lg">
                                {{ strtoupper(substr($team->name, 0, 2)) }}
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold text-slate-900 dark:text-white truncate">{{ $team->name }}</div>
                            <div class="text-xs text-slate-500">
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
    </section>
</div>
