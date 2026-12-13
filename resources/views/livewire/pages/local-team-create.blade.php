<div class="max-w-2xl mx-auto px-4 py-8">
    <div class="mb-6">
        <a href="{{ route('local-cricket.teams.index') }}" wire:navigate class="text-sm text-emerald-600 hover:underline">&larr; Back to Teams</a>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white mt-2">Create Local Team</h1>
        <p class="text-sm text-slate-600 dark:text-slate-400">You will automatically be assigned as the Team Captain & Creator.</p>
    </div>

    @if (session('error'))
        <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">
            {{ session('error') }}
        </div>
    @endif

    <form wire:submit="createTeam" class="space-y-5 p-6 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800">
        <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Team Name <span class="text-red-500">*</span></label>
            <input type="text" wire:model="name" maxlength="150" required
                   class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm"
                   placeholder="e.g. Mumbai Strikers XI">
            @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">City <span class="text-xs text-slate-400">(optional)</span></label>
                <input type="text" wire:model="city" maxlength="100"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm"
                       placeholder="e.g. Pune">
                @error('city') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">State <span class="text-xs text-slate-400">(optional)</span></label>
                <input type="text" wire:model="state" maxlength="100"
                       class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm"
                       placeholder="e.g. Maharashtra">
                @error('state') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Coach Name <span class="text-xs text-slate-400">(optional)</span></label>
            <input type="text" wire:model="coachName" maxlength="120"
                   class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-sm"
                   placeholder="e.g. Ramesh Sharma">
            @error('coachName') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Team Logo <span class="text-xs text-slate-400">(optional, max 100 KB)</span></label>
            <input type="file" wire:model="logo" accept="image/*"
                   class="w-full text-sm text-slate-600 dark:text-slate-300 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100">
            @error('logo') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 text-xs text-slate-600 dark:text-slate-400">
            <strong>Captain:</strong> {{ auth()->user()->name }} (auto-assigned; cannot be changed at creation). You can assign a Vice Captain after adding players.
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('local-cricket.teams.index') }}" wire:navigate
               class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-sm font-medium text-slate-700 dark:text-slate-300">
                Cancel
            </a>
            <button type="submit" wire:loading.attr="disabled"
                    class="px-5 py-2 rounded-lg bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition">
                Create Team
            </button>
        </div>
    </form>
</div>
