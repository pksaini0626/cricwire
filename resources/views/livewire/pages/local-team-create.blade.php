<div class="min-h-screen bg-[var(--cp-bg,#f5f9f6)] text-slate-900 pb-24">
    <x-header />

    <main class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6 sm:space-y-8">
        <div class="max-w-4xl mx-auto space-y-6">
            <div>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-bold text-emerald-700 hover:text-emerald-800 transition">
                        ← Back to Local Cricket
                    </a>
                    <a href="{{ route('local-cricket.teams.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-600 hover:text-emerald-700 transition">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                        </svg>
                        Back to Teams
                    </a>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 mt-2">Create Local Team</h1>
                <p class="text-sm text-slate-600">You will automatically be assigned as the Team Admin. You can assign yourself or any squad member as Captain.</p>
            </div>

            @if (session('error'))
                <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ session('error') }}
                </div>
            @endif

            @if(isset($myTeams) && $myTeams->isNotEmpty())
                <section class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900">Your Teams ({{ $myTeams->count() }})</h2>
                        <a href="{{ route('local-cricket.teams.index') }}" wire:navigate class="text-xs font-bold text-emerald-700 hover:underline">View All</a>
                    </div>
                    <div class="flex gap-3 overflow-x-auto pb-2 snap-x snap-mandatory" style="scrollbar-width: thin;">
                        @foreach($myTeams as $t)
                            <div class="snap-start min-w-[260px] max-w-[280px] shrink-0 rounded-2xl border border-slate-200 bg-white shadow-sm p-4 flex flex-col justify-between gap-3">
                                <div class="flex items-start gap-3">
                                    @if($t->logo_url)
                                        <img src="{{ $t->logo_url }}" alt="{{ $t->name }}" class="w-12 h-12 rounded-xl object-cover border border-slate-200 bg-slate-50 shrink-0">
                                    @else
                                        <div class="w-12 h-12 rounded-xl bg-emerald-100 border border-emerald-200 text-emerald-800 font-extrabold text-sm flex items-center justify-center shrink-0">
                                            {{ $t->initials }}
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <h3 class="text-sm font-bold text-slate-900 truncate">{{ $t->name }}</h3>
                                        <span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                            {{ $t->role }}
                                        </span>
                                        @if($t->date_label)
                                            <div class="text-[11px] text-slate-500 mt-1">{{ $t->date_label }}</div>
                                        @endif
                                    </div>
                                </div>

                                <div class="grid grid-cols-3 gap-2 pt-2.5 border-t border-slate-100 text-center">
                                    <div class="rounded-lg bg-slate-50 py-1.5">
                                        <div class="text-[10px] font-semibold text-slate-500 uppercase">Played</div>
                                        <div class="text-sm font-extrabold text-slate-900 tabular-nums">{{ $t->played }}</div>
                                    </div>
                                    <div class="rounded-lg bg-emerald-50 py-1.5">
                                        <div class="text-[10px] font-semibold text-emerald-700 uppercase">Won</div>
                                        <div class="text-sm font-extrabold text-emerald-700 tabular-nums">{{ $t->won }}</div>
                                    </div>
                                    <div class="rounded-lg bg-rose-50 py-1.5">
                                        <div class="text-[10px] font-semibold text-rose-700 uppercase">Lost</div>
                                        <div class="text-sm font-extrabold text-rose-700 tabular-nums">{{ $t->lost }}</div>
                                    </div>
                                </div>

                                <a href="{{ route('local-cricket.teams.show', $t->slug) }}" wire:navigate
                                   class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs font-bold text-slate-800 hover:border-emerald-500 hover:text-emerald-700 transition">
                                    View Team
                                </a>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <form wire:submit="createTeam" class="rounded-2xl border border-slate-200 bg-white shadow-sm p-5 sm:p-6 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="space-y-4">
                        <div>
                            <label class="text-xs font-bold text-slate-800 mb-1.5 block">Team Name <span class="text-red-600">*</span></label>
                            <input type="text" wire:model="name" maxlength="150" required
                                   class="w-full rounded-xl bg-white border border-slate-300 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600 outline-none"
                                   placeholder="e.g. Mumbai Strikers XI">
                            @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-xs font-bold text-slate-800 mb-1.5 block">Short Name <span class="text-red-600">*</span> <span class="text-slate-500 font-normal">(max 4 alphabets, used on scoreboard &amp; live stream)</span></label>
                            <input type="text" wire:model="shortName" maxlength="4" pattern="[A-Za-z]{1,4}" required
                                   class="w-full rounded-xl bg-white border border-slate-300 px-4 py-3 text-sm uppercase tracking-wider font-bold text-slate-900 placeholder:text-slate-400 placeholder:normal-case placeholder:font-normal focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600 outline-none"
                                   placeholder="e.g. CKSW">
                            @error('shortName') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <livewire:components.state-city-selector :state-id="$stateId" :city-id="$cityId" :required="false" />
                            @error('stateId') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            @error('cityId') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-xs font-bold text-slate-800 mb-1.5 block">Coach Name <span class="text-slate-500 font-normal">(optional)</span></label>
                            <input type="text" wire:model="coachName" maxlength="120"
                                   class="w-full rounded-xl bg-white border border-slate-300 px-4 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600 outline-none"
                                   placeholder="e.g. Ramesh Sharma">
                            @error('coachName') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="text-xs font-bold text-slate-800 mb-1.5 block">Team Logo <span class="text-slate-500 font-normal">(optional, max 100 KB)</span></label>
                            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 flex flex-col items-center justify-center text-center gap-3">
                                @if ($logo)
                                    <img src="{{ $logo->temporaryUrl() }}" alt="Logo Preview" class="h-20 w-20 rounded-xl object-cover border border-slate-300">
                                @else
                                    <div class="h-16 w-16 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-500 shadow-sm">
                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                        </svg>
                                    </div>
                                @endif
                                <input type="file" wire:model="logo" accept="image/*"
                                       class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-100 file:text-amber-800 hover:file:bg-amber-200">
                            </div>
                            @error('logo') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3 text-xs text-slate-700">
                            <div>
                                <span class="font-bold text-slate-900">Team Admin:</span> {{ auth()->user()->name }} (auto-assigned as team creator).
                            </div>
                            <label class="flex items-start gap-2.5 cursor-pointer text-slate-800">
                                <input type="checkbox" wire:model="assignSelfAsCaptain"
                                       class="mt-0.5 h-4 w-4 rounded border-slate-300 bg-white text-emerald-600 focus:ring-emerald-600">
                                <span>
                                    <strong class="text-slate-900 block">Also assign me as Team Captain</strong>
                                    <span class="text-slate-600">Leave unchecked if you want to assign another player as Captain from the squad.</span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 pt-2 border-t border-slate-200">
                    <a href="{{ route('local-cricket.teams.index') }}" wire:navigate
                       class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-6 py-3.5 text-sm font-bold text-slate-800 hover:bg-slate-50 transition">
                        Cancel
                    </a>
                    <button type="submit" wire:loading.attr="disabled"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-3.5 text-sm font-extrabold text-white hover:bg-emerald-700 transition shadow-sm disabled:opacity-50 cursor-pointer">
                        <svg wire:loading wire:target="createTeam" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span>Create Team</span>
                    </button>
                </div>
            </form>
        </div>
    </main>

    <x-footer />
    <x-bottom-nav />
</div>
