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
                    <span class="text-amber-700">Legal</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 mt-2 tracking-tight">Privacy Policy &amp; Disclaimers</h1>
                <p class="text-xs text-slate-600 mt-1">Effective Date: November 2026 | Cricwire Platform (cricwire.in)</p>
            </div>

            <div class="space-y-6 text-slate-700 text-sm leading-relaxed">

                <div class="bg-amber-50 border border-amber-300 rounded-2xl p-5 sm:p-6 shadow-sm space-y-3">
                    <h2 class="text-base font-semibold text-amber-900 flex items-center gap-2">
                        <x-cw-icon name="info" class="w-4 h-4 text-amber-700" /> Non-Gambling &amp; Informational Disclaimer
                    </h2>
                    <p class="text-xs sm:text-sm leading-relaxed">
                        <strong class="text-slate-900">CRICWIRE (cricwire.in) is strictly a live cricket score, sports statistics, ball-by-ball commentary, and informational sports analytics platform.</strong> We do <strong>NOT</strong> facilitate, operate, host, promote, or encourage real-money betting, gambling, wagering, bookmaking, or fantasy cash deposit games of any nature.
                    </p>
                    <p class="text-xs sm:text-sm leading-relaxed text-amber-900">
                        Cricwire does <strong>NOT</strong> collect deposits, accept wagers, or distribute cash payouts. Cricwire is not affiliated with, endorsed by, or partnered with any gambling or wagering operators. Any match rate indicators or analytical metrics displayed are simulated statistical numbers derived from publicly available historical data and third-party sports feeds for journalistic review.
                    </p>
                </div>

                <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-5 sm:p-6 shadow-sm space-y-3">
                    <h2 class="text-base font-semibold text-emerald-900 flex items-center gap-2">
                        <x-cw-icon name="star" class="w-4 h-4 text-emerald-700" /> Virtual Loyalty Points (CricGems) &amp; Fan Battles Policy
                    </h2>
                    <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-slate-700 leading-relaxed">
                        <li>
                            <strong class="text-slate-900">100% Virtual &amp; No Monetary Value:</strong> CricGems are free virtual loyalty points awarded for in-app engagement (such as account registration, daily login streaks, referrals, and free-to-play cricket fan challenges). CricGems have zero real-world currency or monetary value.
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
                            <strong class="text-slate-900">No Gambling or Wagering:</strong> Cricwire does not accept real-money deposits or facilitate betting or wagering; all friend battles are free recreational prediction challenges.
                        </li>
                    </ul>
                </div>

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">1.</span> Nature of Service
                    </h2>
                    <p>
                        Cricwire provides real-time cricket scores, live ball-by-ball commentary, team squads, tournament fixtures, player analytics, curated sports news, and interactive fan polls. The platform is created for cricket journalism, entertainment and sports insights.
                    </p>
                </section>

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">2.</span> Information We Collect
                    </h2>
                    <p>We respect your privacy and practice data minimization:</p>
                    <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-slate-700">
                        <li>
                            <strong class="text-slate-900">Google Sign-In:</strong> When you authenticate via Google Sign-In, we receive only your public profile name, verified email address, and avatar URL to authenticate your session and personalize community polls. We do not access your Google contacts, drive, or private files.
                        </li>
                        <li>
                            <strong class="text-slate-900">Local Device Storage:</strong> We use browser LocalStorage on your device to store UI preferences (such as pinned matches, hide/show filters, and sound notification settings). This data stays on your device and is not sold.
                        </li>
                        <li>
                            <strong class="text-slate-900">Telemetry &amp; Log Information:</strong> Standard server logs (IP addresses, browser user-agent, operating system, and request timestamps) are logged for security analysis, abuse prevention and performance monitoring.
                        </li>
                        <li>
                            <strong class="text-slate-900">Zero Financial Information:</strong> Because Cricwire does not conduct payments, betting or digital commerce, we never request, process or store card numbers, bank details, UPI PINs or crypto wallets.
                        </li>
                    </ul>
                </section>

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">3.</span> Third-Party Sports APIs &amp; Feeds
                    </h2>
                    <p>
                        Match fixtures, ball-by-ball updates, commentary and tournament points tables come from third-party sports data providers and APIs. While we make every effort to deliver instant updates, Cricwire makes no warranty regarding uninterrupted delivery or error-free feed synchronization.
                    </p>
                </section>

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">4.</span> Third-Party Ad Networks &amp; Cookies
                    </h2>
                    <p>
                        Cricwire may display banner advertisements, sponsored content or affiliate links served by third-party ad networks (such as Google AdSense or certified ad partners).
                    </p>
                    <ul class="list-disc pl-5 space-y-1.5 text-xs sm:text-sm text-slate-700">
                        <li>Third-party ad vendors, including Google, use cookies to serve ads based on prior visits to this or other websites.</li>
                        <li>You can opt out of personalized advertising by visiting Google's Ads Settings (<a href="https://www.google.com/settings/ads" target="_blank" rel="noopener noreferrer" class="text-amber-700 underline">google.com/settings/ads</a>).</li>
                        <li>Cricwire has no control over and assumes no responsibility for the content or privacy practices of linked third-party websites.</li>
                    </ul>
                </section>

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">5.</span> User Data Deletion &amp; Privacy Rights
                    </h2>
                    <p>In line with Google Play Developer Policies and global privacy standards, you retain control over your personal data:</p>
                    <ul class="list-disc pl-5 space-y-2 text-xs sm:text-sm text-slate-700">
                        <li>
                            <strong class="text-slate-900">Self-Service Account Deletion:</strong> Authenticated users can permanently delete their account and profile data at any time from <strong>More &rarr; Settings &rarr; Delete Account</strong> in the app.
                        </li>
                        <li>
                            <strong class="text-slate-900">Deletion by Email Request:</strong> You can also email our privacy team at <a href="mailto:team@cricwire.in" class="text-amber-700 underline">team@cricwire.in</a> with the subject "Data Deletion Request". After verification, your profile, poll responses and authorization tokens are permanently removed from our database within 48 hours.
                        </li>
                    </ul>
                </section>

                <section class="space-y-2 bg-white border border-slate-200 shadow-sm rounded-2xl p-5">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">6.</span> Children's Online Privacy Protection
                    </h2>
                    <p>
                        Cricwire does not knowingly solicit or collect personally identifiable information from children under 13. If you believe your child has provided us with personal data, contact us and we will promptly remove such records.
                    </p>
                </section>

                <section id="grievance" class="space-y-3 pt-6 border-t border-slate-200">
                    <h2 class="text-base font-semibold text-slate-900">
                        <span class="text-amber-700">7.</span> Grievance Officer &amp; Contact
                    </h2>
                    <p class="text-xs sm:text-sm text-slate-600">
                        For legal inquiries, copyright concerns, privacy questions or data deletion queries, contact our Compliance Officer:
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
