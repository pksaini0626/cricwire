@props(['class' => ''])

<a href="{{ route('local-cricket.landing') }}" wire:navigate
   {{ $attributes->merge(['class' => 'group block overflow-hidden rounded-2xl border border-slate-800/80 bg-slate-900/60 shadow-lg transition-all duration-200 hover:border-amber-500/60 hover:shadow-amber-500/10 ' . $class]) }}
   aria-label="Your Local Cricket Also Deserves The Big Stage - Make Your Cricket Live">
    <img src="{{ asset('images/local-cricket-banner.webp') }}"
         alt="Your Local Cricket Also Deserves The Big Stage - Make Your Cricket Live"
         class="w-full h-auto object-cover transition-transform duration-300 group-hover:scale-[1.015]"
         loading="lazy"
         decoding="async" />
</a>
