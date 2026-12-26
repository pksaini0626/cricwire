@props([
    'tournaments' => collect(),
    'heading' => 'Tournaments Near You',
])

<section class="cricket-card">
    <div class="cricket-card-head">
        <h2 class="text-sm font-extrabold text-brand-navy tracking-tight truncate">{{ $heading }}</h2>
        <a href="{{ route('local-cricket.tournaments.index') }}" wire:navigate class="shrink-0 text-xs font-semibold text-brand-navy hover:underline">
            View All
        </a>
    </div>
    <div class="cricket-card-body space-y-2.5">
        @forelse($tournaments->take(3) as $tournament)
            @php
                $joined = (int) ($tournament->teams_count ?? 0);
                $cap = max(8, (int) ($tournament->max_teams ?? 16));
                $pct = min(100, (int) round(($joined / $cap) * 100));
            @endphp
            <a href="{{ route('local-cricket.tournaments.show', ['slug' => $tournament->slug]) }}" wire:navigate class="block rounded-xl bg-white hover:bg-slate-50 border border-slate-200 p-3 transition space-y-1.5">
                <div class="text-xs font-bold text-brand-navy truncate">{{ $tournament->name }}</div>
                <div class="flex items-center justify-between text-[11px] text-slate-500">
                    <span class="truncate">{{ $tournament->city ?: ($tournament->state ?: 'All India') }}</span>
                    <span class="font-semibold text-slate-700 shrink-0">{{ $joined }}/{{ $cap }} teams</span>
                </div>
                <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ $pct }}%"></div>
                </div>
            </a>
        @empty
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5 text-center space-y-2">
                <p class="text-xs text-slate-600">No active tournaments found.</p>
                <a href="{{ route('local-cricket.tournaments.create') }}" wire:navigate class="inline-flex items-center justify-center rounded-xl bg-brand-navy hover:bg-brand-navy-hover text-white text-xs font-bold py-2 px-4 transition">
                    Create Tournament
                </a>
            </div>
        @endforelse
    </div>
</section>
