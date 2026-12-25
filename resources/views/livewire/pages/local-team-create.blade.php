<div class="min-h-screen bg-slate-950 text-slate-100 pb-24">
    <x-header />

    <main class="max-w-6xl mx-auto px-4 py-6 sm:py-8 space-y-6 sm:space-y-8">
        <div class="max-w-4xl mx-auto space-y-6">
            <div>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ route('local-cricket.landing') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-400 hover:text-amber-400 transition">
                        â† Back to Local Cricket
                    </a>
                    <a href="{{ route('local-cricket.teams.index') }}" wire:navigate class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-500 hover:text-amber-400 transition">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                        </svg>
                        Back to Teams
                    </a>
                </div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-white mt-2">Create Local Team</h1>
                <p class="text-sm text-slate-400">You will automatically be assigned as the Team Admin. You can assign yourself or any squad member as Captain.</p>
            </div>

            @if (session('error'))
                <div class="rounded-xl border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-400">
                    {{ session('error') }}
                </div>
            @endif

            <form wire:submit="createTeam" class="rounded-2xl border border-slate-800 bg-slate-900 p-5 sm:p-6 space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="space-y-4">
                        <div>
                            <label class="text-xs font-bold text-slate-300 mb-1.5 block">Team Name <span class="text-red-400">*</span></label>
                            <input type="text" wire:model="name" maxlength="150" required
                                   class="w-full rounded-xl bg-slate-950 border border-slate-800 px-4 py-3 text-sm text-white placeholder:text-slate-500 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 outline-none"
                                   placeholder="e.g. Mumbai Strikers XI">
                            @error('name') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <livewire:components.state-city-selector :state-id="$stateId" :city-id="$cityId" :required="false" />
                            @error('stateId') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                            @error('cityId') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="text-xs font-bold text-slate-300 mb-1.5 block">Coach Name <span class="text-slate-500 font-normal">(optional)</span></label>
                            <input type="text" wire:model="coachName" maxlength="120"
                                   class="w-full rounded-xl bg-slate-950 border border-slate-800 px-4 py-3 text-sm text-white placeholder:text-slate-500 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 outline-none"
                                   placeholder="e.g. Ramesh Sharma">
                            @error('coachName') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="text-xs font-bold text-slate-300 mb-1.5 block">Team Logo <span class="text-slate-500 font-normal">(optional, max 100 KB)</span></label>
                            <div class="rounded-xl border border-dashed border-slate-700 bg-slate-950/70 p-4 flex flex-col items-center justify-center text-center gap-3">
                                @if ($logo)
                                    <img src="{{ $logo->temporaryUrl() }}" alt="Logo Preview" class="h-20 w-20 rounded-xl object-cover border border-slate-700">
                                @else
                                    <div class="h-16 w-16 rounded-xl bg-slate-900 border border-slate-800 flex items-center justify-center text-slate-500">
                                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                        </svg>
                                    </div>
                                @endif
                                <input type="file" wire:model="logo" accept="image/*"
                                       class="w-full text-xs text-slate-400 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-amber-500/10 file:text-amber-400 hover:file:bg-amber-500/20">
                            </div>
                            @error('logo') <p class="text-xs text-red-400 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="rounded-xl bg-slate-950/70 border border-slate-800 p-4 space-y-3 text-xs text-slate-400">
                            <div>
                                <span class="font-bold text-white">Team Admin:</span> {{ auth()->user()->name }} (auto-assigned as team creator).
                            </div>
                            <label class="flex items-start gap-2.5 cursor-pointer text-slate-300">
                                <input type="checkbox" wire:model="assignSelfAsCaptain"
                                       class="mt-0.5 h-4 w-4 rounded border-slate-700 bg-slate-900 text-amber-500 focus:ring-amber-500">
                                <span>
                                    <strong class="text-white block">Also assign me as Team Captain</strong>
                                    <span class="text-slate-400">Leave unchecked if you want to assign another player as Captain from the squad.</span>
                                </span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse sm:flex-row justify-end gap-3 pt-2 border-t border-slate-800">
                    <a href="{{ route('local-cricket.teams.index') }}" wire:navigate
                       class="inline-flex items-center justify-center rounded-xl border border-slate-700 bg-slate-900 px-6 py-3.5 text-sm font-bold text-white hover:border-amber-400/50 transition">
                        Cancel
                    </a>
                    <button type="submit" wire:loading.attr="disabled"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-amber-500 px-6 py-3.5 text-sm font-extrabold text-slate-950 hover:bg-amber-400 transition disabled:opacity-50">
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
