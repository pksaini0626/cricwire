<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label class="block text-[11px] font-semibold text-sig-muted uppercase tracking-wider mb-1.5">
            {{ $stateLabel }} @if($required)<span class="text-sig-danger">*</span>@endif
        </label>
        <select
            wire:model.live="stateId"
            class="cw-input"
        >
            <option value="">Select State / UT</option>
            @foreach($this->states as $state)
                <option value="{{ $state->id }}">{{ $state->name }}</option>
            @endforeach
        </select>
    </div>

    <div x-data="{ open: false }" @click.outside="open = false" class="relative">
        <label class="block text-[11px] font-semibold text-sig-muted uppercase tracking-wider mb-1.5">
            {{ $cityLabel }} @if($required)<span class="text-sig-danger">*</span>@endif
        </label>

        <button
            type="button"
            @click="if ({{ $stateId ? 'true' : 'false' }}) open = !open"
            :disabled="!{{ $stateId ? 'true' : 'false' }}"
            class="cw-input flex items-center justify-between text-left disabled:opacity-60 disabled:cursor-not-allowed disabled:bg-sig-subtle"
        >
            <span class="truncate {{ $this->selectedCityName ? 'text-sig-ink' : 'text-sig-faint' }}">
                {{ $this->selectedCityName ?? ($stateId ? 'Search & select city...' : 'Select state first') }}
            </span>
            <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        @if($stateId)
            <div
                x-show="open"
                x-cloak
                class="absolute z-50 mt-1.5 w-full bg-sig-surface border border-sig-line rounded-sig shadow-sig-lift overflow-hidden"
            >
                <div class="p-2 border-b border-sig-line">
                    <input
                        type="text"
                        wire:model.live.debounce.150ms="citySearch"
                        placeholder="Type city / district name..."
                        class="w-full min-h-[38px] bg-sig-subtle border border-sig-line rounded-sig px-3 py-1.5 text-[13px] text-sig-ink placeholder:text-sig-faint focus:outline-none focus:border-sig-accent focus:ring-2 focus:ring-sig-accent/25"
                        @keydown.escape.window="open = false"
                    />
                </div>
                <div class="max-h-56 overflow-y-auto divide-y divide-sig-line">
                    @forelse($this->filteredCities as $city)
                        <button
                            type="button"
                            wire:click="selectCity({{ $city->id }})"
                            @click="open = false"
                            class="w-full text-left px-3.5 py-2.5 text-[13px] hover:bg-sig-accent-soft transition-colors {{ $cityId === $city->id ? 'bg-sig-accent-soft text-sig-accent font-semibold' : 'text-sig-ink' }}"
                        >
                            {{ $city->name }}
                        </button>
                    @empty
                        <div class="px-3.5 py-3 text-[12px] text-sig-muted text-center">
                            No matching city found.
                        </div>
                    @endforelse
                </div>
            </div>
        @endif
    </div>
</div>
