<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Cricwire Design System & Styleguide</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[var(--cp-bg)] text-[var(--cp-text)] antialiased min-h-screen p-4 md:p-8">
    <div class="max-w-6xl mx-auto space-y-10">
        <header class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-[var(--cp-line)]">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--cp-accent)]">Dev Only</p>
                <h1 class="text-2xl font-bold tracking-tight">Cricwire Design System</h1>
            </div>
            <button
                type="button"
                onclick="const h = document.documentElement; h.dataset.theme = h.dataset.theme === 'dark' ? 'light' : 'dark';"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-full border border-[var(--cp-line-strong)] bg-[var(--cp-surface)] text-sm font-medium hover:bg-[var(--cp-elevated)] transition min-h-[44px]">
                <x-cw-icon name="sun" class="w-4 h-4" />
                <span>Toggle Dark / Light</span>
            </button>
        </header>

        {{-- Color Tokens --}}
        <section class="space-y-4">
            <h2 class="text-lg font-bold">Color Tokens</h2>
            <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 gap-3">
                @foreach ([
                    ['--cp-bg', 'Background'],
                    ['--cp-surface', 'Surface'],
                    ['--cp-elevated', 'Elevated'],
                    ['--cp-accent', 'Accent (Emerald)'],
                    ['--cp-live', 'Live'],
                    ['--cp-warning', 'Warning'],
                    ['--cp-info', 'Info'],
                    ['--cp-text', 'Text Primary'],
                    ['--cp-text-secondary', 'Text Secondary'],
                    ['--cp-muted', 'Text Muted'],
                ] as [$var, $label])
                    <div class="rounded-xl border border-[var(--cp-line)] bg-[var(--cp-surface)] p-3 space-y-2">
                        <div class="h-10 rounded-lg border border-[var(--cp-line)]" style="background: var({{ $var }})"></div>
                        <div class="text-xs font-semibold">{{ $label }}</div>
                        <div class="text-[11px] font-mono text-[var(--cp-text-secondary)]">{{ $var }}</div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Typography & Tabular Nums --}}
        <section class="space-y-4">
            <h2 class="text-lg font-bold">Typography & Tabular Numerals</h2>
            <div class="rounded-xl border border-[var(--cp-line)] bg-[var(--cp-surface)] p-6 space-y-3">
                <p class="text-2xl font-bold">H1: Live Cricket Scores & Ball-by-Ball Commentary</p>
                <p class="text-lg font-semibold">H2: Section Header</p>
                <p class="text-sm text-[var(--cp-text-secondary)]">Body secondary: Team banao, tournament chalao, har ball phone se score karo.</p>
                <div class="flex items-center gap-6 pt-2 tabular-nums text-lg font-bold">
                    <span>IND 184/4 (18.2)</span>
                    <span class="text-[var(--cp-accent)]">CRR 10.03</span>
                    <span class="text-[var(--cp-warning)]">RRR 11.40</span>
                </div>
            </div>
        </section>

        {{-- Buttons & Chips --}}
        <section class="space-y-4">
            <h2 class="text-lg font-bold">Buttons & Chips</h2>
            <div class="rounded-xl border border-[var(--cp-line)] bg-[var(--cp-surface)] p-6 flex flex-wrap items-center gap-3">
                <button class="px-4 py-2.5 rounded-xl bg-[var(--cp-accent)] text-slate-950 font-semibold text-sm min-h-[44px]">Primary CTA</button>
                <button class="px-4 py-2.5 rounded-xl border border-[var(--cp-line-strong)] bg-[var(--cp-elevated)] text-[var(--cp-text)] font-semibold text-sm min-h-[44px]">Secondary CTA</button>
                <button class="px-4 py-2.5 rounded-xl text-[var(--cp-text-secondary)] hover:text-[var(--cp-text)] font-medium text-sm min-h-[44px]">Ghost Button</button>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[var(--cp-live)]/15 text-[var(--cp-live)] text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-[var(--cp-live)] animate-pulse"></span> LIVE
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[var(--cp-elevated)] text-[var(--cp-text-secondary)] text-xs font-semibold">
                    <x-cw-icon name="clock" class="w-3.5 h-3.5" /> STARTING SOON
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full border border-[var(--cp-line)] text-[var(--cp-muted)] text-xs font-medium">
                    Awaiting live data
                </span>
            </div>
        </section>

        {{-- Skeleton & EmptyState --}}
        <section class="space-y-4">
            <h2 class="text-lg font-bold">Skeleton & EmptyState</h2>
            <div class="grid md:grid-cols-2 gap-4">
                <div class="rounded-xl border border-[var(--cp-line)] bg-[var(--cp-surface)] p-4 space-y-3 animate-pulse">
                    <div class="h-3 w-1/3 rounded bg-[var(--cp-elevated)]"></div>
                    <div class="h-5 w-3/4 rounded bg-[var(--cp-elevated)]"></div>
                    <div class="h-5 w-2/3 rounded bg-[var(--cp-elevated)]"></div>
                </div>
                <div class="rounded-xl border border-[var(--cp-line)] bg-[var(--cp-surface)] p-6 text-center space-y-2">
                    <x-cw-icon name="trophy" class="w-8 h-8 mx-auto text-[var(--cp-accent)]" />
                    <p class="font-semibold">Pehla match schedule karo</p>
                    <p class="text-xs text-[var(--cp-text-secondary)]">Apne area ki team banao aur live scoring shuru karo.</p>
                </div>
            </div>
        </section>
    </div>
</body>
</html>
