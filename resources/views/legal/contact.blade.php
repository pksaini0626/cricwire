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
                    <span>Contact Us</span>
                </div>
                <h1 class="text-2xl sm:text-4xl font-black text-white mt-2 tracking-tight">Contact Us</h1>
                <p class="text-xs text-slate-400 mt-2">Questions, feedback, local cricket support, or partnerships</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-slate-300 text-sm leading-relaxed">
                <div class="rounded-2xl bg-slate-900/70 border border-slate-800 p-6 space-y-3">
                    <h2 class="text-base font-bold text-white">Direct Email</h2>
                    <p class="text-slate-400">For general inquiries, editorial feedback, or technical support, reach out to our team directly:</p>
                    <a href="mailto:admin@cricwire.in" class="inline-flex items-center gap-2 text-amber-400 hover:text-amber-300 font-bold">
                        <span>✉️</span>
                        <span>admin@cricwire.in</span>
                    </a>
                </div>

                <div class="rounded-2xl bg-slate-900/70 border border-slate-800 p-6 space-y-3">
                    <h2 class="text-base font-bold text-white">Local Cricket &amp; Tournaments</h2>
                    <p class="text-slate-400">Want to list your local team or organise a tournament on Cricwire?</p>
                    <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-2 text-emerald-400 hover:text-emerald-300 font-bold">
                        <span>🏏</span>
                        <span>Explore Local Cricket →</span>
                    </a>
                </div>
            </div>
        </main>
    </div>

    <x-footer />
</div>
@endsection
