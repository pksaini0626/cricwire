<div class="min-h-screen bg-slate-950 text-slate-100 pb-24">
    <x-header />
    <main class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6 sm:space-y-8">
        <div>
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-amber-400 transition">
                â† Back to Local Cricket
            </a>
        </div>
        <x-local-cricket-disclaimer class="mb-6" />
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-white tracking-tight">Local Cricket Tournaments</h1>
                <p class="text-sm text-slate-400 mt-1">Explore upcoming, live, and completed local tournaments</p>
            </div>
            <div class="flex items-center gap-3">
                @auth
                    @if(auth()->user()->hasRole('organizer'))
                        <a href="{{ route('local-cricket.tournaments.create') }}" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 font-bold text-sm transition">
                            + Create Tournament
                        </a>
                    @endif
                @endauth
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-3 mb-6">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by tournament or city..."
                class="flex-1 rounded-xl bg-slate-900 border border-slate-800 px-4 py-2.5 text-sm text-white focus:border-amber-500 focus:outline-none">
            <select wire:model.live="status" class="rounded-xl bg-slate-900 border border-slate-800 px-4 py-2.5 text-sm text-white">
                <option value="">All Statuses</option>
                <option value="upcoming">Upcoming</option>
                <option value="live">Live</option>
                <option value="completed">Completed</option>
            </select>
        </div>

        @if($tournaments->isEmpty())
            <div class="rounded-2xl bg-slate-900 border border-slate-800 p-12 text-center text-slate-400">
                No tournaments found.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($tournaments as $tournament)
                    <a href="{{ route('local-cricket.tournaments.show', $tournament->slug) }}"
                       class="group rounded-2xl bg-slate-900 border border-slate-800 hover:border-amber-500/60 overflow-hidden transition flex flex-col">
                        <div class="h-32 bg-slate-800 relative">
                            @if($tournament->banner_path)
                                <img src="{{ asset('storage/' . $tournament->banner_path) }}" class="w-full h-full object-cover" alt="{{ $tournament->name }}">
                            @else
                                <div class="w-full h-full bg-gradient-to-br from-slate-900 via-slate-800 to-amber-950/40"></div>
                            @endif
                            <span class="absolute top-3 right-3 px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider
                                {{ $tournament->status === 'live' ? 'bg-emerald-500 text-slate-950' : 'bg-slate-950/80 text-amber-400 border border-slate-700' }}">
                                {{ $tournament->status }}
                            </span>
                        </div>
                        <div class="p-4 flex-1 flex flex-col">
                            <div class="flex items-center gap-3 -mt-9 mb-3 relative z-10">
                                @if($tournament->logo_path)
                                    <img src="{{ asset('storage/' . $tournament->logo_path) }}" class="w-12 h-12 rounded-xl object-cover border-2 border-slate-900 bg-slate-950" alt="">
                                @else
                                    <div class="w-12 h-12 rounded-xl border-2 border-slate-900 bg-slate-950 flex items-center justify-center text-amber-400 font-bold text-lg">
                                        {{ strtoupper(substr($tournament->name, 0, 1)) }}
                                    </div>
                                @endif
                            </div>
                            <h2 class="text-base font-bold text-white group-hover:text-amber-400 transition line-clamp-1">{{ $tournament->name }}</h2>
                            <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                Free Feature - No Fees by CricWire
                            </span>
                            <p class="text-xs text-slate-400 mt-1">
                                {{ $categories[$tournament->category] ?? ucfirst($tournament->category) }}
                                @if($tournament->ground_city) â€¢ {{ $tournament->ground_city }} @endif
                            </p>
                            @if($tournament->start_date)
                                <p class="text-xs text-emerald-400 mt-3 font-medium">Starts {{ $tournament->start_date->format('d M Y') }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $tournaments->links() }}
            </div>
        @endif
    </main>
    <x-footer />
    <x-bottom-nav />
</div>
