<div class="min-h-screen bg-slate-50 text-slate-900 pb-24">
    <x-header />
    <main class="max-w-4xl mx-auto px-4 py-5 space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1 text-xs font-semibold text-slate-500 hover:text-emerald-700 mb-1">
                    ← Local Cricket
                </a>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">Open Challenges</h1>
                <p class="text-xs sm:text-sm text-slate-600">Teams looking for an opponent in your area.</p>
            </div>
            <div class="grid grid-cols-2 sm:flex gap-2">
                @auth
                    <a href="{{ route('local-cricket.challenges.my') }}"
                       class="inline-flex items-center justify-center min-h-[42px] px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-bold transition">
                        My Challenges
                    </a>
                @endauth
                <a href="{{ route('local-cricket.challenges.create') }}"
                   class="inline-flex items-center justify-center min-h-[42px] px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold shadow-sm transition">
                    + New Challenge
                </a>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm">
            <livewire:components.state-city-selector :stateId="$stateId" :cityId="$cityId" :required="false" />
        </div>

        @if($challenges->isEmpty())
            <div class="bg-white border border-slate-200 shadow-sm rounded-2xl p-8 text-center space-y-3">
                <p class="text-sm text-slate-600 font-medium">No open challenges found for this area.</p>
                <a href="{{ route('local-cricket.challenges.create') }}"
                   class="inline-block px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-medium shadow-sm transition">
                    Post an Open Challenge
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($challenges as $ch)
                    <div class="bg-white border border-slate-200 shadow-sm rounded-2xl p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">{{ $ch->challengerTeam?->name }}</h3>
                                <p class="text-xs text-emerald-700">{{ $ch->target_district }}{{ $ch->target_state ? ', ' . $ch->target_state : '' }}</p>
                            </div>
                            <span class="px-2 py-0.5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-700 text-[10px] font-semibold">
                                Open
                            </span>
                        </div>
                        <div class="text-xs text-slate-600 space-y-1">
                            <div>Date: {{ $ch->match_date?->format('d M Y') }} at {{ \Carbon\Carbon::parse($ch->start_time)->format('h:i A') }}</div>
                            <div>Format: {{ $ch->overs ? $ch->overs . ' Overs' : ucfirst(str_replace('_', ' ', $ch->match_type)) }} • {{ $ch->players_per_side }}v{{ $ch->players_per_side }} • {{ ucfirst($ch->ball_type) }} Ball</div>
                            <div>Ground: {{ \App\Models\TeamChallenge::GROUND_CHOICES[$ch->ground_choice] ?? $ch->ground_choice }}</div>
                        </div>
                        <a href="{{ route('local-cricket.challenges.show', $ch->id) }}"
                           class="block w-full text-center py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-medium shadow-sm transition">
                            View &amp; Show Interest
                        </a>
                    </div>
                @endforeach
            </div>

            @if($hasMore)
                <div class="text-center">
                    <button type="button" wire:click="loadMore"
                            class="px-5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-xs font-medium text-white shadow-sm transition">
                        Load More
                    </button>
                </div>
            @endif
        @endif
    </main>
</div>
