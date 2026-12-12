@props([
    'variant' => 'default', // default, live, accent, success, warning, error
    'pulse' => false,
])

@php
    $variants = [
        'default' => 'bg-[var(--cp-surface)] border-[var(--cp-line)] text-[var(--cp-muted)]',
        'live' => 'bg-rose-500/10 border-rose-500/30 text-rose-400',
        'accent' => 'bg-amber-500/10 border-amber-500/30 text-[var(--cp-accent)]',
        'success' => 'bg-emerald-500/10 border-emerald-500/30 text-[var(--cp-success)]',
        'warning' => 'bg-amber-500/15 border-amber-400/40 text-[var(--cp-warning)]',
        'error' => 'bg-rose-500/15 border-rose-500/40 text-[var(--cp-error)]',
    ];
    $classes = $variants[$variant] ?? $variants['default'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-xs font-semibold {$classes}"]) }}>
    @if($pulse)
        <span class="w-2 h-2 rounded-full bg-current animate-ping" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
