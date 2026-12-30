<div class="min-h-screen bg-slate-50 text-slate-900">
    <div class="max-w-4xl mx-auto px-4 py-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('local-cricket.landing') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                Back
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('local-cricket.landing') }}" class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-medium text-slate-600 hover:bg-slate-50">
                    Local Cricket
                </a>
                @if($isOwner)
                    <a href="{{ route('local-cricket.organizer.dashboard') }}" class="px-3 py-1.5 rounded-lg bg-[#111c2d] text-white text-xs font-medium hover:bg-[#253248]">
                        Organizer Panel
                    </a>
                @endif
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5 sm:p-6">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                @if($profile->avatar)
                    <img src="{{ \Illuminate\Support\Str::startsWith($profile->avatar, ['http://', 'https://']) ? $profile->avatar : \Illuminate\Support\Facades\Storage::disk('public')->url($profile->avatar) }}" alt="{{ $profile->display_name }}" class="w-20 h-20 rounded-full object-cover border border-slate-200" />
                @else
                    <div class="w-20 h-20 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-500 font-semibold text-2xl">
                        {{ strtoupper(substr($profile->display_name, 0, 1)) }}
                    </div>
                @endif
                <div class="flex-1 min-w-0">
                    <h1 class="text-xl font-semibold text-slate-900 truncate">{{ $profile->display_name }}</h1>
                    <div class="text-sm text-amber-700 font-medium">{{ '@' . $profile->username }}</div>
                    <div class="text-sm text-slate-600 mt-1">
                        {{ $profile->state?->name }}
                        @if($profile->show_district && $profile->city)
                            <span> · {{ $profile->city->name }}</span>
                        @endif
                    </div>
                </div>
                @if($isOwner)
                    <a href="{{ route('local-cricket.organizer.edit') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-700 hover:bg-slate-50">
                        Edit Profile
                    </a>
                @endif
            </div>

            @if($profile->about)
                <p class="text-sm text-slate-700 mt-4 whitespace-pre-line">{{ $profile->about }}</p>
            @endif

            <div class="flex flex-wrap gap-2 mt-4">
                @if($profile->show_contact && $profile->contact_number)
                    <a href="tel:{{ $profile->contact_number }}" class="px-3 py-1.5 rounded-lg bg-[#111c2d] text-white text-xs font-medium hover:bg-[#253248]">Call {{ $profile->contact_number }}</a>
                @endif
                @if($profile->show_whatsapp && $profile->whatsapp_number)
                    <a href="https://wa.me/{{ preg_replace('/\D/', '', $profile->whatsapp_number) }}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-medium hover:bg-emerald-700">WhatsApp</a>
                @endif
                @if($profile->instagram_url)
                    <a href="{{ $profile->instagram_url }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">Instagram</a>
                @endif
                @if($profile->youtube_url)
                    <a href="{{ $profile->youtube_url }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">YouTube</a>
                @endif
                @if($profile->facebook_url)
                    <a href="{{ $profile->facebook_url }}" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">Facebook</a>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-3 gap-3">
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4 text-center">
                <div class="text-2xl font-semibold text-slate-900">{{ $totalTournaments }}</div>
                <div class="text-xs text-slate-600 mt-1">Tournaments</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4 text-center">
                <div class="text-2xl font-semibold text-amber-700">{{ $upcomingTournaments->count() }}</div>
                <div class="text-xs text-slate-600 mt-1">Upcoming</div>
            </div>
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-4 text-center">
                <div class="text-2xl font-semibold text-emerald-700">{{ $completedTournaments->count() }}</div>
                <div class="text-xs text-slate-600 mt-1">Completed</div>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">
            <h2 class="text-base font-semibold text-slate-900 mb-3">Upcoming tournaments</h2>
            @forelse($upcomingTournaments as $t)
                <a href="{{ route('local-cricket.tournaments.show', $t->slug) }}" class="flex items-center justify-between gap-3 py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50 -mx-2 px-2 rounded-lg">
                    <div class="min-w-0">
                        <div class="text-sm font-medium text-slate-900 truncate">{{ $t->name }}</div>
                        <div class="text-xs text-slate-500">{{ $t->city }}{{ $t->city && $t->state ? ', ' : '' }}{{ $t->state }}</div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-[11px] font-medium text-amber-800">Upcoming</span>
                </a>
            @empty
                <p class="text-sm text-slate-500">No upcoming tournaments.</p>
            @endforelse
        </div>

        <div class="bg-white border border-slate-200 rounded-xl shadow-sm p-5">
            <h2 class="text-base font-semibold text-slate-900 mb-3">Completed tournaments</h2>
            @forelse($completedTournaments as $t)
                <a href="{{ route('local-cricket.tournaments.show', $t->slug) }}" class="flex items-center justify-between gap-3 py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50 -mx-2 px-2 rounded-lg">
                    <div class="min-w-0">
                        <div class="text-sm font-medium text-slate-900 truncate">{{ $t->name }}</div>
                        <div class="text-xs text-slate-500">{{ $t->city }}{{ $t->city && $t->state ? ', ' : '' }}{{ $t->state }}</div>
                    </div>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-[11px] font-medium text-emerald-800">Completed</span>
                </a>
            @empty
                <p class="text-sm text-slate-500">No completed tournaments.</p>
            @endforelse
        </div>
    </div>
</div>
