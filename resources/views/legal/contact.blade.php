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
                    <span class="text-amber-700">Contact Us</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 mt-2 tracking-tight">Contact Us</h1>
                <p class="text-sm text-slate-600 mt-1">Questions, feedback, local cricket support or partnerships</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm leading-relaxed">
                <div class="rounded-2xl bg-white border border-slate-200 shadow-sm p-6 space-y-3">
                    <h2 class="text-base font-semibold text-slate-900 flex items-center gap-2">
                        <x-cw-icon name="mail" class="w-4 h-4 text-amber-700" /> Direct email
                    </h2>
                    <p class="text-slate-600">For general inquiries, editorial feedback or technical support, email our team:</p>
                    <a href="mailto:team@cricwire.in" class="inline-flex items-center gap-2 text-amber-700 hover:text-amber-800 hover:underline font-semibold">
                        <x-cw-icon name="mail" class="w-4 h-4" />
                        <span>team@cricwire.in</span>
                    </a>
                </div>

                <div class="rounded-2xl bg-white border border-slate-200 shadow-sm p-6 space-y-3">
                    <h2 class="text-base font-semibold text-slate-900 flex items-center gap-2">
                        <x-cw-icon name="trophy" class="w-4 h-4 text-emerald-700" /> Local cricket
                    </h2>
                    <p class="text-slate-600">Want to list your local team or organise a tournament on Cricwire?</p>
                    <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-2 text-emerald-700 hover:text-emerald-800 hover:underline font-semibold">
                        <span>Explore Local Cricket</span>
                        <x-cw-icon name="arrow-right" class="w-4 h-4" />
                    </a>
                </div>
            </div>
        </main>
    </div>

    <x-footer />
</div>
@endsection
