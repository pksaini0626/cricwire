@props([
    'matches' => collect(),
    'heading' => 'Local Matches',
    'isFallbackResults' => false,
])

<section class="rounded-2xl bg-white border border-slate-200/90 shadow-sm overflow-hidden">
    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h2 class="text-sm font-extrabold text-brand-navy tracking-tight truncate">{{ $heading }}</h2>
        <a href="{{ route('local-cricket.landing') }}" wire:navigate class="shrink-0 text-xs font-semibold text-brand-navy hover:text-amber-600 transition-colors">
            View All
        </a>
    </div>
    <div class="p-4 space-y-2.5">
        @forelse($matches->take(3) as $match)
            <a href="{{ $match->canonicalUrl() }}" wire:navigate class="block rounded-xl bg-white hover:bg-slate-50 border border-slate-200/80 hover:border-amber-400/60 p-3 transition shadow-2xs">
                <div class="flex items-center justify-between gap-2 text-[10px] font-bold uppercase tracking-wider">
                    <span class="{{ $match->status === 'live' ? 'text-rose-600' : 'text-slate-500' }}">
                        {{ $match->status === 'live' ? '● Live' : ($isFallbackResults ? 'Result' : 'Upcoming') }}
                    </span>
                    <span class="text-slate-400 truncate">{{ $match->city ?: ($match->ground_city ?: ($match->state ?: 'India')) }}</span>
                </div>
                <div class="text-xs font-bold text-brand-navy mt-1.5 truncate">
                    {{ $match->teamA?->name ?? 'Team A' }} vs {{ $match->teamB?->name ?? 'Team B' }}
                </div>
                @if($isFallbackResults && $match->displayResultText())
                    <div class="text-[11px] text-emerald-700 font-semibold mt-1 truncate">{{ $match->displayResultText() }}</div>
                @elseif($match->starts_at)
                    <div class="text-[11px] text-slate-500 mt-1">{{ $match->starts_at->format('d M · h:i A') }}</div>
                @endif
            </a>
        @empty
            <div class="rounded-xl bg-slate-50 border border-dashed border-slate-300 p-4 text-center space-y-2.5">
                <p class="text-xs text-slate-600">No local matches scheduled yet.</p>
                <a href="{{ route('local-cricket.teams.create') }}" wire:navigate class="inline-flex items-center justify-center rounded-xl bg-brand-navy hover:bg-brand-navy-hover text-white text-xs font-bold py-2 px-4 shadow-xs transition">
                    Create Team
                </a>
            </div>
        @endforelse
    </div>
</section>
