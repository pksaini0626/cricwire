@props([
    'challenges' => collect(),
    'heading' => 'Open Challenges',
])

<section class="rounded-2xl bg-white border border-slate-200/90 shadow-sm overflow-hidden">
    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h2 class="text-sm font-extrabold text-brand-navy tracking-tight truncate">{{ $heading }}</h2>
        <a href="{{ route('local-cricket.challenges.open') }}" wire:navigate class="shrink-0 text-xs font-semibold text-brand-navy hover:text-amber-600 transition-colors">
            View All
        </a>
    </div>
    <div class="p-4 space-y-2.5">
        @forelse($challenges->take(4) as $challenge)
            <a href="{{ route('local-cricket.challenges.show', ['challenge' => $challenge->id]) }}" wire:navigate class="block rounded-xl bg-white hover:bg-slate-50 border border-slate-200/80 hover:border-amber-400/60 p-3 transition shadow-2xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-brand-navy truncate">
                        {{ $challenge->challengerTeam?->name ?? 'Team' }}
                    </span>
                    <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700">
                        {{ $challenge->overs ?? 20 }} ov
                    </span>
                </div>
                <div class="text-[11px] text-slate-500 mt-1 truncate">
                    {{ $challenge->target_district ?: ($challenge->target_state ?: 'All India') }}
                    @if(!empty($challenge->ball_type))
                        · {{ ucfirst($challenge->ball_type) }}
                    @endif
                </div>
            </a>
        @empty
            <div class="rounded-xl bg-slate-50 border border-dashed border-slate-300 p-4 text-center space-y-2.5">
                <p class="text-xs text-slate-600">No open challenges right now.</p>
                <a href="{{ route('local-cricket.challenges.create') }}" wire:navigate class="inline-flex items-center justify-center rounded-xl bg-brand-navy hover:bg-brand-navy-hover text-white text-xs font-bold py-2 px-4 shadow-xs transition">
                    Create Challenge
                </a>
            </div>
        @endforelse
    </div>
</section>
