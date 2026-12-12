@props([
    'active' => false,
])

<button
    type="button"
    role="tab"
    aria-selected="{{ $active ? 'true' : 'false' }}"
    {{ $attributes->merge([
        'class' => 'px-3.5 py-2 rounded-xl text-xs font-semibold transition-colors whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--cp-accent)] ' .
            ($active
                ? 'bg-[var(--cp-accent)] text-slate-950'
                : 'bg-[var(--cp-surface)] text-[var(--cp-muted)] border border-[var(--cp-line)] hover:text-[var(--cp-text)]')
    ]) }}
>
    {{ $slot }}
</button>
