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
    class="relative w-full overflow-hidden bg-gradient-to-br from-[#050E1A] to-[#071626] min-h-[480px] max-h-[540px] md:min-h-[500px] md:max-h-none lg:min-h-[540px] lg:max-h-[600px]"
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

    {{-- Mobile Overlay: dark gradient from bottom to top --}}
    <div
        class="absolute inset-0 md:hidden bg-gradient-to-t from-[#020617]/95 via-[#050E1A]/75 to-[#050E1A]/20"
        aria-hidden="true"
    ></div>

    {{-- Desktop/Tablet Overlay: dark gradient from left to right --}}
    <div
        class="hidden md:block absolute inset-0 bg-gradient-to-r from-[#050E1A]/95 via-[#050E1A]/80 to-[#050E1A]/20"
        aria-hidden="true"
    ></div>

    {{-- Bottom fade into page background --}}
    <div
        class="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-[#020617] via-[#020617]/70 to-transparent"
        aria-hidden="true"
    ></div>

    {{-- Hero Content --}}
    <div class="relative z-10 max-w-7xl mx-auto px-5 sm:px-6 lg:px-8 min-h-[480px] max-h-[540px] md:min-h-[500px] md:max-h-none lg:min-h-[540px] lg:max-h-[600px] flex items-end md:items-center py-9 md:py-12">
        <div class="w-full md:max-w-[620px] lg:max-w-[660px] text-left space-y-4 md:space-y-5">
            {{-- Badge --}}
            <div class="inline-flex items-center gap-2 max-w-full rounded-full bg-white/10 border border-white/20 px-3 py-1 text-[11px] font-semibold uppercase tracking-wide text-slate-100">
                <span class="relative flex h-2 w-2 shrink-0" aria-hidden="true">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-400"></span>
                </span>
                <span class="truncate">{{ $heroBadgeText }}</span>
            </div>

            {{-- Single Static Homepage H1 --}}
            <h1
                id="home-hero-heading"
                class="font-extrabold tracking-tight text-[clamp(2rem,9vw,2.35rem)] leading-[1.05] md:text-[clamp(2.6rem,6vw,3.4rem)] md:leading-[1.03] lg:text-[clamp(3rem,5vw,4.25rem)] lg:leading-[1.02]"
            >
                <span class="text-white">Your Local Cricket.</span>
                <span class="block mt-1 text-emerald-400">Live Like International Cricket.</span>
            </h1>

            {{-- Subheading --}}
            <p class="text-[15px] leading-[1.6] md:text-[17px] lg:text-[18px] lg:max-w-[560px] text-slate-200">
                Create your team, challenge nearby teams and score local tournaments live, ball by ball. Free for every player.
            </p>

            {{-- CTAs --}}
            <div class="flex flex-col md:flex-row items-stretch md:items-center gap-3 pt-1">
                <a
                    href="{{ $primaryCtaUrl }}"
                    wire:navigate
                    class="inline-flex items-center justify-center w-full md:w-auto h-[52px] lg:h-[54px] px-7 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white font-semibold text-sm sm:text-base shadow-lg shadow-emerald-950/40 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-emerald-400 focus-visible:ring-offset-2 focus-visible:ring-offset-[#050E1A] whitespace-nowrap"
                >
                    {{ $primaryCtaLabel }}
                </a>

                <a
                    href="{{ $secondaryCtaUrl }}"
                    wire:navigate
                    class="inline-flex items-center justify-center w-full md:w-auto h-[52px] lg:h-[54px] px-7 rounded-full bg-[#050E1A]/60 hover:bg-white/15 border border-white/80 text-white font-semibold text-sm sm:text-base transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-[#050E1A] whitespace-nowrap"
                >
                    Explore Local Matches
                </a>
            </div>

            {{-- Secondary International Scores Link --}}
            <div>
                <a
                    href="{{ route('home') }}#matches-hub"
                    class="inline-flex items-center min-h-[44px] text-[14px] font-medium text-slate-200 hover:text-amber-300 underline underline-offset-4 decoration-white/40 hover:decoration-amber-300 transition-colors"
                >
                    Here for international scores? View live matches
                </a>
            </div>

            {{-- Trust Points --}}
            <ul class="flex flex-wrap items-center gap-x-5 gap-y-2 text-[12.5px] md:text-[13px] text-slate-200">
                <li class="inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-emerald-400 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                    </svg>
                    <span>Free live scoring</span>
                </li>
                <li class="inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-emerald-400 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                    </svg>
                    <span>No app download needed</span>
                </li>
                <li class="inline-flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5 text-emerald-400 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                    </svg>
                    <span>Match live in minutes</span>
                </li>
            </ul>
        </div>
    </div>
</section>
