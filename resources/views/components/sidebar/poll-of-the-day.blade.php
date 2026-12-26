@props([
    'poll' => null,
])

<section class="cricket-card sticky top-20">
    <div class="cricket-card-head">
        <h2 class="text-sm font-extrabold text-brand-navy tracking-tight">Poll of the Day</h2>
        <a href="{{ route('polls') }}" wire:navigate class="shrink-0 text-xs font-semibold text-brand-navy hover:underline">
            View All
        </a>
    </div>
    <div class="cricket-card-body space-y-2.5">
        @if($poll)
            <p class="text-xs font-bold text-brand-navy leading-snug">{{ $poll->question }}</p>
            <div class="space-y-1.5">
                <a href="{{ route('polls') }}" wire:navigate class="block rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition">
                    {{ $poll->option_a }}
                </a>
                <a href="{{ route('polls') }}" wire:navigate class="block rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-700 transition">
                    {{ $poll->option_b }}
                </a>
            </div>
        @else
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3 text-center space-y-2">
                <p class="text-xs text-slate-600">Vote on trending cricket matchups.</p>
                <a href="{{ route('polls') }}" wire:navigate class="inline-flex items-center justify-center rounded-xl bg-brand-navy hover:bg-brand-navy-hover text-white text-xs font-bold py-2 px-4 transition">
                    Open Polls
                </a>
            </div>
        @endif
    </div>
</section>
