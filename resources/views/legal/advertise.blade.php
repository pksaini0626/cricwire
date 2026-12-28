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
                    <span class="text-amber-700">Advertise With Us</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 mt-2 tracking-tight">Advertise With Us</h1>
                <p class="text-sm text-slate-600 mt-1">Reach cricket fans across live scores, news and local tournaments</p>
            </div>

            <div class="space-y-6 text-sm leading-relaxed">
                <div class="rounded-2xl bg-white border border-slate-200 shadow-sm p-6 space-y-4">
                    <h2 class="text-base font-semibold text-slate-900">Partner with Cricwire</h2>
                    <p class="text-slate-700">
                        Cricwire connects brands with engaged cricket audiences during live international matches, domestic leagues and grassroots local tournaments.
                    </p>
                    <ul class="list-disc pl-5 space-y-1.5 text-slate-700">
                        <li>Display banners and match-page placements</li>
                        <li>Sponsored local cricket tournaments and scorecards</li>
                        <li>Branded editorial features and match previews</li>
                    </ul>
                    <div class="pt-2">
                        <a href="mailto:team@cricwire.in?subject=Advertising%20Inquiry%20-%20Cricwire" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-500 text-slate-950 text-sm font-medium hover:bg-amber-400 shadow-sm transition">
                            <x-cw-icon name="mail" class="w-4 h-4" />
                            <span>Email: team@cricwire.in</span>
                        </a>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <x-footer />
</div>
@endsection
