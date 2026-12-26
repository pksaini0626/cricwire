@props([
    'tournaments' => collect(),
    'heading' => 'Tournaments Near You',
])

<section class="rounded-2xl bg-white border border-slate-200/90 shadow-sm overflow-hidden">
    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h2 class="text-sm font-extrabold text-brand-navy tracking-tight truncate">{{ $heading }}</h2>
        <a href="{{ route('local-cricket.tournaments.index') }}" wire:navigate class="shrink-0 text-xs font-semibold text-brand-navy hover:text-amber-600 transition-colors">
            View All
        </a>
    </div>
    <div class="p-4 space-y-2.5">
        @forelse($tournaments->take(3) as $tournament)
            @php
                $joined = (int) ($tournament->teams_count ?? 0);
                $cap = max(8, (int) ($tournament->max_teams ?? 16));
                $pct = min(100, (int) round(($joined / $cap) * 100));
            @endphp
            <a href="{{ route('local-cricket.tournaments.show', ['slug' => $tournament->slug]) }}" wire:navigate class="block rounded-xl bg-white hover:bg-slate-50 border border-slate-200/80 hover:border-amber-400/60 p-3 transition shadow-2xs space-y-2">
                <div class="text-xs font-bold text-brand-navy truncate">{{ $tournament->name }}</div>
                <div class="flex items-center justify-between text-[11px] text-slate-500">
                    <span class="truncate">{{ $tournament->city ?: ($tournament->state ?: 'All India') }}</span>
                    <span class="font-semibold text-slate-700 shrink-0">{{ $joined }}/{{ $cap }} teams</span>
                </div>
                <div class="h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $pct }}%"></div>
                </div>
            </a>
        @empty
            <div class="rounded-xl bg-slate-50 border border-dashed border-slate-300 p-4 text-center space-y-2.5">
                <p class="text-xs text-slate-600">No active tournaments found.</p>
                <a href="{{ route('local-cricket.tournaments.create') }}" wire:navigate class="inline-flex items-center justify-center rounded-xl bg-brand-navy hover:bg-brand-navy-hover text-white text-xs font-bold py-2 px-4 shadow-xs transition">
                    Create Tournament
                </a>
            </div>
        @endforelse
    </div>
</section>
