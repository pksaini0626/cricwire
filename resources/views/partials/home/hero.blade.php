@php
    $heroCity = trim((string) ($heroCityName ?? $headerCityName ?? (auth()->check() ? (auth()->user()->city ?? '') : '')));
    $hasHeroCity = $heroCity !== '' && strcasecmp($heroCity, 'All India') !== 0;
    $heroBadgeText = $hasHeroCity
        ? 'GRASSROOTS CRICKET IN ' . mb_strtoupper($heroCity)
        : 'GRASSROOTS CRICKET, LIVE NEAR YOU';

    $isLoggedIn = auth()->check();
    $primaryCtaLabel = $isLoggedIn ? 'Start a Match' : 'Create Your Team';
    $primaryCtaUrl = $isLoggedIn
        ? route('local-cricket.landing')
        : route('local-cricket.intent', ['intent' => 'create_team']);
    $secondaryCtaUrl = route('local-cricket.landing');
@endphp

@push('meta')
    <link rel="preload" as="image" href="{{ asset('images/home/local-grassroots-cricket-hero-mobile.webp') }}" type="image/webp" media="(max-width: 767px)" fetchpriority="high">
    <link rel="preload" as="image" href="{{ asset('images/home/local-grassroots-cricket-hero.webp') }}" type="image/webp" media="(min-width: 768px)" fetchpriority="high">
@endpush

<section
    aria-labelledby="home-hero-heading"
    class="home-hero relative w-full overflow-hidden bg-[#050E1A]"
>
    {{-- Responsive Hero Background Image --}}
    <picture class="absolute inset-0 h-full w-full pointer-events-none select-none">
        <source
            media="(max-width: 767px)"
            srcset="{{ asset('images/home/local-grassroots-cricket-hero-mobile.webp') }}"
            type="image/webp"
            width="900"
            height="1200"
        >
        <img
            src="{{ asset('images/home/local-grassroots-cricket-hero.webp') }}"
            alt="Local grassroots cricket players playing a tournament match on an Indian ground."
            width="1600"
            height="900"
            loading="eager"
            fetchpriority="high"
            decoding="async"
            class="h-full w-full object-cover object-top md:object-right select-none pointer-events-none"
        >
    </picture>

    {{-- Mobile overlay: stays dark behind the copy all the way down --}}
    <div
        class="absolute inset-0 md:hidden bg-gradient-to-t from-[#050E1A]/95 via-[#050E1A]/75 to-[#050E1A]/25"
        aria-hidden="true"
    ></div>

    {{-- Desktop/tablet overlay: dark left side for copy, photo stays clear on the right --}}
    <div
        class="hidden md:block absolute inset-0 bg-gradient-to-r from-[#050E1A]/95 via-[#050E1A]/75 to-[#050E1A]/10"
        aria-hidden="true"
    ></div>

    {{-- Thin bottom fade into the page canvas --}}
    <div
        class="pointer-events-none absolute inset-x-0 bottom-0 h-8 bg-gradient-to-t from-slate-50 to-transparent"
        aria-hidden="true"
    ></div>

    {{-- Hero Content --}}
    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-7 pb-12 sm:pt-9 md:pt-14 md:pb-16 lg:pt-16 lg:pb-16 min-h-[420px] md:min-h-[480px] lg:min-h-[520px] flex items-end md:items-center">
        <div class="w-full md:max-w-[560px] lg:max-w-[620px] text-left space-y-3 md:space-y-4">
            {{-- Badge --}}
            <div class="inline-flex items-center gap-2 max-w-full rounded-full bg-white/10 border border-white/15 backdrop-blur-sm px-2.5 py-1 text-[10px] md:text-[11px] font-medium uppercase tracking-[0.08em] text-white/90">
                <span class="relative flex h-1.5 w-1.5 shrink-0" aria-hidden="true">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[var(--cw-lime)] opacity-75 motion-reduce:animate-none"></span>
                    <span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-[var(--cw-lime)]"></span>
                </span>
                <span class="truncate">{{ $heroBadgeText }}</span>
            </div>

            {{-- Single Static Homepage H1 --}}
            <h1
                id="home-hero-heading"
                class="font-bold tracking-tight text-[clamp(1.75rem,8vw,2.1rem)] leading-[1.08] md:text-[clamp(2.35rem,5vw,2.85rem)] md:leading-[1.06] lg:text-[clamp(2.85rem,4vw,3.35rem)] lg:leading-[1.04]"
            >
                <span class="text-white">Your Local Cricket.</span>
                <span class="block mt-1 text-[var(--cw-lime)]">Live Like International Cricket.</span>
            </h1>

            {{-- Subheading --}}
            <p class="text-[13.5px] leading-[1.6] md:text-[15px] lg:text-[15.5px] md:max-w-[500px] text-slate-300">
                Create your team, challenge nearby teams and score local tournaments live, ball by ball. Free for every player.
            </p>

            {{-- CTAs --}}
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 pt-1">
                <a
                    href="{{ $primaryCtaUrl }}"
                    wire:navigate
                    class="inline-flex items-center justify-center w-full sm:w-auto min-h-[44px] md:min-h-[46px] px-5 rounded-[10px] bg-[var(--cw-lime)] hover:bg-[var(--cw-lime-hover)] active:bg-[var(--cw-lime-hover)] text-[var(--cw-navy)] font-semibold text-[13px] md:text-sm shadow-[0_6px_18px_-6px_rgba(133,235,1,0.55)] transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#050E1A] whitespace-nowrap"
                >
                    {{ $primaryCtaLabel }}
                </a>

                <a
                    href="{{ $secondaryCtaUrl }}"
                    wire:navigate
                    class="inline-flex items-center justify-center w-full sm:w-auto min-h-[44px] md:min-h-[46px] px-5 rounded-[10px] bg-white/10 hover:bg-white/20 active:bg-white/25 border border-white/25 backdrop-blur-sm text-white font-semibold text-[13px] md:text-sm transition-colors duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#050E1A] whitespace-nowrap"
                >
                    Explore Local Matches
                </a>
            </div>

            {{-- Secondary International Scores Link --}}
            <div>
                <a
                    href="{{ route('home') }}#matches-hub"
                    class="inline-flex items-center min-h-[44px] text-[12.5px] md:text-[13px] font-medium text-slate-300 hover:text-[var(--cw-lime)] underline underline-offset-4 decoration-white/30 hover:decoration-[var(--cw-lime)] transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-white rounded-sm"
                >
                    Here for international scores? View live matches
                </a>
            </div>

            {{-- Trust Points --}}
            <ul class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11.5px] md:text-[12px] text-slate-300">
                <li class="inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-[var(--cw-lime)] shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                    </svg>
                    <span>Free live scoring</span>
                </li>
                <li class="inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-[var(--cw-lime)] shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                    </svg>
                    <span>No app download needed</span>
                </li>
                <li class="inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-[var(--cw-lime)] shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                    </svg>
                    <span>Match live in minutes</span>
                </li>
            </ul>
        </div>
    </div>
</section>
