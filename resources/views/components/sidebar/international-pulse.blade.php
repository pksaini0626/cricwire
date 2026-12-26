@props([
    'nextIndiaMatch' => null,
    'rankings' => [],
])

<section class="rounded-2xl bg-white border border-slate-200/90 shadow-sm overflow-hidden" x-data="{ tab: 't20' }">
    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h2 class="text-sm font-extrabold text-brand-navy tracking-tight">International Pulse</h2>
        <a href="{{ route('rankings') }}" wire:navigate class="shrink-0 text-xs font-semibold text-brand-navy hover:text-amber-600 transition-colors">
            View All
        </a>
    </div>
    <div class="p-4 space-y-3">
        @if($nextIndiaMatch)
            <div class="rounded-xl bg-slate-50 border border-slate-200/80 p-3">
                <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Next India Match</div>
                <div class="text-xs font-bold text-brand-navy mt-1 truncate">{{ $nextIndiaMatch['title'] ?? 'India Match' }}</div>
                @if(!empty($nextIndiaMatch['countdown']))
                    <div class="text-[11px] font-semibold text-amber-700 mt-1">{{ $nextIndiaMatch['countdown'] }}</div>
                @endif
            </div>
        @endif

        <div class="flex items-center gap-1 rounded-xl bg-slate-100 p-1">
            <button type="button" @click="tab = 't20'" :class="tab === 't20' ? 'bg-white text-brand-navy shadow-xs' : 'text-slate-600 hover:text-slate-900'" class="flex-1 rounded-lg py-1.5 text-[11px] font-bold transition">T20I</button>
            <button type="button" @click="tab = 'odi'" :class="tab === 'odi' ? 'bg-white text-brand-navy shadow-xs' : 'text-slate-600 hover:text-slate-900'" class="flex-1 rounded-lg py-1.5 text-[11px] font-bold transition">ODI</button>
            <button type="button" @click="tab = 'test'" :class="tab === 'test' ? 'bg-white text-brand-navy shadow-xs' : 'text-slate-600 hover:text-slate-900'" class="flex-1 rounded-lg py-1.5 text-[11px] font-bold transition">Test</button>
        </div>

        @foreach(['t20', 'odi', 'test'] as $fmt)
            <div x-show="tab === '{{ $fmt }}'" @if($fmt !== 't20') x-cloak @endif class="divide-y divide-slate-100">
                @forelse(collect($rankings[$fmt] ?? [])->take(5) as $idx => $row)
                    <div class="flex items-center justify-between gap-2 text-xs py-2 first:pt-1 last:pb-0">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-5 h-5 rounded-full bg-slate-100 text-[10px] font-bold text-slate-600 flex items-center justify-center shrink-0">{{ $idx + 1 }}</span>
                            <span class="font-semibold text-brand-navy truncate">{{ $row['name'] ?? ($row->team_name ?? ($row->name ?? 'Team')) }}</span>
                        </div>
                        <span class="text-[11px] font-bold text-slate-700 shrink-0 tabular-nums">{{ $row['rating'] ?? ($row->rating ?? '-') }}</span>
                    </div>
                @empty
                    <p class="text-xs text-slate-500 text-center py-3">Rankings updating soon.</p>
                @endforelse
            </div>
        @endforeach
    </div>
</section>
