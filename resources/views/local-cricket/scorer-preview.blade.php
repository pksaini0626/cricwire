<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Scorer UI/UX Preview (Testing) | CricWire</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-950 text-white antialiased">
    <div x-data="{
        runs: 84,
        wickets: 2,
        legalBalls: 57,
        target: 125,
        striker: 'Rahul Sharma',
        nonStriker: 'Arjun (Unverified)',
        bowler: 'Vikram Singh',
        overChips: ['1', '•', '4', 'WD'],
        showWicket: false,
        showExtras: false,
        wicketType: 'Bowled',
        runOutRuns: 0,
        score(r) {
            this.runs += r;
            this.legalBalls += 1;
            this.overChips.push(r === 0 ? '•' : String(r));
            if (this.overChips.length > 6) this.overChips = this.overChips.slice(-6);
            if (r % 2 === 1) this.swap();
        },
        swap() {
            [this.striker, this.nonStriker] = [this.nonStriker, this.striker];
        },
        get oversText() {
            return Math.floor(this.legalBalls / 6) + '.' + (this.legalBalls % 6);
        },
        get crr() {
            return this.legalBalls > 0 ? (this.runs / (this.legalBalls / 6)).toFixed(2) : '0.00';
        },
        get rrr() {
            const rem = Math.max(0, 120 - this.legalBalls);
            const need = Math.max(0, this.target - this.runs);
            return rem > 0 ? ((need / rem) * 6).toFixed(2) : '0.00';
        }
    }" class="min-h-[100dvh] flex flex-col">
        {{-- Top Compact Score Header --}}
        <header class="shrink-0 border-b border-slate-800 bg-slate-900/95 px-3 py-2.5 sm:px-5">
            <div class="mx-auto max-w-6xl flex flex-wrap items-center justify-between gap-2">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 text-xs text-slate-400">
                        <span class="rounded bg-amber-500/20 border border-amber-500/40 px-1.5 py-0.5 text-[10px] font-black text-amber-300">UI/UX PREVIEW</span>
                        <span>Mumbai Strikers vs Pune Warriors</span>
                    </div>
                    <div class="mt-1 flex items-baseline gap-3">
                        <span class="text-xl sm:text-2xl font-black tracking-tight text-white">
                            MUM <span x-text="runs"></span>/<span x-text="wickets"></span>
                        </span>
                        <span class="text-sm font-bold text-slate-300">(<span x-text="oversText"></span> ov)</span>
                        <span class="text-xs font-semibold text-emerald-400">CRR: <span x-text="crr"></span></span>
                    </div>
                    <div class="mt-0.5 text-xs font-semibold text-amber-300">
                        Target: <span x-text="target"></span> • Need <span x-text="Math.max(0, target - runs)"></span> in <span x-text="Math.max(0, 120 - legalBalls)"></span> balls • RRR: <span x-text="rrr"></span>
                    </div>
                </div>
                <span class="rounded-full bg-emerald-500/20 border border-emerald-500/40 px-2.5 py-1 text-[11px] font-bold text-emerald-300">Active Scorer</span>
            </div>

            {{-- Current Over Ball Chips --}}
            <div class="mx-auto max-w-6xl mt-2 flex items-center gap-1.5 overflow-x-auto pb-0.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 shrink-0">This Over:</span>
                <template x-for="(chip, idx) in overChips" :key="idx">
                    <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full border border-slate-700 bg-slate-800 px-1.5 text-[11px] font-black text-slate-200" x-text="chip"></span>
                </template>
            </div>
        </header>

        {{-- Main Content --}}
        <main class="mx-auto w-full max-w-6xl flex-1 flex flex-col md:grid md:grid-cols-12 gap-3 p-3 sm:p-5 overflow-hidden">
            <section class="md:col-span-7 flex flex-col justify-between gap-3 h-full">
                {{-- Active Players Strip --}}
                <div class="rounded-2xl border border-slate-800 bg-slate-900 p-3 grid grid-cols-3 gap-2 text-xs">
                    <button type="button" @click="swap()" class="text-left rounded-xl border border-emerald-500/40 bg-emerald-500/10 p-2.5">
                        <div class="text-[10px] font-bold uppercase text-emerald-400">Striker *</div>
                        <div class="mt-0.5 font-black text-white truncate" x-text="striker"></div>
                    </button>
                    <div class="rounded-xl border border-slate-800 bg-slate-950 p-2.5">
                        <div class="text-[10px] font-bold uppercase text-slate-400">Non-Striker</div>
                        <div class="mt-0.5 font-bold text-slate-200 truncate" x-text="nonStriker"></div>
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-950 p-2.5">
                        <div class="text-[10px] font-bold uppercase text-slate-400">Bowler</div>
                        <div class="mt-0.5 font-bold text-amber-300 truncate" x-text="bowler"></div>
                    </div>
                </div>

                {{-- Bottom Thumb Keypad --}}
                <div class="mt-auto rounded-2xl border border-slate-800 bg-slate-900 p-3 space-y-2">
                    <div class="grid grid-cols-4 gap-2">
                        <button type="button" @click="score(0)" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-700 bg-slate-800 text-base font-black text-white hover:bg-slate-700">0</button>
                        <button type="button" @click="score(1)" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-700 bg-slate-800 text-base font-black text-white hover:bg-slate-700">1</button>
                        <button type="button" @click="score(2)" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-700 bg-slate-800 text-base font-black text-white hover:bg-slate-700">2</button>
                        <button type="button" @click="score(3)" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-700 bg-slate-800 text-base font-black text-white hover:bg-slate-700">3</button>

                        <button type="button" @click="score(4)" class="cursor-pointer min-h-[52px] rounded-xl bg-emerald-500 text-base font-black text-slate-950 hover:bg-emerald-400">4</button>
                        <button type="button" @click="score(6)" class="cursor-pointer min-h-[52px] rounded-xl bg-amber-500 text-base font-black text-slate-950 hover:bg-amber-400">6</button>
                        <button type="button" @click="showExtras = true" class="cursor-pointer min-h-[52px] rounded-xl border border-sky-500/40 bg-sky-500/15 text-sm font-black text-sky-300">WD</button>
                        <button type="button" @click="showExtras = true" class="cursor-pointer min-h-[52px] rounded-xl border border-sky-500/40 bg-sky-500/15 text-sm font-black text-sky-300">NB</button>

                        <button type="button" @click="showExtras = true" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-700 bg-slate-800 text-xs font-black text-slate-200">B / LB</button>
                        <button type="button" @click="showWicket = true" class="cursor-pointer min-h-[52px] rounded-xl bg-red-600 text-base font-black text-white hover:bg-red-500">W</button>
                        <button type="button" @click="swap()" class="cursor-pointer min-h-[52px] rounded-xl border border-slate-700 bg-slate-800 text-xs font-bold text-slate-200">Swap</button>
                        <button type="button" @click="if (legalBalls > 0) legalBalls--" class="cursor-pointer min-h-[52px] rounded-xl border border-amber-500/40 bg-amber-500/10 text-xs font-black text-amber-300">Undo</button>
                    </div>
                </div>
            </section>

            <aside class="hidden md:flex md:col-span-5 flex-col rounded-2xl border border-slate-800 bg-slate-900 p-4">
                <h3 class="text-xs font-black uppercase tracking-wider text-slate-400 mb-3">Ball-by-Ball Feed (Preview)</h3>
                <div class="space-y-2 text-xs text-slate-300">
                    <div class="rounded-xl border border-slate-800 bg-slate-950 px-3 py-2">
                        <span class="font-mono font-bold text-emerald-400">9.3</span> — Vikram Singh to Rahul Sharma, FOUR!
                    </div>
                    <div class="rounded-xl border border-slate-800 bg-slate-950 px-3 py-2">
                        <span class="font-mono font-bold text-emerald-400">9.2</span> — Vikram Singh to Arjun (Unverified), 1 run.
                    </div>
                </div>
            </aside>
        </main>

        {{-- Wicket Preview Modal --}}
        <div x-show="showWicket" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4">
            <div class="w-full max-w-md rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-3">
                <h3 class="text-base font-black text-red-400">Record Wicket (Preview)</h3>
                <select x-model="wicketType" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                    <option>Bowled</option>
                    <option>Caught</option>
                    <option>LBW</option>
                    <option>Run Out</option>
                    <option>Stumped</option>
                    <option>Hit Wicket</option>
                </select>
                <div x-show="wicketType === 'Run Out'" class="space-y-2">
                    <label class="block text-xs font-bold text-slate-400">Runs Completed Before Run Out</label>
                    <select x-model.number="runOutRuns" class="w-full rounded-xl border border-slate-700 bg-slate-950 px-3 py-2 text-sm text-white">
                        <option value="0">0</option>
                        <option value="1">1</option>
                        <option value="2">2</option>
                        <option value="3">3</option>
                        <option value="4">4</option>
                    </select>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showWicket = false" class="rounded-xl border border-slate-700 px-4 py-2 text-xs font-bold text-slate-300">Cancel</button>
                    <button type="button" @click="wickets++; runs += (wicketType === 'Run Out' ? runOutRuns : 0); legalBalls++; showWicket = false" class="rounded-xl bg-red-600 px-4 py-2 text-xs font-black text-white">Confirm</button>
                </div>
            </div>
        </div>

        {{-- Extras Preview Modal --}}
        <div x-show="showExtras" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4">
            <div class="w-full max-w-sm rounded-2xl border border-slate-800 bg-slate-900 p-5 space-y-3">
                <h3 class="text-base font-black text-sky-300">Extras (Preview)</h3>
                <p class="text-xs text-slate-400">Tap Confirm to add +1 extra run.</p>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="showExtras = false" class="rounded-xl border border-slate-700 px-4 py-2 text-xs font-bold text-slate-300">Cancel</button>
                    <button type="button" @click="runs++; showExtras = false" class="rounded-xl bg-sky-500 px-4 py-2 text-xs font-black text-slate-950">Confirm (+1)</button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
