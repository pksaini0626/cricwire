@props([
    'padding' => 'p-4',
    'as' => 'section',
])

<{{ $as }} {{ $attributes->merge(['class' => "rounded-2xl bg-[var(--cp-panel)] border border-[var(--cp-line)] {$padding}"]) }}>
    {{ $slot }}
</{{ $as }}>
