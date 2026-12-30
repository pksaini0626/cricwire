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
                    <span class="text-amber-700">Terms &amp; Conditions</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 mt-2 tracking-tight">Terms and Conditions</h1>
                <p class="text-xs text-slate-600 mt-1">Effective Date: November 2026 | Cricwire Platform (cricwire.in)</p>
            </div>

            <div class="space-y-5 text-slate-700 text-sm leading-relaxed">

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">1.</span> Acceptance of Terms
                    </h2>
                    <p>
                        By visiting, accessing, downloading, or using the Cricwire platform (including the website at <a href="https://cricwire.in" class="text-amber-700 underline">cricwire.in</a>, mobile applications, progressive web applications, and related digital APIs), you acknowledge that you have read, understood, and agreed to be bound by these Terms and Conditions and our Privacy Policy. If you do not agree with any part of these terms, please discontinue using Cricwire immediately.
                    </p>
                </section>

                <section class="space-y-3 bg-amber-50 border border-amber-300 rounded-2xl p-5 sm:p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-amber-900 flex items-center gap-2">
                        <x-cw-icon name="info" class="w-4 h-4 text-amber-700" /> 2. Non-Gambling &amp; Strict Informational Nature
                    </h2>
                    <p class="text-xs sm:text-sm leading-relaxed">
                        Cricwire is an independent digital sports media portal providing sports news, match schedules, live score updates, ball-by-ball editorial feeds, player profiles, and statistical telemetry.
                    </p>
                    <ul class="list-disc pl-5 space-y-1.5 text-xs sm:text-sm text-amber-900">
                        <li>Cricwire does <strong>NOT</strong> operate, sponsor, facilitate, or promote sports betting, bookmaking, real-money wagering, lotteries, or fantasy cash competitions.</li>
                        <li>No monetary deposits, bets, wagers, or financial exchanges are ever conducted or accepted through Cricwire.</li>
                        <li>Any statistics, win probabilities, or run rate indicators are computed or sourced for purely editorial and mathematical fan analysis. They must never be construed as betting tips or solicitations to gamble.</li>
                    </ul>
                </section>

                <section class="space-y-3 bg-emerald-50 border border-emerald-200 rounded-2xl p-5 sm:p-6 shadow-sm">
                    <h2 class="text-base font-semibold text-emerald-900 flex items-center gap-2">
                        <x-cw-icon name="star" class="w-4 h-4 text-emerald-700" /> Virtual Loyalty Points (CricGems) &amp; Fan Battles Policy
                    </h2>
                    <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-slate-700 leading-relaxed">
                        <li>
                            <strong class="text-slate-900">100% Virtual &amp; No Monetary Value:</strong> CricGems are free virtual loyalty points awarded solely for in-app engagement (such as account registration, daily login streaks, referrals, and free-to-play cricket fan challenges). CricGems have zero real-world currency or monetary value.
                        </li>
                        <li>
                            <strong class="text-slate-900">No Redemption, Conversion, or Withdrawal:</strong> CricGems cannot be redeemed for cash, UPI transfers, bank payouts, gift vouchers, cryptocurrency, or any tangible goods, nor can they be converted into any fiat or digital currency.
                        </li>
                        <li>
                            <strong class="text-slate-900">Non-Transferable Between Users:</strong> Users cannot send, gift, trade, sell, or transfer CricGems to any other user account.
                        </li>
                        <li>
                            <strong class="text-slate-900">Account Deletion &amp; Forfeiture:</strong> Upon deleting your Cricwire account (via <em>More &rarr; Delete My Account</em>) or account termination for policy violations, your entire CricGems balance, streak progress, and battle history are permanently erased and forfeited without compensation.
                        </li>
                        <li>
                            <strong class="text-slate-900">No Gambling or Wagering:</strong> Cricwire does not accept real-money deposits or facilitate betting/wagering; all friend battles are strictly free recreational skill/prediction challenges.
                        </li>
                    </ul>
                </section>

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">3.</span> Acceptable Use &amp; Conduct
                    </h2>
                    <p>When interacting with Cricwire features, fan polls, comments, and community channels, you agree not to:</p>
                    <ul class="list-disc pl-5 space-y-1.5 text-xs sm:text-sm text-slate-700">
                        <li>Engage in abusive, defamatory, threatening, vulgar, or discriminatory conduct towards cricket teams, players, or other community members.</li>
                        <li>Deploy scraping bots, automated scrapers, spiders, or automated requests designed to overwhelm server capacity, bypass rate-limits, or hijack our API feeds without written permission.</li>
                        <li>Post unsolicited promotional spam, betting tips, Telegram channel links, or unauthorized affiliate invitations.</li>
                        <li>Attempt to reverse-engineer, decompile, or compromise the security architecture of the Cricwire web or mobile application.</li>
                    </ul>
                </section>

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">4.</span> Intellectual Property &amp; Fair Use
                    </h2>
                    <p>
                        All original editorial content, codebases, UI designs, graphics, branding, and proprietary algorithms on Cricwire are the intellectual property of Cricwire.
                    </p>
                    <p class="text-xs sm:text-sm text-slate-600">
                        Third-party cricket team names, club badges, competition logos (e.g., ICC, BCCI, IPL), and player names displayed on this platform are registered trademarks of their respective governing boards and entities. Their display on Cricwire is purely for non-commercial identification, journalistic reporting, and sports editorial reference under the doctrine of Fair Use. Cricwire claims no affiliation with or endorsement by these sports bodies.
                    </p>
                </section>

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">5.</span> Third-Party Sports Feeds &amp; Accuracy Disclaimers
                    </h2>
                    <p>
                        Live scores, ball trajectories, commentaries, and tournament standings are aggregated using third-party automated sports feeds and rapid telemetry. While we engineer our systems for maximum uptime and precision, live events are subject to technical interruptions, network lag, or third-party feed latency. Cricwire does not warrant that live score coverage will always be error-free or uninterrupted.
                    </p>
                </section>

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">6.</span> Limitation of Liability
                    </h2>
                    <p>
                        In no event shall Cricwire, its developers, operators, or affiliates be liable for any direct, indirect, incidental, consequential, or punitive damages arising out of your access to or inability to use the service, reliance on any sports scores or editorial analysis, or any interactions with third-party websites linked through advertisements. The service is provided on an "AS IS" and "AS AVAILABLE" basis.
                    </p>
                </section>

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">7.</span> Local Tournaments and Payments
                    </h2>
                    <p>
                        CricWire is solely a platform where organisers list local cricket tournaments and teams can discover and join them.
                    </p>
                    <ul class="list-disc pl-5 space-y-1.5 text-xs sm:text-sm text-slate-700">
                        <li>Any entry fee shown for a tournament is collected directly by the organiser. CricWire does not collect any payment, and the tournament feature is completely free to use.</li>
                        <li>Before making any payment, teams should independently confirm all tournament details directly with the organiser.</li>
                        <li>CricWire is not responsible for any payment made to an organiser, any refund, or any financial dispute or fraud. All payment disputes must be resolved directly with the organiser.</li>
                    </ul>
                </section>

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">8.</span> Modifications &amp; Governing Law
                    </h2>
                    <p>
                        We reserve the right to amend these Terms and Conditions at any time. Any changes will be posted on this page with an updated effective date. Continued usage of Cricwire following modifications signifies your acceptance of the revised terms.
                    </p>
                </section>

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">8.</span> YouTube Live Stream Embeds
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-600">
                        Local match creators, tournament organisers, and assigned scorers may attach a YouTube live stream link to a local match page only if they own the stream or have explicit permission to share it. CricWire embeds the official YouTube player directly and does not host, copy, download, proxy, or monetize these streams, nor does it charge viewers to watch them. Viewers can report any unauthorized or inappropriate stream using the "Report Stream" button on the match page, and CricWire administrators can remove reported links promptly.
                    </p>
                </section>

                <section class="space-y-3 pt-6 border-t border-slate-200">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">9.</span> Contact Us
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-600">
                        If you have questions or concerns regarding our Terms and Conditions, reach out to us at:
                    </p>
                    <a href="mailto:team@cricwire.in" class="inline-flex items-center gap-2 bg-white border border-slate-200 hover:border-amber-300 rounded-xl px-4 py-2.5 text-xs sm:text-sm font-mono text-amber-700 transition">
                        <x-cw-icon name="mail" class="w-4 h-4" />
                        <span>team@cricwire.in</span>
                    </a>
                </section>

            </div>
        </main>
    </div>

    <x-footer />
    <x-bottom-nav activeTab="more" />
</div>
@endsection
