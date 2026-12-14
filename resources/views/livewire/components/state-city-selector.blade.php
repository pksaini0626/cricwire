<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label class="block text-xs font-semibold text-gray-300 uppercase tracking-wider mb-1.5">
            {{ $stateLabel }} @if($required)<span class="text-red-400">*</span>@endif
        </label>
        <select
            wire:model.live="stateId"
            class="w-full bg-gray-900/90 border border-gray-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-emerald-500"
        >
            <option value="">Select State / UT</option>
            @foreach($this->states as $state)
                <option value="{{ $state->id }}">{{ $state->name }}</option>
            @endforeach
        </select>
    </div>

    <div x-data="{ open: false }" @click.outside="open = false" class="relative">
        <label class="block text-xs font-semibold text-gray-300 uppercase tracking-wider mb-1.5">
            {{ $cityLabel }} @if($required)<span class="text-red-400">*</span>@endif
        </label>

        <button
            type="button"
            @click="if ({{ $stateId ? 'true' : 'false' }}) open = !open"
            :disabled="!{{ $stateId ? 'true' : 'false' }}"
            class="w-full flex items-center justify-between bg-gray-900/90 border border-gray-700 rounded-xl px-3.5 py-2.5 text-sm text-left focus:outline-none focus:border-emerald-500 disabled:opacity-50 disabled:cursor-not-allowed"
        >
            <span class="{{ $this->selectedCityName ? 'text-white' : 'text-gray-400' }}">
                {{ $this->selectedCityName ?? ($stateId ? 'Search & select city...' : 'Select state first') }}
            </span>
            <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        @if($stateId)
            <div
                x-show="open"
                x-cloak
                class="absolute z-50 mt-1.5 w-full bg-gray-900 border border-gray-700 rounded-xl shadow-xl overflow-hidden"
            >
                <div class="p-2 border-b border-gray-800">
                    <input
                        type="text"
                        wire:model.live.debounce.150ms="citySearch"
                        placeholder="Type city / district name..."
                        class="w-full bg-gray-800 border border-gray-700 rounded-lg px-3 py-1.5 text-sm text-white placeholder-gray-400 focus:outline-none focus:border-emerald-500"
                        @keydown.escape.window="open = false"
                    />
                </div>
                <div class="max-h-56 overflow-y-auto divide-y divide-gray-800/60">
                    @forelse($this->filteredCities as $city)
                        <button
                            type="button"
                            wire:click="selectCity({{ $city->id }})"
                            @click="open = false"
                            class="w-full text-left px-3.5 py-2 text-sm hover:bg-emerald-600/20 transition-colors {{ $cityId === $city->id ? 'bg-emerald-600/30 text-emerald-300 font-semibold' : 'text-gray-200' }}"
                        >
                            {{ $city->name }}
                        </button>
                    @empty
                        <div class="px-3.5 py-3 text-xs text-gray-400 text-center">
                            No matching city found.
                        </div>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</div>
