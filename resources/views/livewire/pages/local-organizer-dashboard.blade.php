<div x-data="{ sidebarOpen: false, switchModalOpen: false }" class="min-h-screen bg-slate-100/80 text-slate-900">
    {{-- Mobile Sidebar Overlay --}}
    <div x-show="sidebarOpen" x-transition.opacity @click="sidebarOpen = false" class="fixed inset-0 z-[55] bg-slate-900/50 backdrop-blur-sm lg:hidden" style="display: none;"></div>

    <div class="flex min-h-screen">
        {{-- Sidebar --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-[60] w-64 bg-[#111c2d] text-slate-100 flex flex-col transition-transform duration-200 ease-in-out lg:static lg:z-auto shadow-xl">
            {{-- Brand / Profile Header --}}
            <div class="h-16 px-5 flex items-center justify-between border-b border-white/10 shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    @if($profile?->avatar)
                        <img src="{{ \Illuminate\Support\Str::startsWith($profile->avatar, ['http://', 'https://']) ? $profile->avatar : \Illuminate\Support\Facades\Storage::disk('public')->url($profile->avatar) }}"
                            alt="{{ $profile->display_name }}" class="w-9 h-9 rounded-full object-cover ring-2 ring-amber-500/40 shrink-0" />
                    @else
                        <div class="w-9 h-9 rounded-full bg-amber-500/20 text-amber-400 flex items-center justify-center font-bold text-sm shrink-0">
                            {{ strtoupper(substr($profile?->display_name ?? auth()->user()->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-white truncate">{{ $profile?->display_name ?? auth()->user()->name }}</div>
                        <div class="text-[11px] text-amber-400 truncate">{{ $profile?->username ? '@' . $profile->username : 'Organizer Panel' }}</div>
                    </div>
                </div>
                <button type="button" @click="sidebarOpen = false" class="lg:hidden text-slate-400 hover:text-white p-1">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            {{-- Navigation Links --}}
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
                <div class="px-3 pb-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Overview</div>

                <button type="button" wire:click="setSection('dashboard')" @click="sidebarOpen = false"
                    class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ $section === 'dashboard' ? 'bg-amber-500 text-slate-950 shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                    <span>Dashboard</span>
                </button>

                <button type="button" wire:click="setSection('matches')" @click="sidebarOpen = false"
                    class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg text-[13px] font-medium transition {{ $section === 'matches' ? 'bg-amber-500 text-slate-950 shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <span class="flex items-center gap-3 min-w-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                        <span class="truncate">Organized Matches</span>
                    </span>
                    <span class="text-[11px] px-2 py-0.5 rounded-full shrink-0 {{ $section === 'matches' ? 'bg-slate-950/15 text-slate-950' : 'bg-white/10 text-slate-300' }}">{{ $totalMatches }}</span>
                </button>

                <div class="px-3 pt-4 pb-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Tournaments</div>

                <button type="button" wire:click="setSection('upcoming')" @click="sidebarOpen = false"
                    class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium transition {{ $section === 'upcoming' ? 'bg-amber-500 text-slate-950 shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span>Upcoming Events</span>
                    </span>
                    <span class="text-[11px] px-2 py-0.5 rounded-full {{ $section === 'upcoming' ? 'bg-slate-950/15 text-slate-950' : 'bg-amber-500/20 text-amber-300' }}">{{ $upcomingCount }}</span>
                </button>

                <button type="button" wire:click="setSection('live')" @click="sidebarOpen = false"
                    class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium transition {{ $section === 'live' ? 'bg-amber-500 text-slate-950 shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                        <span>Live Tournaments</span>
                    </span>
                    <span class="text-[11px] px-2 py-0.5 rounded-full {{ $section === 'live' ? 'bg-slate-950/15 text-slate-950' : 'bg-rose-500/20 text-rose-300' }}">{{ $liveCount }}</span>
                </button>

                <button type="button" wire:click="setSection('completed')" @click="sidebarOpen = false"
                    class="w-full flex items-center justify-between px-3 py-2.5 rounded-lg text-sm font-medium transition {{ $section === 'completed' ? 'bg-amber-500 text-slate-950 shadow-sm' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <span class="flex items-center gap-3">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                        <span>Completed</span>
                    </span>
                    <span class="text-[11px] px-2 py-0.5 rounded-full {{ $section === 'completed' ? 'bg-slate-950/15 text-slate-950' : 'bg-emerald-500/20 text-emerald-300' }}">{{ $completedCount }}</span>
                </button>

                <div class="px-3 pt-4 pb-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Actions</div>

                <a href="{{ route('local-cricket.my-tournaments') }}"
                    class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:bg-white/10 hover:text-white transition">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
                    <span>My Tournaments</span>
                </a>

                <a href="{{ route('local-cricket.tournaments.create') }}"
                    class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-amber-300 hover:bg-amber-500/15 transition">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                    <span>Create Tournament</span>
                </a>

                <a href="{{ route('local-cricket.organizer.edit') }}"
                    class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-slate-300 hover:bg-white/10 hover:text-white transition">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                    <span>Edit Organizer Profile</span>
                </a>
            </nav>

            {{-- Bottom Switch Profile Button --}}
            <div class="p-3 pb-24 lg:pb-3 border-t border-white/10 space-y-2 shrink-0">
                <button type="button" @click="switchModalOpen = true"
                    class="w-full flex items-center justify-center gap-2 px-3 py-2.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-medium transition">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
                    <span>Switch Profile</span>
                </button>
                <a href="{{ route('local-cricket.landing') }}"
                    class="w-full flex items-center justify-center px-3 py-1.5 text-[11px] text-slate-400 hover:text-white transition">
                    &larr; Back to Local Cricket
                </a>
            </div>
        </aside>

        {{-- Main Column --}}
        <div class="flex-1 flex flex-col min-w-0">
            {{-- Topbar --}}
            <header class="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4 shadow-sm sticky top-0 z-30">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" @click="sidebarOpen = true" class="lg:hidden p-2 rounded-lg text-slate-600 hover:bg-slate-100">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
                    </button>
                    <h1 class="text-lg font-semibold text-slate-900 truncate">
                        @switch($section)
                            @case('matches') Organized Matches @break
                            @case('upcoming') Upcoming Events @break
                            @case('live') Live Tournaments @break
                            @case('completed') Completed Tournaments @break
                            @default Organizer Dashboard
                        @endswitch
                    </h1>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if($profile?->username)
                        <a href="{{ route('local-cricket.organizer.show', $profile->username) }}"
                            class="hidden sm:inline-flex items-center px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 shadow-sm">
                            Public Profile
                        </a>
                    @endif
                    <a href="{{ route('local-cricket.tournaments.create') }}"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-[#111c2d] text-white text-xs font-medium hover:bg-[#253248] shadow-sm transition">
                        <span>+ Create Tournament</span>
                    </a>
                </div>
            </header>

            {{-- Page Content --}}
            <main class="flex-1 p-4 sm:p-6 space-y-6">
                @if(session('success'))
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-sm">
                        {{ session('success') }}
                    </div>
                @endif

                @if($section === 'dashboard')
                    {{-- Stat Cards --}}
                    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                        <div class="bg-white border border-slate-200/80 rounded-xl shadow-md hover:shadow-lg transition p-5">
                            <div class="text-xs font-medium text-slate-500">Total Tournaments</div>
                            <div class="text-3xl font-bold text-slate-900 mt-2">{{ $totalTournaments }}</div>
                        </div>
                        <div class="bg-white border border-slate-200/80 rounded-xl shadow-md hover:shadow-lg transition p-5">
                            <div class="text-xs font-medium text-slate-500">Upcoming</div>
                            <div class="text-3xl font-bold text-amber-600 mt-2">{{ $upcomingCount }}</div>
                        </div>
                        <div class="bg-white border border-slate-200/80 rounded-xl shadow-md hover:shadow-lg transition p-5">
                            <div class="text-xs font-medium text-slate-500">Live Now</div>
                            <div class="text-3xl font-bold text-rose-600 mt-2">{{ $liveCount }}</div>
                        </div>
                        <div class="bg-white border border-slate-200/80 rounded-xl shadow-md hover:shadow-lg transition p-5">
                            <div class="text-xs font-medium text-slate-500">Completed</div>
                            <div class="text-3xl font-bold text-emerald-600 mt-2">{{ $completedCount }}</div>
                        </div>
                        <div class="bg-white border border-slate-200/80 rounded-xl shadow-md hover:shadow-lg transition p-5">
                            <div class="text-xs font-medium text-slate-500">Matches</div>
                            <div class="text-3xl font-bold text-slate-900 mt-2">{{ $totalMatches }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                        {{-- Recent Tournaments --}}
                        <div class="bg-white border border-slate-200/80 rounded-xl shadow-md p-5">
                            <div class="flex items-center justify-between mb-4">
                                <h2 class="text-base font-semibold text-slate-900">Recent Tournaments</h2>
                                <button type="button" wire:click="setSection('upcoming')" class="text-xs text-amber-700 font-medium hover:underline">View all &rarr;</button>
                            </div>
                            @forelse($tournaments as $t)
                                <div class="flex items-center justify-between gap-3 py-3 border-b border-slate-100 last:border-0">
                                    <div class="min-w-0">
                                        <a href="{{ route('local-cricket.tournaments.show', $t->slug) }}" class="text-sm font-medium text-slate-900 hover:text-amber-700 truncate block">{{ $t->name }}</a>
                                        <div class="text-xs text-slate-500">{{ $t->city }}{{ $t->city && $t->state ? ', ' : '' }}{{ $t->state }}</div>
                                    </div>
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <span class="px-2 py-0.5 rounded-full bg-slate-100 text-[11px] font-medium text-slate-700 capitalize">{{ str_replace('_', ' ', $t->status) }}</span>
                                        <a href="{{ route('local-cricket.tournaments.show', $t->slug) }}" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50">View</a>
                                        <a href="{{ route('local-cricket.tournaments.edit', $t->slug) }}" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50">Edit</a>
                                        <a href="{{ route('local-cricket.tournaments.manage', $t->slug) }}" class="px-2.5 py-1 rounded-lg bg-[#111c2d] text-white text-xs font-medium hover:bg-[#253248]">Manage</a>
                                    </div>
                                </div>
                            @empty
                                <p class="text-sm text-slate-500 py-4 text-center">No tournaments yet. Click <strong>Create Tournament</strong> to get started.</p>
                            @endforelse
                        </div>

                        {{-- Recent Matches --}}
                        <div class="bg-white border border-slate-200/80 rounded-xl shadow-md p-5">
                            <div class="flex items-center justify-between mb-4">
                                <h2 class="text-base font-semibold text-slate-900">Recent Organized Matches</h2>
                                <button type="button" wire:click="setSection('matches')" class="text-xs text-amber-700 font-medium hover:underline">View all &rarr;</button>
                            </div>
                            @forelse($matches as $m)
                                <a href="{{ route('local-cricket.matches.show', $m->id) }}" class="flex items-center justify-between gap-3 py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50 -mx-2 px-2 rounded-lg transition">
                                    <div class="min-w-0">
                                        <div class="text-sm font-medium text-slate-900 truncate">{{ $m->teamA?->name ?? 'Team A' }} vs {{ $m->teamB?->name ?? 'Team B' }}</div>
                                        <div class="text-xs text-slate-500">{{ $m->tournament?->name ?? 'Match' }}</div>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-[11px] font-medium text-slate-700 capitalize shrink-0">{{ str_replace('_', ' ', $m->status) }}</span>
                                </a>
                            @empty
                                <p class="text-sm text-slate-500 py-4 text-center">No matches found yet.</p>
                            @endforelse
                        </div>
                    </div>
                @elseif($section === 'matches')
                    <div class="bg-white border border-slate-200/80 rounded-xl shadow-md p-5">
                        @forelse($matches as $m)
                            <a href="{{ route('local-cricket.matches.show', $m->id) }}" class="flex items-center justify-between gap-3 py-3.5 border-b border-slate-100 last:border-0 hover:bg-slate-50 -mx-2 px-2 rounded-lg transition">
                                <div class="min-w-0">
                                    <div class="text-sm font-medium text-slate-900 truncate">{{ $m->teamA?->name ?? 'Team A' }} vs {{ $m->teamB?->name ?? 'Team B' }}</div>
                                    <div class="text-xs text-slate-500">{{ $m->tournament?->name ?? 'Match' }}</div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-[11px] font-medium text-slate-700 capitalize">{{ str_replace('_', ' ', $m->status) }}</span>
                            </a>
                        @empty
                            <p class="text-sm text-slate-500 py-6 text-center">No organized matches found.</p>
                        @endforelse
                        @if($matches->hasPages())
                            <div class="mt-4">{{ $matches->links() }}</div>
                        @endif
                    </div>
                @else
                    <div class="bg-white border border-slate-200/80 rounded-xl shadow-md p-5">
                        @forelse($tournaments as $t)
                            <div class="flex items-center justify-between gap-3 py-3.5 border-b border-slate-100 last:border-0">
                                <div class="min-w-0">
                                    <a href="{{ route('local-cricket.tournaments.show', $t->slug) }}" class="text-sm font-medium text-slate-900 hover:text-amber-700 truncate block">{{ $t->name }}</a>
                                    <div class="text-xs text-slate-500">{{ $t->city }}{{ $t->city && $t->state ? ', ' : '' }}{{ $t->state }}</div>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-[11px] font-medium text-slate-700 capitalize">{{ str_replace('_', ' ', $t->status) }}</span>
                                    <a href="{{ route('local-cricket.tournaments.show', $t->slug) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50">View</a>
                                    <a href="{{ route('local-cricket.tournaments.edit', $t->slug) }}" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50">Edit</a>
                                    <a href="{{ route('local-cricket.tournaments.manage', $t->slug) }}" class="px-3 py-1.5 rounded-lg bg-[#111c2d] text-white text-xs font-medium hover:bg-[#253248]">Manage</a>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-500 py-6 text-center">No tournaments in this section yet.</p>
                        @endforelse
                        @if($tournaments->hasPages())
                            <div class="mt-4">{{ $tournaments->links() }}</div>
                        @endif
                    </div>
                @endif
            </main>
        </div>
    </div>

    {{-- Switch Profile Popup Modal --}}
    <div x-show="switchModalOpen" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm" style="display: none;">
        <div @click.away="switchModalOpen = false" class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-sm p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-slate-900">Switch Profile</h3>
                <button type="button" @click="switchModalOpen = false" class="text-slate-400 hover:text-slate-700 p-1">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div class="space-y-2.5">
                <div class="flex items-center justify-between p-3 rounded-xl border-2 border-amber-500 bg-amber-50/50">
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-slate-900 truncate">{{ $profile?->display_name ?? auth()->user()->name }}</div>
                        <div class="text-xs text-amber-700">Organizer Panel (Active)</div>
                    </div>
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                </div>

                @if(auth()->user()->captain_username)
                    <a href="{{ route('local-cricket.players.show', auth()->user()->captain_username) }}"
                        class="flex items-center justify-between p-3 rounded-xl border border-slate-200 hover:border-slate-300 hover:bg-slate-50 transition">
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-slate-900 truncate">{{ auth()->user()->name }}</div>
                            <div class="text-xs text-slate-500">Player Profile ({{ '@' . auth()->user()->captain_username }})</div>
                        </div>
                        <span class="text-xs font-medium text-[#111c2d] shrink-0">Switch &rarr;</span>
                    </a>
                @else
                    <a href="{{ route('more', ['tab' => 'cricket-profile']) }}"
                        class="flex items-center justify-between p-3 rounded-xl border border-dashed border-slate-300 hover:bg-slate-50 transition">
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-slate-800">Player Profile</div>
                            <div class="text-xs text-slate-500">Complete your player profile to switch</div>
                        </div>
                        <span class="text-xs font-medium text-amber-700 shrink-0">Setup &rarr;</span>
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
