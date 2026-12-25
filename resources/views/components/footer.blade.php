<!-- Global Bottom CTA Section -->
<section class="max-w-7xl mx-auto w-full px-3 sm:px-6 lg:px-8 pt-4 pb-8 md:pb-8">
    <div class="rounded-xl bg-white border border-slate-200 shadow-xs p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1">
            <h2 class="text-sm sm:text-base font-semibold text-slate-900">
                Bring Your City Cricket Live on Cricwire
            </h2>
            <p class="text-xs text-slate-600">
                Create your team, score ball-by-ball, and share live scorecards with your local cricket community.
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('local-cricket.teams.create') }}" wire:navigate class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold transition-colors">
                + Start a Match
            </a>
            <a href="{{ route('local-cricket.landing') }}" wire:navigate class="px-3.5 py-2 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-300 text-slate-800 text-xs sm:text-sm font-semibold transition-colors">
                Explore Local
            </a>
        </div>
    </div>
</section>

<footer class="hidden md:block bg-slate-100 text-slate-600 border-t border-slate-200 mt-auto font-sans antialiased">
    @php
        $footerCity = auth()->check() ? trim((string) (auth()->user()->city ?? '')) : '';
    @endphp
    <div class="max-w-7xl mx-auto px-6 lg:px-8 pt-12 pb-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8 lg:gap-10 items-start">

            <!-- Col 1: Brand Lockup & Summary -->
            <div class="space-y-3.5">
                <a href="{{ url('/') }}" wire:navigate class="inline-flex items-center" aria-label="Cricwire Home">
                    <x-cricwire-logo size="small" class="h-7 w-auto" />
                </a>
                <p class="text-sm text-slate-600 leading-relaxed max-w-[320px]">
                    Daylight-ready cricket scores, ball-by-ball analytics, series coverage, and grassroots match scoring built for players and fans across India.
                </p>
                @if($footerCity !== '')
                    <p class="text-xs text-slate-600">
                        Showing cricket near <span class="text-emerald-700 font-semibold">{{ $footerCity }}</span>
                        <a href="{{ route('local-cricket.landing') }}" wire:navigate class="ml-1.5 underline hover:text-slate-900 transition">Change</a>
                    </p>
                @endif
            </div>

            <!-- Col 2: GET THE APP ON -->
            <div class="space-y-3.5">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Get the App On</h3>
                <div class="flex flex-col gap-2.5">
                    <a
                        href="{{ url('/#install') }}"
                        class="inline-flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 hover:border-slate-400 text-slate-900 shadow-xs transition"
                    >
                        <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M3.609 1.814L13.792 12 3.61 22.186a2.372 2.372 0 01-.497-1.466V3.28c0-.544.184-1.053.496-1.466zm10.89 10.893l2.302 2.302-10.937 6.333 8.635-8.635zm3.199-3.198l2.807 1.626a1 1 0 010 1.73l-2.808 1.626L15.206 12l2.492-2.491zM5.864 2.658L16.8 8.99l-2.302 2.302-8.634-8.634z"/>
                        </svg>
                        <span class="leading-tight">
                            <span class="block text-[10px] font-medium text-slate-500">GET IT ON</span>
                            <span class="block text-xs font-bold text-slate-900">Google Play</span>
                        </span>
                    </a>
                    <a
                        href="{{ url('/#install') }}"
                        class="inline-flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 hover:border-slate-400 text-slate-900 shadow-xs transition"
                    >
                        <svg class="w-5 h-5 text-slate-900 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M15.96 6.33c.68-.83 1.14-1.99 1.01-3.15-.98.04-2.18.66-2.88 1.48-.63.73-1.18 1.91-1.03 3.04 1.1.09 2.22-.55 2.9-1.37z"/>
                        </svg>
                        <span class="leading-tight">
                            <span class="block text-[10px] font-medium text-slate-500">DOWNLOAD ON THE</span>
                            <span class="block text-xs font-bold text-slate-900">App Store</span>
                        </span>
                    </a>
                </div>
            </div>

            <!-- Col 3: FOLLOW US ON -->
            <div class="space-y-3.5">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Follow Us On</h3>
                <ul class="space-y-2.5 text-sm">
                    <li>
                        <a
                            href="https://www.youtube.com/@cricwire.official"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2.5 text-slate-700 hover:text-red-700 font-medium transition"
                        >
                            <span class="w-8 h-8 rounded-lg bg-white border border-slate-300 inline-flex items-center justify-center text-red-600">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                            </span>
                            <span>YouTube (@cricwire.official)</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="https://instagram.com/cricwire.in"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2.5 text-slate-700 hover:text-pink-700 font-medium transition"
                        >
                            <span class="w-8 h-8 rounded-lg bg-white border border-slate-300 inline-flex items-center justify-center text-pink-600">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/></svg>
                            </span>
                            <span>Instagram (@cricwire.in)</span>
                        </a>
                    </li>
                    <li>
                        <a
                            href="https://t.me/cricwireofficial"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2.5 text-slate-700 hover:text-sky-700 font-medium transition"
                        >
                            <span class="w-8 h-8 rounded-lg bg-white border border-slate-300 inline-flex items-center justify-center text-sky-600">
                                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 0C5.373 0 0 5.373 0 12s5.373 12 12 12 12-5.373 12-12S18.627 0 12 0zm5.894 8.221l-1.97 9.28c-.145.658-.537.818-1.084.508l-3-2.21-1.446 1.394c-.14.18-.357.295-.6.295-.002 0-.003 0-.005 0l.213-3.054 5.56-5.022c.24-.213-.054-.334-.373-.121l-6.869 4.326-2.96-.924c-.64-.203-.658-.64.135-.954l11.566-4.458c.538-.196 1.006.128.832.941z"/></svg>
                            </span>
                            <span>Telegram (@cricwireofficial)</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Col 4: QUICK LINKS -->
            <div class="space-y-3.5">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900">Quick Links</h3>
                <ul class="space-y-2.5 text-sm text-slate-600">
                    <li><a href="{{ url('/') }}" wire:navigate class="hover:text-slate-900 hover:underline underline-offset-4 transition">Home</a></li>
                    <li><a href="{{ route('schedule') }}" wire:navigate class="hover:text-slate-900 hover:underline underline-offset-4 transition">Schedule</a></li>
                    <li><a href="{{ route('series.index') }}" wire:navigate class="hover:text-slate-900 hover:underline underline-offset-4 transition">Series</a></li>
                    <li><a href="{{ route('news.index') }}" wire:navigate class="hover:text-slate-900 hover:underline underline-offset-4 transition">News</a></li>
                    <li><a href="{{ route('games.index') }}" wire:navigate class="hover:text-slate-900 hover:underline underline-offset-4 transition">Polls &amp; Games</a></li>
                </ul>
            </div>

        </div>

        <!-- Compliance & Legal Strip -->
        <div class="mt-10 pt-6 border-t border-slate-200 space-y-3 text-xs text-slate-600">
            <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-3">
                <div class="flex items-center flex-wrap gap-x-3 gap-y-1">
                    <span class="font-medium text-slate-700">&copy; {{ date('Y') }} CricWire. All rights reserved.</span>
                    <span class="text-slate-400">&bull;</span>
                    <span class="font-mono text-[10px] text-slate-500">Version 1.0.4</span>
                </div>
                <div class="flex items-center flex-wrap gap-x-4 gap-y-1 font-medium">
                    <a href="{{ url('/about-us') }}" wire:navigate class="hover:text-slate-900 transition">About Us</a>
                    <a href="{{ url('/privacy-policy') }}" wire:navigate class="hover:text-slate-900 transition">Privacy Policy</a>
                    <a href="{{ url('/terms-and-conditions') }}" wire:navigate class="hover:text-slate-900 transition">Terms of Use</a>
                    <a href="{{ url('/privacy-policy#grievance') }}" wire:navigate class="hover:text-slate-900 transition">Grievance</a>
                </div>
            </div>
            <p class="text-[11px] text-slate-500 leading-relaxed max-w-4xl">
                Cricwire does not promote or support real-money betting, gambling, or speculative markets. Match updates are informational (third-party APIs), and third-party ads are outside our endorsement.
            </p>
        </div>
    </div>
</footer>
