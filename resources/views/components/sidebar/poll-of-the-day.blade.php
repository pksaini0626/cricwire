@props([
    'poll' => null,
])

<section class="rounded-2xl bg-white border border-slate-200/90 shadow-sm overflow-hidden sticky top-20">
    <div class="flex items-center justify-between gap-2 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
        <h2 class="text-sm font-extrabold text-brand-navy tracking-tight">Poll of the Day</h2>
        <a href="{{ route('polls') }}" wire:navigate class="shrink-0 text-xs font-semibold text-brand-navy hover:text-amber-600 transition-colors">
            View All
        </a>
    </div>
    <div class="p-4 space-y-3">
        @if($poll)
            <p class="text-xs font-bold text-brand-navy leading-snug">{{ $poll->question }}</p>
            <div class="space-y-2">
                <a href="{{ route('polls') }}" wire:navigate class="block rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 hover:border-amber-400/60 px-3.5 py-2.5 text-xs font-semibold text-slate-700 transition">
                    {{ $poll->option_a }}
                </a>
                <a href="{{ route('polls') }}" wire:navigate class="block rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 hover:border-amber-400/60 px-3.5 py-2.5 text-xs font-semibold text-slate-700 transition">
                    {{ $poll->option_b }}
                </a>
            </div>
        @else
            <div class="rounded-xl bg-slate-50 border border-dashed border-slate-300 p-4 text-center space-y-2.5">
                <p class="text-xs text-slate-600">Vote on trending cricket matchups.</p>
                <a href="{{ route('polls') }}" wire:navigate class="inline-flex items-center justify-center rounded-xl bg-brand-navy hover:bg-brand-navy-hover text-white text-xs font-bold py-2 px-4 shadow-xs transition">
                    Open Polls
                </a>
            </div>
        @endif
    </div>
</section>
