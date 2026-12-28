@extends('components.layouts.app')

@section('content')
<div class="min-h-screen bg-slate-50 text-slate-900 font-sans antialiased pb-24 selection:bg-amber-500 selection:text-black flex flex-col justify-between">
    <div>
        <x-header />

        <main class="max-w-4xl mx-auto px-4 sm:px-6 py-8 sm:py-10">
            <div class="border-b border-slate-200 pb-5 mb-8">
                <div class="flex items-center gap-2 text-xs font-medium text-slate-500">
                    <a href="{{ route('home') }}" wire:navigate class="hover:text-slate-900">Home</a>
                    <span>/</span>
                    <span class="text-amber-700">About Us</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 mt-2 tracking-tight">About Cricwire</h1>
                <p class="text-sm text-slate-600 mt-1">Fast live cricket scores, statistics and news, without the clutter.</p>
            </div>

            <div class="space-y-6 text-slate-700 text-sm leading-relaxed">

                <div class="rounded-2xl bg-white border border-slate-200 shadow-sm p-6 sm:p-8 space-y-3">
                    <h2 class="text-lg sm:text-xl font-bold text-slate-900">Your cricket companion</h2>
                    <p class="text-slate-700">
                        Cricwire (<a href="https://cricwire.in/" class="text-amber-700 hover:underline">cricwire.in</a>) is a cricket information and statistics platform built by cricket fans, for cricket fans. We built it with one goal: deliver fast, accurate and clean cricket updates without unnecessary clutter.
                    </p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                        <div class="w-9 h-9 rounded-lg bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-700 mb-3">
                            <x-cw-icon name="bolt" class="w-4 h-4" />
                        </div>
                        <h3 class="text-sm font-semibold text-slate-900 mb-1">Fast cricket updates</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Real-time scores, ball-by-ball commentary and match status across international, T20 league and domestic matches.
                        </p>
                    </div>

                    <div class="bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                        <div class="w-9 h-9 rounded-lg bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-700 mb-3">
                            <x-cw-icon name="poll" class="w-4 h-4" />
                        </div>
                        <h3 class="text-sm font-semibold text-slate-900 mb-1">Complete match data</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Scorecards, partnership breakdowns, run-rate graphs, bowling figures and head-to-head records for major competitions.
                        </p>
                    </div>

                    <div class="bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                        <div class="w-9 h-9 rounded-lg bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-700 mb-3">
                            <x-cw-icon name="newspaper" class="w-4 h-4" />
                        </div>
                        <h3 class="text-sm font-semibold text-slate-900 mb-1">News and fan polls</h3>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Cricket journalism, match previews and fan polls for entertainment and engagement only.
                        </p>
                    </div>
                </div>

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5 sm:p-6">
                    <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                        <x-cw-icon name="star" class="w-4 h-4 text-amber-700" /> Our mission
                    </h2>
                    <p>
                        Our mission is to give cricket fans honest, fast and accessible match data. Cricket information should be free from spam and deceptive gambling advertising, and should work well on both mobile and web.
                    </p>
                </section>

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5 sm:p-6">
                    <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                        <x-cw-icon name="shield-check" class="w-4 h-4 text-emerald-700" /> Editorial independence
                    </h2>
                    <p>
                        Cricwire is strictly a sports information, journalism and statistics portal. We do not operate any betting or real-money gaming activity. All third-party team marks, competition trademarks and player names belong to their respective owners and are used for sports commentary and news reporting.
                    </p>
                </section>

                <section class="space-y-2 bg-slate-100 border border-slate-200 rounded-2xl p-5 sm:p-6">
                    <p class="text-xs sm:text-sm text-slate-600">
                        <strong class="text-slate-900">Disclaimer:</strong> Cricwire is an independent cricket information platform, not affiliated with any cricket board, league or broadcaster. Match data is sourced from third-party providers and presented for informational purposes only.
                    </p>
                </section>

                <section class="space-y-3 pt-6 border-t border-slate-200">
                    <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                        <x-cw-icon name="mail" class="w-4 h-4 text-amber-700" /> Connect with us
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-600">
                        Editorial tips, feature requests, partnership inquiries or feedback are welcome:
                    </p>
                    <div class="flex flex-wrap gap-3">
                        <a href="mailto:team@cricwire.in" class="inline-flex items-center gap-2 bg-white border border-slate-200 hover:border-amber-300 hover:bg-amber-50 rounded-xl px-4 py-2.5 text-xs sm:text-sm font-medium text-amber-700 transition">
                            <x-cw-icon name="mail" class="w-4 h-4" />
                            <span>team@cricwire.in</span>
                        </a>
                        <a href="{{ route('home') }}" wire:navigate class="inline-flex items-center gap-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl px-4 py-2.5 text-xs sm:text-sm font-medium transition">
                            <x-cw-icon name="live" class="w-4 h-4" />
                            <span>Live scores</span>
                        </a>
                    </div>
                </section>

            </div>
        </main>
    </div>

    <x-footer />
    <x-bottom-nav activeTab="more" />
</div>
@endsection
