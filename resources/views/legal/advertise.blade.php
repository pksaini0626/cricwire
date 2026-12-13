@extends('components.layouts.app')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-100 font-sans antialiased pb-24 selection:bg-amber-500 selection:text-black flex flex-col justify-between">
    <div>
        <x-header />

        <main class="max-w-4xl mx-auto px-4 sm:px-6 py-8 sm:py-10">
            <div class="border-b border-slate-800 pb-5 mb-8">
                <div class="flex items-center gap-2 text-xs font-black uppercase tracking-widest text-amber-400">
                    <a href="{{ route('home') }}" wire:navigate class="hover:underline text-slate-400">Home</a>
                    <span>/</span>
                    <span>Advertise With Us</span>
                </div>
                <h1 class="text-2xl sm:text-4xl font-black text-white mt-2 tracking-tight">Advertise With Us</h1>
                <p class="text-xs text-slate-400 mt-2">Reach passionate cricket fans across live scores, news, and local tournaments</p>
            </div>

            <div class="space-y-6 text-slate-300 text-sm leading-relaxed">
                <div class="rounded-2xl bg-slate-900/70 border border-slate-800 p-6 space-y-4">
                    <h2 class="text-lg font-bold text-white">Partner With Cricwire</h2>
                    <p class="text-slate-400">
                        Cricwire connects brands with engaged cricket audiences during live international matches, domestic leagues, and grassroots local tournaments.
                    </p>
                    <ul class="list-disc list-inside space-y-1.5 text-slate-300">
                        <li>Display banners &amp; high-visibility match-page placements</li>
                        <li>Sponsored local cricket tournaments &amp; scorecards</li>
                        <li>Branded editorial features &amp; match previews</li>
                    </ul>
                    <div class="pt-2">
                        <a href="mailto:admin@cricwire.in?subject=Advertising%20Inquiry%20-%20Cricwire" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 text-slate-950 font-bold hover:bg-amber-400 transition">
                            <span>✉️</span>
                            <span>Contact: admin@cricwire.in</span>
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <x-footer />
</div>
@endsection
