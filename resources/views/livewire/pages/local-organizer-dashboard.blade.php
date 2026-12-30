<div class="min-h-screen bg-slate-50 text-slate-900">
    <div class="max-w-7xl mx-auto px-4 py-6">
        <div class="flex flex-col lg:flex-row gap-6">
            {{-- Side Navigation Panel --}}
            <aside class="w-full lg:w-64 shrink-0">
                <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4 space-y-4 lg:sticky lg:top-6">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-slate-900 truncate">
                                {{ $profile?->display_name ?? auth()->user()->name }}
                            </div>
                            @if($profile?->username)
                                <div class="text-xs text-amber-700 font-medium truncate">{{ '@' . $profile->username }}</div>
                            @else
                                <div class="text-xs text-slate-500">Organizer Panel</div>
                            @endif
                        </div>
                        <a href="{{ route('local-cricket.landing') }}" class="text-xs text-slate-500 hover:text-slate-800 shrink-0" title="Back to Local Cricket">
                            &larr; Back
                        </a>
                    </div>

                    <nav class="space-y-1">
                        <button type="button" wire:click="setSection('dashboard')"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition {{ $section === 'dashboard' ? 'bg-[#111c2d] text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                            <span>Dashboard</span>
                        </button>
                        <button type="button" wire:click="setSection('matches')"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition {{ $section === 'matches' ? 'bg-[#111c2d] text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                            <span>Organized Matches</span>
                            <span class="text-xs px-2 py-0.5 rounded-full {{ $section === 'matches' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $totalMatches }}</span>
                        </button>
                        <button type="button" wire:click="setSection('upcoming')"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition {{ $section === 'upcoming' ? 'bg-[#111c2d] text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                            <span>Upcoming Events</span>
                            <span class="text-xs px-2 py-0.5 rounded-full {{ $section === 'upcoming' ? 'bg-white/20 text-white' : 'bg-amber-50 text-amber-700' }}">{{ $upcomingCount }}</span>
                        </button>
                        <button type="button" wire:click="setSection('live')"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition {{ $section === 'live' ? 'bg-[#111c2d] text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                            <span>Live Tournaments</span>
                            <span class="text-xs px-2 py-0.5 rounded-full {{ $section === 'live' ? 'bg-white/20 text-white' : 'bg-rose-50 text-rose-700' }}">{{ $liveCount }}</span>
                        </button>
                        <button type="button" wire:click="setSection('completed')"
                            class="w-full flex items-center justify-between px-3 py-2 rounded-lg text-sm font-medium transition {{ $section === 'completed' ? 'bg-[#111c2d] text-white' : 'text-slate-700 hover:bg-slate-100' }}">
                            <span>Completed Tournaments</span>
                            <span class="text-xs px-2 py-0.5 rounded-full {{ $section === 'completed' ? 'bg-white/20 text-white' : 'bg-emerald-50 text-emerald-700' }}">{{ $completedCount }}</span>
                        </button>
                    </nav>

                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        <a href="{{ route('local-cricket.tournaments.create') }}"
                            class="w-full inline-flex items-center justify-center px-3 py-2 rounded-lg bg-amber-600 text-white text-sm font-medium hover:bg-amber-700 transition">
                            + Create New Tournament
                        </a>
                        @if($profile?->username)
                            <a href="{{ route('local-cricket.organizer.show', $profile->username) }}"
                                class="w-full inline-flex items-center justify-center px-3 py-2 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">
                                View Public Profile
                            </a>
                        @endif
                    </div>
                </div>
            </aside>

            {{-- Main Content Area --}}
            <main class="flex-1 min-w-0 space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="text-xl font-semibold text-slate-900">
                            @switch($section)
                                @case('matches') Organized Matches @break
                                @case('upcoming') Upcoming Events @break
                                @case('live') Live Tournaments @break
                                @case('completed') Completed Tournaments @break
                                @default Organizer Dashboard
                            @endswitch
                        </h1>
                        <p class="text-xs text-slate-500 mt-0.5">Manage your tournaments, events, and matches from one place.</p>
                    </div>
                    <a href="{{ route('local-cricket.tournaments.create') }}"
                        class="inline-flex items-center px-3.5 py-2 rounded-lg bg-[#111c2d] text-white text-xs font-medium hover:bg-[#253248]">
                        + Create New Tournament
                    </a>
                </div>

                @if($section === 'dashboard')
                    <div class="grid grid-cols-2 md:grid-cols-5 gap-3">
                        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4">
                            <div class="text-2xl font-semibold text-slate-900">{{ $totalTournaments }}</div>
                            <div class="text-xs text-slate-500 mt-1">Total Tournaments</div>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4">
                            <div class="text-2xl font-semibold text-amber-700">{{ $upcomingCount }}</div>
                            <div class="text-xs text-slate-500 mt-1">Upcoming</div>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4">
                            <div class="text-2xl font-semibold text-rose-700">{{ $liveCount }}</div>
                            <div class="text-xs text-slate-500 mt-1">Live</div>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4">
                            <div class="text-2xl font-semibold text-emerald-700">{{ $completedCount }}</div>
                            <div class="text-xs text-slate-500 mt-1">Completed</div>
                        </div>
                        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4">
                            <div class="text-2xl font-semibold text-slate-900">{{ $totalMatches }}</div>
                            <div class="text-xs text-slate-500 mt-1">Matches</div>
                        </div>
                    </div>

                    <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-base font-semibold text-slate-900">Recent Tournaments</h2>
                            <button type="button" wire:click="setSection('upcoming')" class="text-xs text-amber-700 font-medium hover:underline">View all</button>
                        </div>
                        @forelse($tournaments as $t)
                            <div class="flex items-center justify-between gap-3 py-3 border-b border-slate-100 last:border-0">
                                <div class="min-w-0">
                                    <a href="{{ route('local-cricket.tournaments.show', $t->slug) }}" class="text-sm font-medium text-slate-900 hover:text-amber-700 truncate block">{{ $t->name }}</a>
                                    <div class="text-xs text-slate-500">{{ $t->city }}{{ $t->city && $t->state ? ', ' : '' }}{{ $t->state }}</div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-[11px] font-medium text-slate-700 capitalize">{{ str_replace('_', ' ', $t->status) }}</span>
                                    <a href="{{ route('local-cricket.tournaments.manage', $t->slug) }}" class="px-2.5 py-1 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-50">Manage</a>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">No tournaments yet. Create your first tournament to get started.</p>
                        @endforelse
                    </div>

                    <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-base font-semibold text-slate-900">Recent Organized Matches</h2>
                            <button type="button" wire:click="setSection('matches')" class="text-xs text-amber-700 font-medium hover:underline">View all</button>
                        </div>
                        @forelse($matches as $m)
                            <a href="{{ route('local-cricket.matches.show', $m->id) }}" class="flex items-center justify-between gap-3 py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50 -mx-2 px-2 rounded-lg">
                                <div class="min-w-0">
                                    <div class="text-sm font-medium text-slate-900 truncate">{{ $m->teamA?->name ?? 'Team A' }} vs {{ $m->teamB?->name ?? 'Team B' }}</div>
                                    <div class="text-xs text-slate-500">{{ $m->tournament?->name ?? 'Match' }}</div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-[11px] font-medium text-slate-700 capitalize">{{ str_replace('_', ' ', $m->status) }}</span>
                            </a>
                        @empty
                            <p class="text-sm text-slate-500">No matches found yet.</p>
                        @endforelse
                    </div>
                @elseif($section === 'matches')
                    <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                        @forelse($matches as $m)
                            <a href="{{ route('local-cricket.matches.show', $m->id) }}" class="flex items-center justify-between gap-3 py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50 -mx-2 px-2 rounded-lg">
                                <div class="min-w-0">
                                    <div class="text-sm font-medium text-slate-900 truncate">{{ $m->teamA?->name ?? 'Team A' }} vs {{ $m->teamB?->name ?? 'Team B' }}</div>
                                    <div class="text-xs text-slate-500">{{ $m->tournament?->name ?? 'Match' }}</div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-[11px] font-medium text-slate-700 capitalize">{{ str_replace('_', ' ', $m->status) }}</span>
                            </a>
                        @empty
                            <p class="text-sm text-slate-500">No organized matches found.</p>
                        @endforelse
                        @if($matches->hasPages())
                            <div class="mt-4">{{ $matches->links() }}</div>
                        @endif
                    </div>
                @else
                    <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">
                        @forelse($tournaments as $t)
                            <div class="flex items-center justify-between gap-3 py-3 border-b border-slate-100 last:border-0">
                                <div class="min-w-0">
                                    <a href="{{ route('local-cricket.tournaments.show', $t->slug) }}" class="text-sm font-medium text-slate-900 hover:text-amber-700 truncate block">{{ $t->name }}</a>
                                    <div class="text-xs text-slate-500">{{ $t->city }}{{ $t->city && $t->state ? ', ' : '' }}{{ $t->state }}</div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-[11px] font-medium text-slate-700 capitalize">{{ str_replace('_', ' ', $t->status) }}</span>
                                    <a href="{{ route('local-cricket.tournaments.manage', $t->slug) }}" class="px-2.5 py-1 rounded-lg border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-50">Manage</a>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">No tournaments in this section yet.</p>
                        @endforelse
                        @if($tournaments->hasPages())
                            <div class="mt-4">{{ $tournaments->links() }}</div>
                        @endif
                    </div>
                @endif
            </main>
        </div>
    </div>
</div>
