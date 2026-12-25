@php
    $returnUri = route('local-cricket.players.show', ['identifier' => $identifier], false);
    $loginUrl = route('google.redirect', ['intended' => $returnUri]);
    $initials = function (?string $name): string {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $letters = collect($parts)->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
        return $letters !== '' ? $letters : 'CW';
    };
    $roleLabels = \App\Livewire\Components\UserCricketProfile::PLAYING_ROLES;
    $battingLabels = \App\Livewire\Components\UserCricketProfile::BATTING_STYLES;
    $bowlingLabels = \App\Livewire\Components\UserCricketProfile::BOWLING_STYLES;
    $placeText = ($player->hide_district && !$isOwner)
        ? ($player->state ?: 'India')
        : (collect([$player->city, $player->state])->filter()->implode(', ') ?: 'India');
@endphp

<div class="min-h-screen flex flex-col bg-[#050E1A] text-slate-100">
    <x-header />

    <main class="flex-1">
        {{-- Dark Profile Hero --}}
        <section class="bg-[#050E1A] border-b border-white/10 py-8 sm:py-12">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                {{-- Breadcrumbs --}}
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-semibold text-slate-400">
                    <a href="{{ route('local-cricket.landing') }}" wire:navigate class="text-[#22C55E] hover:underline underline-offset-4">Local Cricket</a>
                    <span>/</span>
                    <a href="{{ route('local-cricket.players.index') }}" wire:navigate class="text-slate-300 hover:text-white hover:underline underline-offset-4">Players</a>
                    <span>/</span>
                    <span class="text-white truncate">{{ $player->name }}</span>
                </nav>

                <div class="rounded-2xl bg-[#071626] border border-white/10 overflow-hidden">
                    <div class="h-28 sm:h-36 bg-gradient-to-r from-[#0B3B24] via-[#071626] to-[#050E1A]"></div>
                    <div class="px-5 sm:px-8 pb-6 -mt-12 relative flex flex-col md:flex-row md:items-end justify-between gap-6">
                        <div class="flex flex-col sm:flex-row sm:items-end gap-4">
                            @if($player->avatar)
                                <img src="{{ $player->avatar }}" alt="{{ $player->name }}" width="96" height="96" class="w-24 h-24 rounded-2xl object-cover border-4 border-[#071626] bg-[#050E1A]">
                            @else
                                <div class="w-24 h-24 rounded-2xl bg-gradient-to-br from-[#22C55E] to-emerald-800 border-4 border-[#071626] text-white text-2xl font-extrabold flex items-center justify-center">
                                    {{ $initials($player->name) }}
                                </div>
                            @endif

                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h1 class="text-2xl sm:text-3xl font-extrabold text-white">{{ $player->name }}</h1>
                                    @if($player->is_verified)
                                        <span class="inline-flex items-center gap-1 text-xs font-bold text-[#22C55E]" title="Verified Player">
                                            <x-cw-icon name="shield-check" class="w-4 h-4" />
                                            <span>Verified</span>
                                        </span>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs sm:text-sm text-slate-300">
                                    @if($player->captain_username)
                                        <span class="text-slate-400">{{ '@' . $player->captain_username }}</span>
                                    @endif
                                    @if($player->playing_role)
                                        <span class="font-semibold text-[#22C55E]">{{ $roleLabels[$player->playing_role] ?? ucfirst($player->playing_role) }}</span>
                                    @endif
                                    <span>{{ $placeText }}</span>
                                    @if(!$player->hide_age && $player->age)
                                        <span>Age: {{ $player->age }}</span>
                                    @endif
                                </div>

                                @if($ratingCount > 0)
                                    <div class="flex items-center gap-1.5 text-xs sm:text-sm text-[#FACC15] font-bold pt-1">
                                        <x-cw-icon name="star" class="w-4 h-4 fill-current" />
                                        <span>{{ number_format($ratingAvg, 1) }} / 5</span>
                                        <span class="text-slate-400 font-normal">({{ $ratingCount }} {{ Str::plural('rating', $ratingCount) }})</span>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Action Links (Friend Request + Contact Info + Social Links) --}}
                        <div class="flex flex-wrap items-center gap-5">
                            @if(!$isOwner)
                                @guest
                                    <a href="{{ $loginUrl }}" class="inline-flex items-center min-h-[40px] text-sm font-semibold text-[#22C55E] hover:underline underline-offset-4">
                                        Send Friend Request &rarr;
                                    </a>
                                @else
                                    @if($friendState === 'friends')
                                        <span class="inline-flex items-center min-h-[40px] text-sm font-semibold text-[#22C55E]">Friends &#10003;</span>
                                    @elseif($friendState === 'sent')
                                        <span class="inline-flex items-center min-h-[40px] text-sm font-semibold text-slate-400">Friend Request Sent</span>
                                    @elseif($friendState === 'accept')
                                        <button type="button" wire:click="sendFriendRequest" class="inline-flex items-center min-h-[40px] text-sm font-semibold text-[#FACC15] hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">
                                            Accept Friend Request &rarr;
                                        </button>
                                    @else
                                        <button type="button" wire:click="sendFriendRequest" class="inline-flex items-center min-h-[40px] text-sm font-semibold text-[#22C55E] hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">
                                            Send Friend Request &rarr;
                                        </button>
                                    @endif
                                @endguest
                            @endif

                            @if($player->instagram_url)
                                <a href="{{ $player->instagram_url }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-slate-300 hover:text-white hover:underline underline-offset-4">Instagram</a>
                            @endif
                            @if($player->youtube_url)
                                <a href="{{ $player->youtube_url }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-slate-300 hover:text-white hover:underline underline-offset-4">YouTube</a>
                            @endif
                            @if($player->facebook_url)
                                <a href="{{ $player->facebook_url }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-slate-300 hover:text-white hover:underline underline-offset-4">Facebook</a>
                            @endif
                        </div>
                    </div>
                </div>

                @if($friendFeedback)
                    <p class="text-xs font-semibold text-[#22C55E]">{{ $friendFeedback }}</p>
                @endif
            </div>
        </section>

        {{-- Light Section: Playing Styles, Stats, Teams & Contact Information --}}
        <section class="bg-slate-50 text-slate-900 py-10">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
                {{-- Left Column: Stats + Recent Performance + Trophies --}}
                <div class="lg:col-span-2 space-y-6">
                    {{-- Playing Profile --}}
                    <div class="rounded-2xl bg-white border border-slate-200 p-5 space-y-3">
                        <h2 class="text-lg font-extrabold text-[#050E1A]">Cricket Profile</h2>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
                            <div>
                                <p class="text-xs text-slate-500">Playing Role</p>
                                <p class="font-bold text-slate-900">{{ $roleLabels[$player->playing_role] ?? 'Cricketer' }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Batting Style</p>
                                <p class="font-bold text-slate-900">{{ $battingLabels[$player->batting_style] ?? '—' }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-500">Bowling Style</p>
                                <p class="font-bold text-slate-900">{{ $bowlingLabels[$player->bowling_style] ?? '—' }}</p>
                            </div>
                        </div>
                    </div>

                    {{-- Career Stats --}}
                    <div class="rounded-2xl bg-white border border-slate-200 p-5 space-y-4">
                        <h2 class="text-lg font-extrabold text-[#050E1A]">Local Career Stats</h2>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                                <p class="text-xs text-slate-500">Matches</p>
                                <p class="text-xl font-extrabold text-[#050E1A] tabular-nums">{{ $battingStats['matches'] }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                                <p class="text-xs text-slate-500">Runs (SR {{ $battingStats['strike_rate'] }})</p>
                                <p class="text-xl font-extrabold text-[#050E1A] tabular-nums">{{ $battingStats['runs'] }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                                <p class="text-xs text-slate-500">4s / 6s</p>
                                <p class="text-xl font-extrabold text-[#050E1A] tabular-nums">{{ $battingStats['fours'] }} / {{ $battingStats['sixes'] }}</p>
                            </div>
                            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3">
                                <p class="text-xs text-slate-500">Wickets (Econ {{ $bowlingStats['economy'] }})</p>
                                <p class="text-xl font-extrabold text-[#050E1A] tabular-nums">{{ $bowlingStats['wickets'] }}</p>
                            </div>
                        </div>
                    </div>

                    {{-- Recent Matches --}}
                    @if($recentMatches->isNotEmpty())
                        <div class="rounded-2xl bg-white border border-slate-200 p-5 space-y-3">
                            <h2 class="text-lg font-extrabold text-[#050E1A]">Recent Matches</h2>
                            <div class="divide-y divide-slate-100">
                                @foreach($recentMatches as $rm)
                                    <a href="{{ $rm->canonicalUrl() }}" wire:navigate class="py-2.5 flex items-center justify-between gap-3 hover:text-emerald-700 transition">
                                        <span class="text-sm font-semibold">{{ $rm->teamA?->name ?? 'Team A' }} vs {{ $rm->teamB?->name ?? 'Team B' }}</span>
                                        <span class="text-xs text-slate-500">{{ $rm->result_text ?: ucfirst((string) $rm->status) }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Trophies & Awards --}}
                    @if($momMatches->isNotEmpty() || $mosAwards->isNotEmpty())
                        <div class="rounded-2xl bg-white border border-slate-200 p-5 space-y-3">
                            <h2 class="text-lg font-extrabold text-[#050E1A]">Trophies &amp; Awards</h2>
                            <div class="space-y-2 text-sm">
                                @foreach($mosAwards as $award)
                                    <div class="flex items-center gap-2 text-amber-700 font-semibold">
                                        <x-cw-icon name="trophy" class="w-4 h-4" />
                                        <span>Man of the Series — {{ $award->tournament?->name ?? 'Tournament' }}</span>
                                    </div>
                                @endforeach
                                @foreach($momMatches as $mm)
                                    <div class="flex items-center gap-2 text-emerald-700 font-semibold">
                                        <x-cw-icon name="trophy" class="w-4 h-4" />
                                        <a href="{{ $mm->canonicalUrl() }}" wire:navigate class="hover:underline">
                                            Man of the Match — {{ $mm->teamA?->name }} vs {{ $mm->teamB?->name }}
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Player Ratings & Reviews --}}
                    <div class="rounded-2xl bg-white border border-slate-200 p-5 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-lg font-extrabold text-[#050E1A]">Player Ratings</h2>
                            @if($ratingCount > 0)
                                <span class="text-sm font-bold text-amber-600">{{ number_format($ratingAvg, 1) }} ★ ({{ $ratingCount }})</span>
                            @endif
                        </div>

                        @if($ratingFeedback)
                            <p class="text-xs font-semibold text-emerald-700">{{ $ratingFeedback }}</p>
                        @endif

                        @if(!$isOwner)
                            @guest
                                <p class="text-xs text-slate-600">
                                    <a href="{{ $loginUrl }}" class="font-semibold text-emerald-700 hover:underline underline-offset-4">Login to rate this player &rarr;</a>
                                </p>
                            @else
                                <form wire:submit="submitRating" class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-3">
                                    <div class="flex flex-wrap items-center gap-4">
                                        <label for="ratingScore" class="text-xs font-semibold text-slate-700">Your Rating:</label>
                                        <select id="ratingScore" wire:model="ratingScore" class="rounded-lg bg-white border border-slate-300 px-2.5 py-1.5 text-sm text-slate-900">
                                            <option value="5">5 Stars — Excellent</option>
                                            <option value="4">4 Stars — Very Good</option>
                                            <option value="3">3 Stars — Good</option>
                                            <option value="2">2 Stars — Fair</option>
                                            <option value="1">1 Star — Needs Work</option>
                                        </select>
                                    </div>
                                    <textarea wire:model="ratingReview" rows="2" maxlength="500" placeholder="Optional short review..." class="w-full rounded-lg bg-white border border-slate-300 px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none"></textarea>
                                    @error('ratingReview') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                                    <button type="submit" class="min-h-[40px] text-sm font-bold text-emerald-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">
                                        Save Rating &rarr;
                                    </button>
                                </form>
                            @endguest
                        @endif

                        @if($ratings->isNotEmpty())
                            <div class="divide-y divide-slate-100">
                                @foreach($ratings as $r)
                                    <div class="py-3 space-y-1">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="font-bold text-slate-900">{{ $r->rater?->name ?? 'Player' }}</span>
                                            <span class="font-bold text-amber-600">{{ $r->rating }} / 5 ★</span>
                                        </div>
                                        @if($r->review)
                                            <p class="text-xs text-slate-600">{{ $r->review }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-xs text-slate-500">No ratings yet.</p>
                        @endif
                    </div>
                </div>

                {{-- Right Column: Teams + Contact Info Request --}}
                <div class="space-y-6">
                    {{-- Teams --}}
                    <div class="rounded-2xl bg-white border border-slate-200 p-5 space-y-3">
                        <h2 class="text-lg font-extrabold text-[#050E1A]">Teams</h2>
                        @if($teams->isEmpty())
                            <p class="text-xs text-slate-500">Not part of any team yet.</p>
                        @else
                            <div class="space-y-3">
                                @foreach($teams as $t)
                                    @php
                                        $isTeamAdmin = $t->isAdminUserId($player->id);
                                        $isTeamCaptain = $t->isCaptainUserId($player->id);
                                        $isTeamVc = $t->vice_captain_user_id && (int) $t->vice_captain_user_id === (int) $player->id;
                                    @endphp
                                    <a href="{{ route('local-cricket.teams.show', $t->slug) }}" wire:navigate class="block rounded-xl bg-slate-50 border border-slate-200 hover:border-emerald-500 p-3.5 transition space-y-3">
                                        <div class="flex items-center gap-3">
                                            @if($t->logo_path)
                                                <img src="{{ \Illuminate\Support\Facades\Storage::url($t->logo_path) }}" alt="{{ $t->name }}" class="w-11 h-11 rounded-xl object-cover border border-slate-200 bg-white shrink-0">
                                            @else
                                                <div class="w-11 h-11 rounded-xl bg-emerald-600/10 border border-emerald-600/20 text-emerald-700 flex items-center justify-center font-extrabold text-sm shrink-0">
                                                    {{ $initials($t->name) }}
                                                </div>
                                            @endif
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <p class="text-sm font-bold text-slate-900 truncate">{{ $t->name }}</p>
                                                    @if($isTeamAdmin)
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-indigo-100 text-indigo-700">Admin</span>
                                                    @endif
                                                    @if($isTeamCaptain)
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Captain</span>
                                                    @elseif($isTeamVc)
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">VC</span>
                                                    @endif
                                                </div>
                                                <p class="text-xs text-slate-500">{{ $t->city ?: $t->state ?: 'India' }}</p>
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-3 gap-2 pt-2 border-t border-slate-200/80 text-center">
                                            <div>
                                                <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Played</p>
                                                <p class="text-sm font-extrabold text-[#050E1A] tabular-nums">{{ (int) $t->matches_played }}</p>
                                            </div>
                                            <div>
                                                <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Won</p>
                                                <p class="text-sm font-extrabold text-emerald-700 tabular-nums">{{ (int) $t->matches_won }}</p>
                                            </div>
                                            <div>
                                                <p class="text-[10px] uppercase tracking-wider text-slate-500 font-semibold">Lost</p>
                                                <p class="text-sm font-extrabold text-rose-600 tabular-nums">{{ (int) $t->matches_lost }}</p>
                                            </div>
                                        </div>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Contact Information (Hidden until approved!) --}}
                    <div class="rounded-2xl bg-white border border-slate-200 p-5 space-y-3">
                        <div class="flex items-center gap-2">
                            <x-cw-icon name="phone" class="w-4 h-4 text-emerald-700" />
                            <h2 class="text-lg font-extrabold text-[#050E1A]">Contact Information</h2>
                        </div>

                        @if($contactFeedback)
                            <p class="text-xs font-semibold text-emerald-700">{{ $contactFeedback }}</p>
                        @endif
                        @if($contactError)
                            <p class="text-xs font-semibold text-rose-600">{{ $contactError }}</p>
                        @endif

                        @if($revealedContactNumber !== null)
                            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3.5">
                                <p class="text-xs text-emerald-800 font-semibold">Phone / WhatsApp</p>
                                <p class="text-base font-extrabold text-emerald-950 mt-0.5">{{ $revealedContactNumber }}</p>
                            </div>
                        @elseif(!$hasContactNumber)
                            <p class="text-xs text-slate-500">No contact number added by this player.</p>
                        @else
                            <p class="text-xs text-slate-600 flex items-center gap-1.5">
                                <x-cw-icon name="lock" class="w-3.5 h-3.5 text-slate-400" />
                                <span>Phone number is private until your request is accepted.</span>
                            </p>

                            @guest
                                <a href="{{ $loginUrl }}" class="inline-flex items-center min-h-[40px] text-sm font-semibold text-emerald-700 hover:underline underline-offset-4">
                                    Request Contact Information &rarr;
                                </a>
                            @elseif(!$isOwner)
                                @if($viewerContactRequest && $viewerContactRequest->status === \App\Models\ContactRequest::STATUS_PENDING)
                                    <p class="text-xs font-semibold text-amber-700">Contact request pending approval.</p>
                                @elseif($viewerContactRequest && $viewerContactRequest->status === \App\Models\ContactRequest::STATUS_REJECTED)
                                    <p class="text-xs font-semibold text-slate-500">Previous request was declined.</p>
                                @elseif($viewerContactRequest && $viewerContactRequest->status === \App\Models\ContactRequest::STATUS_REVOKED)
                                    <p class="text-xs font-semibold text-slate-500">Access was revoked by the player.</p>
                                @else
                                    <form wire:submit="requestContactInfo" class="space-y-2.5 pt-1">
                                        <input type="text" wire:model="contactNote" maxlength="300" placeholder="Short reason (e.g. tournament invite)..." class="w-full rounded-lg bg-slate-50 border border-slate-300 px-3 py-2 text-xs text-slate-900 focus:border-emerald-600 focus:outline-none">
                                        <button type="submit" class="inline-flex items-center min-h-[40px] text-sm font-semibold text-emerald-700 hover:underline underline-offset-4 bg-transparent border-0 p-0 cursor-pointer">
                                            Request Contact Information &rarr;
                                        </button>
                                    </form>
                                @endif
                            @endguest
                        @endif

                        {{-- Owner Management of Contact Requests --}}
                        @if($isOwner && $ownerContactRequests->isNotEmpty())
                            <div class="pt-3 border-t border-slate-200 space-y-2.5">
                                <p class="text-xs font-bold text-slate-700 uppercase tracking-wider">Manage Contact Requests</p>
                                @foreach($ownerContactRequests as $ocr)
                                    <div class="rounded-lg bg-slate-50 border border-slate-200 p-2.5 space-y-1.5">
                                        <div class="flex items-center justify-between gap-2 text-xs">
                                            <span class="font-bold text-slate-900">{{ $ocr->requester?->name ?? 'Player' }}</span>
                                            <span class="text-slate-500">{{ ucfirst($ocr->status) }}</span>
                                        </div>
                                        @if($ocr->message)
                                            <p class="text-[11px] text-slate-600">{{ $ocr->message }}</p>
                                        @endif
                                        <div class="flex items-center gap-4 text-xs">
                                            @if($ocr->status === \App\Models\ContactRequest::STATUS_PENDING)
                                                <button type="button" wire:click="respondContactRequest({{ $ocr->id }}, 'accept')" class="min-h-[40px] font-semibold text-emerald-700 hover:underline bg-transparent border-0 p-0 cursor-pointer">Accept</button>
                                                <button type="button" wire:click="respondContactRequest({{ $ocr->id }}, 'reject')" class="min-h-[40px] font-semibold text-rose-600 hover:underline bg-transparent border-0 p-0 cursor-pointer">Reject</button>
                                            @elseif($ocr->status === \App\Models\ContactRequest::STATUS_ACCEPTED)
                                                <button type="button" wire:click="respondContactRequest({{ $ocr->id }}, 'revoke')" class="min-h-[40px] font-semibold text-rose-600 hover:underline bg-transparent border-0 p-0 cursor-pointer">Revoke Access</button>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </main>

    <x-footer />
    <x-bottom-nav />
</div>
