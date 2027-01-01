<div class="min-h-screen bg-slate-50 text-slate-900">
    <div class="max-w-3xl mx-auto px-4 py-6 space-y-5">
        <x-organizer-nav />
        <div>
            <h1 class="text-xl font-semibold text-slate-900">{{ $isEdit ? 'Edit Organiser Profile' : 'Create Organiser Profile' }}</h1>
            <p class="text-sm text-slate-600 mt-1">Separate from your player profile. This is shown publicly with your tournaments.</p>
        </div>

        <form wire:submit="save" class="bg-white border border-slate-200 rounded-xl shadow-sm p-5 space-y-5">
            {{-- Banner photo --}}
            <div class="space-y-2">
                <label class="block text-xs font-medium text-slate-700">Profile banner</label>
                <div class="relative h-32 sm:h-40 rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
                    @if($bannerPhoto)
                        <img src="{{ $bannerPhoto->temporaryUrl() }}" alt="Banner preview" class="w-full h-full object-cover" />
                    @elseif($existingBanner)
                        <img src="{{ \Illuminate\Support\Str::startsWith($existingBanner, ['http://', 'https://']) ? $existingBanner : \Illuminate\Support\Facades\Storage::disk('public')->url($existingBanner) }}" alt="Current banner" class="w-full h-full object-cover" />
                    @else
                        <img src="{{ asset('images/local-cricket/default-player-banner.jpg') }}" alt="Default banner" class="w-full h-full object-cover opacity-80" />
                    @endif
                </div>
                <input type="file" wire:model="bannerPhoto" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-slate-600" />
                <div wire:loading wire:target="bannerPhoto" class="text-xs text-slate-500">Uploading banner...</div>
                @error('bannerPhoto') <div class="text-xs text-red-600">{{ $message }}</div> @enderror
            </div>

            <div class="flex items-center gap-4">
                @if($avatarPhoto)
                    <img src="{{ $avatarPhoto->temporaryUrl() }}" alt="Avatar preview" class="w-16 h-16 rounded-full object-cover border border-slate-200" />
                @elseif($existingAvatar)
                    <img src="{{ \Illuminate\Support\Str::startsWith($existingAvatar, ['http://', 'https://']) ? $existingAvatar : \Illuminate\Support\Facades\Storage::disk('public')->url($existingAvatar) }}" alt="Current avatar" class="w-16 h-16 rounded-full object-cover border border-slate-200" />
                @else
                    <div class="w-16 h-16 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-500 font-semibold text-lg">
                        {{ strtoupper(substr($display_name ?: 'O', 0, 1)) }}
                    </div>
                @endif
                <div class="flex-1">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Profile photo</label>
                    <input type="file" wire:model="avatarPhoto" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-slate-600" />
                    <div wire:loading wire:target="avatarPhoto" class="text-xs text-slate-500 mt-1">Uploading...</div>
                    @error('avatarPhoto') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Username</label>
                    <div class="flex items-center border border-slate-300 rounded-lg overflow-hidden focus-within:border-amber-500">
                        <span class="px-3 py-2 text-sm text-slate-500 bg-slate-100 border-r border-slate-200">@</span>
                        <input type="text" wire:model="username" maxlength="24" placeholder="e.g. ramesh_cricket" class="flex-1 px-3 py-2 text-sm outline-none" />
                    </div>
                    @error('username') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Display name</label>
                    <input type="text" wire:model="display_name" maxlength="120" placeholder="Shown publicly on your profile" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:border-amber-500 outline-none" />
                    @error('display_name') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                </div>
            </div>

            <div>
                <label class="block text-xs font-medium text-slate-700 mb-1">Location (State &amp; District)</label>
                <livewire:components.state-city-selector :stateId="$stateId" :cityId="$cityId" :required="false" />
                <p class="mt-2 text-xs text-slate-500">Your state and district are shown publicly on your organizer profile so local players and scorers can find you.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">About</label>
                <textarea wire:model="about" rows="3" maxlength="1000" placeholder="Tell players about your tournaments and experience" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:border-amber-500 outline-none"></textarea>
                @error('about') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Contact number</label>
                    <input type="text" wire:model="contact_number" maxlength="20" placeholder="Optional" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:border-amber-500 outline-none" />
                    @error('contact_number') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                    <label class="inline-flex items-center gap-2 mt-2 text-sm text-slate-700">
                        <input type="checkbox" wire:model="show_contact" class="rounded border-slate-300" />
                        Show contact number publicly
                    </label>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">WhatsApp number</label>
                    <input type="text" wire:model="whatsapp_number" maxlength="20" placeholder="Optional" class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:border-amber-500 outline-none" />
                    @error('whatsapp_number') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                    <label class="inline-flex items-center gap-2 mt-2 text-sm text-slate-700">
                        <input type="checkbox" wire:model="show_whatsapp" class="rounded border-slate-300" />
                        Show WhatsApp publicly
                    </label>
                </div>
            </div>

            <div class="space-y-3">
                <div class="text-xs font-semibold text-slate-700 uppercase tracking-wide">Social links</div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Instagram</label>
                        <input type="url" wire:model="instagram_url" placeholder="https://instagram.com/..." class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:border-amber-500 outline-none" />
                        @error('instagram_url') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">YouTube</label>
                        <input type="url" wire:model="youtube_url" placeholder="https://youtube.com/..." class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:border-amber-500 outline-none" />
                        @error('youtube_url') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label class="block text-xs text-slate-600 mb-1">Facebook</label>
                        <input type="url" wire:model="facebook_url" placeholder="https://facebook.com/..." class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:border-amber-500 outline-none" />
                        @error('facebook_url') <div class="text-xs text-red-600 mt-1">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" wire:loading.attr="disabled" class="px-5 py-2.5 rounded-lg bg-[#111c2d] text-white text-sm font-medium shadow-sm hover:bg-[#253248] disabled:opacity-60">
                    <span wire:loading.remove wire:target="save">{{ $isEdit ? 'Save Changes' : 'Create Profile' }}</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </button>
                @if($isEdit)
                    <a href="{{ route('local-cricket.organizer.show', ['username' => $username]) }}" class="text-sm text-slate-600 hover:text-slate-900">Cancel</a>
                @endif
            </div>
        </form>
    </div>
</div>
