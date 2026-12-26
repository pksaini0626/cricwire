<div class="min-h-screen bg-slate-950 text-slate-100 pb-24">
    <main class="max-w-4xl mx-auto px-4 py-6 space-y-6">
        <div>
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-amber-400 transition">
                â† Back to Local Cricket
            </a>
        </div>
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-xl font-bold text-white">Open Challenges</h1>
                <p class="text-xs text-slate-400">Browse teams looking for an opponent in your district.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                @auth
                    <a href="{{ route('local-cricket.challenges.my') }}"
                       class="px-4 py-2 rounded-xl border border-slate-700 bg-slate-900 hover:bg-slate-800 text-slate-200 text-xs font-bold transition text-center">
                        My Challenges
                    </a>
                @endauth
                <a href="{{ route('local-cricket.challenges.create') }}"
                   class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition text-center">
                    + Post Open Challenge
                </a>
            </div>
        </div>

        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4">
            <livewire:components.state-city-selector :stateId="$stateId" :cityId="$cityId" :required="false" />
        </div>

        @if($challenges->isEmpty())
            <div class="bg-slate-900 border border-slate-800 rounded-2xl p-8 text-center space-y-3">
                <p class="text-sm text-slate-300 font-medium">No open challenges found for this area.</p>
                <a href="{{ route('local-cricket.challenges.create') }}"
                   class="inline-block px-4 py-2 rounded-xl bg-amber-500 text-slate-950 text-xs font-bold">
                    Post an Open Challenge
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($challenges as $ch)
                    <div class="bg-slate-900 border border-slate-800 rounded-2xl p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-white">{{ $ch->challengerTeam?->name }}</h3>
                                <p class="text-xs text-emerald-400">{{ $ch->target_district }}{{ $ch->target_state ? ', ' . $ch->target_state : '' }}</p>
                            </div>
                            <span class="px-2 py-0.5 rounded-md bg-emerald-500/15 text-emerald-300 text-[10px] font-semibold">
                                Open
                            </span>
                        </div>
                        <div class="text-xs text-slate-400 space-y-1">
                            <div>Date: {{ $ch->match_date?->format('d M Y') }} at {{ \Carbon\Carbon::parse($ch->start_time)->format('h:i A') }}</div>
                            <div>Format: {{ $ch->overs ? $ch->overs . ' Overs' : ucfirst(str_replace('_', ' ', $ch->match_type)) }} â€¢ {{ $ch->players_per_side }}v{{ $ch->players_per_side }} â€¢ {{ ucfirst($ch->ball_type) }} Ball</div>
                            <div>Ground: {{ \App\Models\TeamChallenge::GROUND_CHOICES[$ch->ground_choice] ?? $ch->ground_choice }}</div>
                        </div>
                        <a href="{{ route('local-cricket.challenges.show', $ch->id) }}"
                           class="block w-full text-center py-2 rounded-xl bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold transition">
                            View & Show Interest
                        </a>
                    </div>
                @endforeach
            </div>

            @if($hasMore)
                <div class="text-center">
                    <button type="button" wire:click="loadMore"
                            class="px-5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-xs font-semibold text-slate-200">
                        Load More
                    </button>
                </div>
            @endif
        @endif
    </main>
</div>
