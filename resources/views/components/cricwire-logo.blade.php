@props(['size' => 'normal', 'variant' => 'dark'])

@php
    $heightClass = match($size) {
        'small' => 'h-7',
        'large' => 'h-11 sm:h-12',
        default => 'h-8 sm:h-9',
    };

    $logoBase = $variant === 'light' ? 'images/cricwire-logo-light-v2' : 'images/cricwire-logo-v2';
@endphp

<picture {{ $attributes->merge(['class' => 'inline-flex items-center select-none group']) }}>
    <source srcset="{{ asset($logoBase . '.webp') }}" type="image/webp">
    <img
        src="{{ asset($logoBase . '.png') }}"
        alt="CricWire"
        width="410"
        height="96"
        class="{{ $heightClass }} w-auto object-contain group-hover:scale-[1.02] transition-transform duration-200"
        loading="eager"
        decoding="async"
    >
</picture>
