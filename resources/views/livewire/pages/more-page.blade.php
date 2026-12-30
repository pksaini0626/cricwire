<div
    class="cw-more min-h-screen bg-sig-bg text-sig-ink pb-24 md:pb-0 font-sans antialiased relative selection:bg-sig-accent-soft selection:text-sig-heading"
    x-data="{
        pushAlerts: false,
        loadingPush: false,
        deleteConfirmOpen: false,
        showProfilePage: false,
        copiedId: false,
        copiedInvite: false,
        init() {
            if ('Notification' in window && Notification.permission === 'granted' && localStorage.getItem('cricwire_fcm_token')) {
                this.pushAlerts = true;
            } else {
                this.pushAlerts = false;
            }

            window.addEventListener('cricwire:push-status-changed', (e) => {
                if (e.detail && typeof e.detail.isSubscribed !== 'undefined') {
                    this.pushAlerts = e.detail.isSubscribed;
                }
            });
        },
        copyPlayerId(code) {
            if (!code) return;
            navigator.clipboard.writeText(code).then(() => {
                this.copiedId = true;
                setTimeout(() => this.copiedId = false, 2000);
            }).catch(() => {});
        },
        shareInviteLink(url, code) {
            const shareText = `Join me on Cricwire & get 500 Free CricGems! My Player ID: ${code}`;
            if (navigator.share) {
                navigator.share({
                    title: 'Join me on Cricwire!',
                    text: shareText,
                    url: url
                }).catch(() => {});
            } else {
                navigator.clipboard.writeText(`${shareText} ${url}`).then(() => {
                    this.copiedInvite = true;
                    setTimeout(() => this.copiedInvite = false, 2500);
                }).catch(() => {});
            }
        },
        async togglePush() {
            if (this.loadingPush) return;
            this.loadingPush = true;
            try {
                if (!window.CricwirePush) {
                    throw new Error('Push notification client is not loaded yet. Please refresh and try again.');
                }
                if (!this.pushAlerts) {
                    const success = await window.CricwirePush.subscribe();
                    if (success) {
                        this.pushAlerts = true;
                    }
                } else {
                    await window.CricwirePush.unsubscribe();
                    this.pushAlerts = false;
                }
            } catch (err) {
                console.error('Error toggling push notifications:', err);
                alert(err?.message || 'Could not update notification preferences. Please check your browser notification permissions.');
            } finally {
                this.loadingPush = false;
            }
        },
        shareApp() {
            const shareData = {
                title: 'Cricwire Live Line - Fast Ball-by-Ball Cricket Scores',
                text: 'Check out Cricwire for the fastest cricket live line, sessions, and predictions!',
                url: window.location.origin
            };
            if (navigator.share) {
                navigator.share(shareData).catch(() => {});
            } else {
                navigator.clipboard.writeText(window.location.origin);
                alert('App link copied to clipboard!');
            }
        },
        rateApp() {
            alert('App Store & Play Store listing is coming soon!');
        }
    }"
>
    @php
        $moreCity = $user ? trim((string) ($user->city ?? '')) : '';
        $chevron = 'M9 5l7 7-7 7';
    @endphp

    <div class="hidden md:block">
        <x-header />
    </div>

    <!-- Mobile sticky header -->
    <header class="md:hidden sticky top-0 z-30 bg-sig-bg border-b border-sig-line">
        <div class="flex items-center justify-between gap-3 px-4 h-12">
            <a href="{{ url('/') }}" wire:navigate class="inline-flex items-center gap-2 min-w-0">
                <span class="inline-flex items-center justify-center w-7 h-7 rounded-sig bg-sig-accent text-white text-[12px] font-semibold">CW</span>
                <span class="text-[14px] font-semibold text-sig-heading truncate">More &amp; Settings</span>
            </a>
            @if($user)
                <a href="{{ route('local-cricket.landing') }}" wire:navigate class="text-[12px] font-medium text-sig-accent shrink-0">
                    {{ $moreCity !== '' ? $moreCity : 'Home' }}
                </a>
            @else
                <a href="{{ route('google.redirect') }}" class="text-[12px] font-semibold text-sig-accent shrink-0">Sign in</a>
            @endif
        </div>
    </header>

    <main class="max-w-5xl mx-auto w-full px-3 sm:px-6 py-4 sm:py-6">
        @if(auth()->check() && (auth()->user()->hasRole('organizer') || auth()->user()->organizerProfile))
            <div class="mb-4">
                <a href="{{ route('local-cricket.organizer.dashboard') }}"
                    class="flex items-center justify-between gap-3 px-4 py-3 rounded-2xl bg-[#111c2d] hover:bg-[#1a2942] text-white shadow-sm transition">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" /></svg>
                        </span>
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-white truncate">Switch to Organizer Panel</div>
                            <div class="text-[11px] text-amber-300 truncate">Manage tournaments, invites &amp; profile</div>
                        </div>
                    </div>
                    <svg class="w-4 h-4 text-slate-300 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" /></svg>
                </a>
            </div>
        @endif
        <!-- Desktop title strip -->
        <div class="hidden md:flex items-end justify-between gap-4 pb-4 mb-5 border-b border-sig-line">
            <div>
                <div class="cw-label mb-1">Account settings</div>
                <h1 class="text-[22px] font-semibold tracking-tight text-sig-heading leading-tight">More &amp; Settings</h1>
                <p class="text-[13px] text-sig-muted mt-1">Profile, CricGems, player network, alerts and account controls in one short scroll.</p>
            </div>
            <span class="cw-chip bg-sig-surface border border-sig-line text-sig-muted tabular-nums">v{{ $appVersion }}</span>
        </div>

        <div class="lg:grid lg:grid-cols-12 lg:gap-6 lg:items-start space-y-5 lg:space-y-0">
            <!-- LEFT / PRIMARY COLUMN -->
            <div class="lg:col-span-7 space-y-5">

                @if($user)
                    <!-- Identity card -->
                    <section class="cw-card p-4">
                        <div class="flex items-start gap-3">
                            <button type="button" @click="showProfilePage = !showProfilePage" class="rounded-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sig-accent focus-visible:ring-offset-2" aria-label="Edit profile">
                                <x-user-avatar :user="$user" size="lg" class="ring-2 ring-sig-accent/25" />
                            </button>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <h2 class="text-[16px] font-semibold text-sig-heading truncate max-w-full">{{ $user->name }}</h2>
                                    <span class="cw-chip bg-sig-ok-soft text-sig-ok border border-sig-ok-line">Active player</span>
                                </div>
                                <div class="text-[12px] text-sig-muted truncate mt-0.5">
                                    {{ '@' . ($user->captain_username ?: Str::slug($user->name ?? 'player', '_')) }}
                                    @if($user->playing_role)
                                        · {{ Str::of($user->playing_role)->replace('_', ' ')->title() }}
                                    @endif
                                </div>
                                <div class="text-[12px] text-sig-faint truncate mt-0.5">
                                    {{ $user->email }}
                                    @if($user->city || $user->state)
                                        · {{ collect([$user->city, $user->state])->filter()->implode(', ') }}
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 grid grid-cols-2 gap-2">
                            <div class="rounded-sig bg-sig-subtle px-3 py-2 min-w-0">
                                <div class="text-[11px] text-sig-muted">Player ID</div>
                                <div class="flex items-center justify-between gap-1">
                                    <span class="font-mono text-[13px] font-semibold text-sig-heading tracking-wide truncate">{{ $user->player_code }}</span>
                                    <button
                                        type="button"
                                        @click="copyPlayerId('{{ $user->player_code }}')"
                                        class="shrink-0 min-h-[28px] px-2 rounded-sig text-[11px] font-semibold text-sig-accent hover:bg-sig-accent-soft focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sig-accent transition-colors"
                                    >
                                        <span x-show="!copiedId">Copy</span>
                                        <span x-show="copiedId" x-cloak>Copied</span>
                                    </button>
                                </div>
                            </div>
                            <div class="rounded-sig bg-sig-subtle px-3 py-2 min-w-0">
                                <div class="text-[11px] text-sig-muted">Matches played</div>
                                <div class="font-mono text-[13px] font-semibold text-sig-heading tabular-nums">{{ (int) $user->battles_played }}</div>
                            </div>
                        </div>

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <button type="button" wire:click="toggleCaptainUsernameEditor" class="cw-btn-quiet min-h-[40px] px-3 text-[12px]">
                                <span>{{ $user->captain_username ? "Captain {$user->captain_username}" : 'Set captain username' }}</span>
                            </button>
                            <span class="cw-chip bg-sig-accent-soft text-sig-accent">Free play</span>
                        </div>

                        @if($editingCaptainUsername)
                            <form wire:submit="saveCaptainUsername" class="mt-3 flex flex-wrap items-center gap-2">
                                <label for="captain-username" class="sr-only">Captain username</label>
                                <input
                                    id="captain-username"
                                    type="text"
                                    wire:model="captainUsername"
                                    placeholder="e.g. KingKohli_99 (3–24 chars)"
                                    maxlength="24"
                                    class="cw-input flex-1 min-w-[180px]"
                                >
                                <button type="submit" class="cw-btn-primary min-h-[40px] px-3">Save</button>
                                <button type="button" wire:click="toggleCaptainUsernameEditor" class="cw-btn-quiet min-h-[40px] px-3">Cancel</button>
                            </form>
                        @endif
                        @if($captainUsernameMessage)
                            <div class="mt-2 text-[12px] text-sig-ok font-medium" role="status">{{ $captainUsernameMessage }}</div>
                        @endif
                        @if($captainUsernameError)
                            <div class="mt-2 text-[12px] text-sig-danger font-medium" role="alert">{{ $captainUsernameError }}</div>
                        @endif

                        <div class="mt-4 grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                @click="showProfilePage = !showProfilePage"
                                class="cw-btn-primary"
                                :aria-expanded="showProfilePage.toString()"
                            >
                                <span x-text="showProfilePage ? 'Hide editor' : 'Edit profile'">Edit profile</span>
                            </button>
                            <button
                                type="button"
                                @click="shareInviteLink('{{ $inviteUrl }}', '{{ $user->player_code }}')"
                                class="cw-btn-secondary"
                            >
                                <span x-show="!copiedInvite">Invite friends</span>
                                <span x-show="copiedInvite" x-cloak>Link copied</span>
                            </button>
                        </div>

                        <div x-show="showProfilePage" x-cloak x-transition.opacity.duration.200ms class="mt-4">
                            <livewire:components.user-cricket-profile />
                        </div>
                    </section>

                    <!-- Switch Profile -->
                    @php
                        $switchOrgProfile = $user->organizerProfile ?? \App\Models\LocalOrganizerProfile::where('user_id', $user->id)->first();
                    @endphp
                    <section x-data="{ showProfileSwitchModal: false }">
                        <button
                            type="button"
                            @click="showProfileSwitchModal = true"
                            class="cw-card w-full p-4 flex items-center justify-between gap-3 hover:border-sig-accent/50 transition text-left"
                        >
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-full bg-sig-accent-soft text-sig-accent flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                    </svg>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-[13px] font-semibold text-sig-heading">Switch Profile</div>
                                    <div class="text-[11px] text-sig-muted truncate">
                                        @if($switchOrgProfile)
                                            Cricketer Profile · Organizer Panel
                                        @else
                                            Cricketer Profile · Create Organizer Profile
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <span class="inline-flex items-center gap-1 rounded-full bg-sig-accent text-white px-3 py-1.5 text-[12px] font-semibold shrink-0">
                                Switch
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </span>
                        </button>

                        {{-- Switch Profile Modal --}}
                        <div
                            x-show="showProfileSwitchModal"
                            x-transition.opacity
                            @keydown.escape.window="showProfileSwitchModal = false"
                            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/50 backdrop-blur-sm p-0 sm:p-4"
                            style="display: none;"
                            role="dialog"
                            aria-modal="true"
                            aria-label="Switch profile"
                        >
                            <div @click.outside="showProfileSwitchModal = false" class="w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-2xl shadow-xl border border-sig-line overflow-hidden">
                                <div class="flex items-center justify-between gap-2 px-4 py-3.5 border-b border-sig-line">
                                    <h4 class="text-[14px] font-semibold text-sig-heading">Switch Profile</h4>
                                    <button type="button" @click="showProfileSwitchModal = false" class="p-1 text-sig-muted hover:text-sig-heading rounded-lg" aria-label="Close">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>

                                <div class="p-4 space-y-2.5">
                                    {{-- Cricketer Profile (Current) --}}
                                    <div class="p-3 rounded-sig bg-sig-accent-soft/60 border border-sig-accent/30 flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <x-user-avatar :user="$user" size="sm" />
                                            <div class="min-w-0">
                                                <div class="text-[13px] font-semibold text-sig-heading truncate">{{ $user->name }}</div>
                                                <div class="text-[11px] text-sig-muted truncate">Cricketer Profile · {{ $user->player_code }}</div>
                                            </div>
                                        </div>
                                        <span class="cw-chip bg-sig-ok-soft text-sig-ok border border-sig-ok-line shrink-0">Active</span>
                                    </div>

                                    {{-- Organizer Profile --}}
                                    @if($switchOrgProfile)
                                        <a href="{{ route('local-cricket.organizer.dashboard') }}"
                                           class="p-3 rounded-sig bg-sig-subtle hover:bg-sig-surface border border-sig-line hover:border-sig-accent/40 flex items-center justify-between gap-3 transition">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <div class="w-9 h-9 rounded-full bg-[#111c2d] text-amber-400 flex items-center justify-center font-bold text-sm shrink-0">
                                                    {{ strtoupper(substr($switchOrgProfile->display_name ?? $user->name, 0, 1)) }}
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="text-[13px] font-semibold text-sig-heading truncate">{{ $switchOrgProfile->display_name ?? $user->name }}</div>
                                                    <div class="text-[11px] text-sig-muted truncate">
                                                        Organizer Panel @if(!empty($switchOrgProfile->username)) · &#64;{{ $switchOrgProfile->username }} @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <span class="text-[12px] font-semibold text-sig-accent shrink-0">Open →</span>
                                        </a>
                                    @else
                                        <a href="{{ route('local-cricket.organizer.profile') }}"
                                           class="p-3 rounded-sig bg-sig-subtle hover:bg-sig-surface border border-dashed border-sig-line-strong flex items-center justify-between gap-3 transition">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <div class="w-9 h-9 rounded-full bg-amber-500/15 text-amber-700 flex items-center justify-center shrink-0">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                                                    </svg>
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="text-[13px] font-semibold text-sig-heading">Create Organizer Profile</div>
                                                    <div class="text-[11px] text-sig-muted truncate">Host &amp; manage local tournaments</div>
                                                </div>
                                            </div>
                                            <span class="text-[12px] font-semibold text-sig-accent shrink-0">Create →</span>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Player network / friends -->
                    <section class="cw-card overflow-hidden">
                        <div class="flex items-center justify-between gap-2 px-4 pt-3.5 pb-2">
                            <h3 class="text-[13px] font-semibold text-sig-heading">Player network</h3>
                            <span class="cw-chip bg-sig-subtle text-sig-muted tabular-nums">{{ $friendsList->count() }} {{ Str::plural('friend', $friendsList->count()) }}</span>
                        </div>

                        <div class="px-4 pb-3 space-y-3">
                            <div class="relative">
                                <label for="friend-search-input" class="sr-only">Search players</label>
                                <input
                                    id="friend-search-input"
                                    type="text"
                                    wire:model.live.debounce.300ms="friendSearch"
                                    placeholder="Search by CW Player ID or name"
                                    class="cw-input pl-9"
                                >
                                <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-sig-faint pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                                </svg>
                            </div>

                            @if($friendActionMessage)
                                <div class="rounded-sig bg-sig-ok-soft border border-sig-ok-line px-3 py-2 text-[12px] font-medium text-sig-ok" role="status">{{ $friendActionMessage }}</div>
                            @endif
                            @if($friendActionError)
                                <div class="rounded-sig bg-sig-danger-soft border border-sig-danger-line px-3 py-2 text-[12px] font-medium text-sig-danger" role="alert">{{ $friendActionError }}</div>
                            @endif

                            @if(mb_strlen(trim($friendSearch)) >= 2)
                                <div class="space-y-1.5">
                                    <div class="cw-label">Search results</div>
                                    @forelse($searchResults as $result)
                                        @php
                                            $candidate = $result['user'];
                                            $rel = $result['relation'];
                                        @endphp
                                        <div class="p-2.5 rounded-sig bg-sig-subtle border border-sig-line flex items-center justify-between gap-2.5">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <x-user-avatar :user="$candidate" size="sm" />
                                                <div class="min-w-0">
                                                    <div class="text-[12px] font-medium text-sig-heading truncate">{{ $candidate->name }}</div>
                                                    <div class="text-[11px] font-mono text-sig-muted truncate">{{ $candidate->player_code }} · {{ (int) $candidate->battles_won }} wins</div>
                                                </div>
                                            </div>
                                            @if($rel['status'] === 'accepted')
                                                <span class="cw-chip bg-sig-ok-soft text-sig-ok border border-sig-ok-line shrink-0">Friends</span>
                                            @elseif($rel['status'] === 'outgoing_pending')
                                                <span class="cw-chip bg-sig-surface text-sig-muted border border-sig-line shrink-0">Sent</span>
                                            @elseif($rel['status'] === 'incoming_pending')
                                                <button type="button" wire:click="acceptFriendRequest({{ $rel['friendship_id'] }})" class="cw-btn-primary min-h-[36px] px-3 text-[12px] shrink-0">Accept</button>
                                            @else
                                                <button type="button" wire:click="sendFriendRequest({{ $candidate->id }})" class="cw-btn-primary min-h-[36px] px-3 text-[12px] shrink-0">Add friend</button>
                                            @endif
                                        </div>
                                    @empty
                                        <p class="text-[12px] text-sig-muted px-1">No player found for “{{ $friendSearch }}”. Check the CW ID and try again.</p>
                                    @endforelse
                                </div>
                            @endif

                            @if($incomingRequests->isNotEmpty())
                                <div class="space-y-1.5">
                                    <div class="cw-label">Requests waiting ({{ $incomingRequests->count() }})</div>
                                    @foreach($incomingRequests as $req)
                                        <div class="p-2.5 rounded-sig bg-sig-accent-soft border border-sig-accent/25 flex items-center justify-between gap-2.5">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <x-user-avatar :user="$req->sender" size="sm" />
                                                <div class="min-w-0">
                                                    <div class="text-[12px] font-medium text-sig-heading truncate">{{ $req->sender->name }}</div>
                                                    <div class="text-[11px] font-mono text-sig-muted">{{ $req->sender->player_code }}</div>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <button type="button" wire:click="acceptFriendRequest({{ $req->id }})" class="cw-btn-primary min-h-[36px] px-3 text-[12px]">Accept</button>
                                                <button type="button" wire:click="declineFriendRequest({{ $req->id }})" class="cw-btn-quiet min-h-[36px] px-3 text-[12px]">Decline</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div x-data="{ showFriendsModal: false }" class="pt-3 border-t border-sig-line">
                                <button
                                    type="button"
                                    @click="showFriendsModal = true"
                                    class="w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-sig bg-sig-subtle hover:bg-sig-surface border border-sig-line transition text-left"
                                >
                                    <span class="flex items-center gap-2">
                                        <span class="text-[13px] font-semibold text-sig-heading">Friends</span>
                                        <span class="text-[13px] font-bold text-sig-accent tabular-nums">{{ $friendsList->count() }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1 text-[12px] font-medium text-sig-muted">
                                        Manage
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </span>
                                </button>

                                {{-- Manage All Friends Modal --}}
                                <div
                                    x-show="showFriendsModal"
                                    x-transition.opacity
                                    @keydown.escape.window="showFriendsModal = false"
                                    class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-900/50 backdrop-blur-sm p-0 sm:p-4"
                                    style="display: none;"
                                    role="dialog"
                                    aria-modal="true"
                                    aria-label="Manage friends"
                                >
                                    <div @click.outside="showFriendsModal = false" class="w-full sm:max-w-md bg-white rounded-t-2xl sm:rounded-2xl shadow-xl border border-sig-line overflow-hidden max-h-[85vh] flex flex-col">
                                        <div class="flex items-center justify-between gap-2 px-4 py-3.5 border-b border-sig-line shrink-0">
                                            <h4 class="text-[14px] font-semibold text-sig-heading">
                                                Friends <span class="text-sig-muted font-normal tabular-nums">({{ $friendsList->count() }})</span>
                                            </h4>
                                            <button type="button" @click="showFriendsModal = false" class="p-1 text-sig-muted hover:text-sig-heading rounded-lg" aria-label="Close">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        </div>

                                        <div class="p-4 overflow-y-auto flex-1">
                                            @if($friendsList->isEmpty())
                                                <div class="p-4 rounded-sig bg-sig-subtle border border-dashed border-sig-line-strong text-center">
                                                    <p class="text-[12px] font-medium text-sig-ink">No friends connected yet</p>
                                                    <p class="text-[11px] text-sig-muted mt-1">Search a CW Player ID above or share your invite link to add your first teammate.</p>
                                                </div>
                                            @else
                                                <div class="space-y-1.5">
                                                    @foreach($friendsList as $item)
                                                        @php $friend = $item['user']; @endphp
                                                        <div class="p-2.5 rounded-sig bg-sig-subtle border border-sig-line flex items-center justify-between gap-2.5">
                                                            <div class="flex items-center gap-2.5 min-w-0">
                                                                <x-user-avatar :user="$friend" size="sm" />
                                                                <div class="min-w-0">
                                                                    <div class="text-[12px] font-medium text-sig-heading truncate">{{ $friend->name }}</div>
                                                                    <div class="text-[11px] font-mono text-sig-muted truncate">
                                                                        {{ $friend->player_code }} · {{ (int) $friend->battles_won }} wins
                                                                    </div>
                                                                    <div class="text-[11px] font-medium text-sig-accent mt-0.5 truncate tabular-nums">
                                                                        Head-to-head: You {{ $item['my_wins'] }} – {{ $item['friend_wins'] }} {{ \Illuminate\Support\Str::words($friend->name, 1, '') }}
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            @if($confirmRemoveFriendId === $friend->id)
                                                                <div class="flex items-center gap-1.5 shrink-0">
                                                                    <button type="button" wire:click="removeFriend({{ $friend->id }})" class="cw-btn-danger min-h-[36px] px-2.5 text-[12px]">Confirm</button>
                                                                    <button type="button" wire:click="cancelRemoveFriend" class="cw-btn-quiet min-h-[36px] px-2.5 text-[12px]">Cancel</button>
                                                                </div>
                                                            @else
                                                                <button type="button" wire:click="confirmRemoveFriend({{ $friend->id }})" class="cw-btn-danger-outline min-h-[36px] px-2.5 text-[12px] shrink-0">Remove</button>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Community & sharing -->
                    @if(!empty($socialLinks))
                        <section class="cw-card overflow-hidden">
                            <div class="px-4 pt-3.5 pb-2">
                                <h3 class="text-[13px] font-semibold text-sig-heading">CricWire community</h3>
                            </div>
                            <div class="px-4 pb-4 grid grid-cols-2 gap-2">
                                @foreach($socialLinks as $key => $social)
                                    <a
                                        href="{{ $social['url'] }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="flex items-center gap-2 min-h-[44px] px-3 rounded-sig bg-sig-subtle border border-sig-line hover:border-sig-accent/40 hover:bg-sig-accent-soft transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sig-accent"
                                    >
                                        <span class="text-[13px] text-sig-accent">
                                            @if($key === 'telegram') ✈
                                            @elseif($key === 'instagram') ◎
                                            @elseif($key === 'twitter') 𝕏
                                            @elseif($key === 'youtube') ▶
                                            @elseif($key === 'facebook') f
                                            @else •
                                            @endif
                                        </span>
                                        <span class="text-[12px] font-medium text-sig-ink truncate">{{ $social['name'] }}</span>
                                    </a>
                                @endforeach
                            </div>
                            <div class="grid grid-cols-2 divide-x divide-sig-line border-t border-sig-line">
                                <button type="button" @click="rateApp()" class="cw-row justify-center min-h-[46px] text-[12px] font-medium text-sig-ink">Rate the app</button>
                                <button type="button" @click="shareApp()" class="cw-row justify-center min-h-[46px] text-[12px] font-medium text-sig-accent">Share CricWire</button>
                            </div>
                        </section>
                    @endif
                @else
                    <!-- Guest sign-in card -->
                    <section class="cw-card p-4 sm:p-5 space-y-4">
                        <div class="flex items-center gap-3">
                            <x-user-avatar :user="null" size="lg" class="ring-2 ring-sig-line" />
                            <div class="min-w-0">
                                <span class="cw-chip bg-sig-ok-soft text-sig-ok border border-sig-ok-line">+500 CricGems on joining</span>
                                <h2 class="text-[16px] font-semibold text-sig-heading mt-1.5">Join CricWire</h2>
                                <p class="text-[12px] text-sig-muted leading-relaxed mt-0.5">
                                    Sign in with Google to claim your CW Player ID, daily streaks, player network and free CricGems.
                                </p>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <a
                                href="{{ route('google.redirect', $addFriendCode ? ['intended' => '/more?add_friend=' . $addFriendCode] : []) }}"
                                class="cw-btn-primary w-full"
                            >
                                Continue with Google
                            </a>
                            <a href="{{ route('local-cricket.teams.create') }}" wire:navigate class="cw-btn-secondary w-full">Create your team</a>
                        </div>
                    </section>
                @endif
            </div>

            <!-- RIGHT / SECONDARY COLUMN -->
            <div class="lg:col-span-5 space-y-5">

                @auth
                    <!-- Preferences -->
                    <section class="cw-card overflow-hidden">
                        <div class="px-4 pt-3.5 pb-1">
                            <h3 class="text-[13px] font-semibold text-sig-heading">Alerts</h3>
                        </div>
                        <div class="flex items-center justify-between gap-3 px-4 py-3">
                            <div class="min-w-0">
                                <div class="text-[13px] font-medium text-sig-ink">Match push alerts</div>
                                <div class="text-[11px] text-sig-muted mt-0.5">Toss, innings break and wicket notifications</div>
                            </div>
                            <button
                                type="button"
                                role="switch"
                                :aria-checked="pushAlerts.toString()"
                                :disabled="loadingPush"
                                @click="togglePush()"
                                aria-label="Match push alerts"
                                class="shrink-0 w-12 h-7 rounded-full p-0.5 flex items-center transition-colors duration-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-sig-accent focus-visible:ring-offset-2 disabled:opacity-50"
                                :class="pushAlerts ? 'bg-sig-accent' : 'bg-sig-line-strong'"
                            >
                                <span
                                    class="block w-6 h-6 rounded-full bg-white shadow-sig transition-transform duration-200"
                                    :class="pushAlerts ? 'translate-x-5' : 'translate-x-0'"
                                ></span>
                            </button>
                        </div>
                    </section>
                @endauth

                <!-- Quick links -->
                <section class="space-y-2">
                    <div class="cw-label px-1">Shortcuts</div>

                    <div class="cw-card overflow-hidden">
                        <div class="px-4 pt-3 pb-1 text-[12px] font-semibold text-sig-heading">Local cricket</div>
                        <div class="divide-y divide-sig-line">
                            @auth
                                <a href="{{ route('local-cricket.teams.create') }}" wire:navigate class="cw-row">
                                    <span class="text-[13px] font-medium text-sig-ink">Create your team</span>
                                    <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                                </a>
                            @endauth
                            <a href="{{ route('local-cricket.matches.create') }}" wire:navigate class="cw-row">
                                <span class="text-[13px] font-medium text-sig-ink">Start a match</span>
                                <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                            </a>
                            <a href="{{ auth()->check() && auth()->user()->organizerProfile ? route('local-cricket.organizer.dashboard') : route('local-cricket.my-tournaments') }}" wire:navigate class="cw-row">
                                <span class="text-[13px] font-medium text-sig-ink flex items-center gap-2">
                                    My tournaments
                                    @auth
                                        @php $tInboxCount = \App\Services\LocalTournamentJoinService::inboxActionCountForUser(auth()->user()); @endphp
                                        @if($tInboxCount > 0)
                                            <span class="cw-chip bg-sig-accent text-white tabular-nums">{{ $tInboxCount }}</span>
                                        @endif
                                    @endauth
                                </span>
                                <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                            </a>
                            <a href="{{ route('local-cricket.tournaments.index') }}" wire:navigate class="cw-row">
                                <span class="text-[13px] font-medium text-sig-ink">Discover tournaments</span>
                                <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                            </a>
                            <a href="{{ route('local-cricket.tournaments.create') }}" wire:navigate class="cw-row">
                                <span class="text-[13px] font-medium text-sig-ink">Create tournament</span>
                                <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                            </a>
                            @auth
                                @php $orgProfile = auth()->user()->organizerProfile; @endphp
                                <a href="{{ $orgProfile ? route('local-cricket.organizer.dashboard') : route('local-cricket.organizer.create') }}" wire:navigate class="cw-row">
                                    <span class="text-[13px] font-medium text-sig-ink">{{ $orgProfile ? 'Switch to Organizer Panel' : 'Create organiser profile' }}</span>
                                    <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                                </a>
                            @endauth
                            <a href="{{ route('local-cricket.challenges.open') }}" wire:navigate class="cw-row">
                                <span class="text-[13px] font-medium text-sig-ink">Open challenges</span>
                                <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                            </a>
                        </div>
                    </div>

                    <div class="cw-card overflow-hidden">
                        <div class="px-4 pt-3 pb-1 text-[12px] font-semibold text-sig-heading">Live &amp; schedule</div>
                        <div class="divide-y divide-sig-line">
                            <a href="{{ route('schedule') }}" wire:navigate class="cw-row">
                                <span class="text-[13px] font-medium text-sig-ink">Cricket schedule &amp; results</span>
                                <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                            </a>
                            <a href="{{ route('series.index') }}" wire:navigate class="cw-row">
                                <span class="text-[13px] font-medium text-sig-ink">Series &amp; points table</span>
                                <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                            </a>
                            <a href="{{ route('rankings') }}" wire:navigate class="cw-row">
                                <span class="text-[13px] font-medium text-sig-ink">Rankings</span>
                                <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                            </a>
                            <a href="{{ route('news.index') }}" wire:navigate class="cw-row">
                                <span class="text-[13px] font-medium text-sig-ink">Cricket news</span>
                                <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                            </a>
                        </div>
                    </div>

                    <div class="cw-card overflow-hidden">
                        <div class="px-4 pt-3 pb-1 text-[12px] font-semibold text-sig-heading">Explore</div>
                        <div class="divide-y divide-sig-line">
                            <a href="{{ route('games.index') }}" wire:navigate class="cw-row">
                                <span class="text-[13px] font-medium text-sig-ink">Games</span>
                                <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                            </a>
                            <a href="{{ route('polls') }}" wire:navigate class="cw-row">
                                <span class="text-[13px] font-medium text-sig-ink">Fan polls</span>
                                <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                            </a>
                            <a href="{{ route('guest-post.create') }}" wire:navigate class="cw-row">
                                <span class="text-[13px] font-medium text-sig-ink">Write for CricWire</span>
                                <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                            </a>
                            <a href="{{ url('/about-us') }}" wire:navigate class="cw-row">
                                <span class="text-[13px] font-medium text-sig-ink">About us</span>
                                <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                            </a>
                            <a href="{{ route('contact') }}" wire:navigate class="cw-row">
                                <span class="text-[13px] font-medium text-sig-ink">Contact us</span>
                                <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                            </a>
                        </div>
                    </div>
                </section>

                <!-- Legal -->
                <section class="cw-card overflow-hidden">
                    <div class="px-4 pt-3 pb-1 text-[12px] font-semibold text-sig-heading">Legal &amp; support</div>
                    <div class="divide-y divide-sig-line">
                        <a href="{{ url('/privacy-policy') }}" wire:navigate class="cw-row">
                            <span class="text-[13px] font-medium text-sig-ink">Privacy policy</span>
                            <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                        </a>
                        <a href="{{ url('/terms-and-conditions') }}" wire:navigate class="cw-row">
                            <span class="text-[13px] font-medium text-sig-ink">Terms &amp; conditions</span>
                            <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                        </a>
                        <a href="{{ url('/privacy-policy#grievance') }}" wire:navigate class="cw-row">
                            <span class="text-[13px] font-medium text-sig-ink">Grievance redressal</span>
                            <svg class="w-4 h-4 text-sig-faint shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $chevron }}"/></svg>
                        </a>
                    </div>
                </section>

                @auth
                    <!-- Account & security -->
                    <section class="space-y-2">
                        <div class="cw-label px-1">Account</div>
                        <div class="cw-card p-3">
                            <button
                                type="button"
                                wire:click="logout"
                                wire:loading.attr="disabled"
                                class="cw-btn-secondary w-full justify-between px-3.5"
                            >
                                <span class="text-left">
                                    <span class="block text-[13px] font-semibold text-sig-heading">Log out</span>
                                    <span class="block text-[11px] font-normal text-sig-muted">Sign out of this device</span>
                                </span>
                                <span wire:loading.remove wire:target="logout" class="text-sig-faint">→</span>
                                <span wire:loading wire:target="logout" class="text-[11px] text-sig-muted">Signing out…</span>
                            </button>
                        </div>

                        <!-- Danger zone: one quiet line, warning revealed on tap -->
                        <div class="cw-card overflow-hidden transition-colors" :class="deleteConfirmOpen ? 'border-sig-danger-line' : ''">
                            <div class="flex items-center justify-between gap-3 px-4 py-3">
                                <div class="min-w-0">
                                    <div class="text-[13px] font-medium text-sig-ink">Delete account?</div>
                                    <div class="text-[11px] text-sig-muted mt-0.5">Permanent. This cannot be undone.</div>
                                </div>
                                <button
                                    type="button"
                                    @click="deleteConfirmOpen = !deleteConfirmOpen"
                                    :aria-expanded="deleteConfirmOpen.toString()"
                                    aria-controls="delete-account-panel"
                                    class="cw-btn-danger-outline shrink-0 min-h-[40px] px-3 text-[12px]"
                                >
                                    <span x-show="!deleteConfirmOpen">Delete My Account</span>
                                    <span x-show="deleteConfirmOpen" x-cloak>Cancel</span>
                                </button>
                            </div>
                            <div
                                id="delete-account-panel"
                                x-show="deleteConfirmOpen"
                                x-cloak
                                x-transition.opacity.duration.180ms
                                class="px-4 pt-3 pb-4 border-t border-sig-danger-line bg-sig-danger-soft space-y-3"
                            >
                                <p class="text-[12px] leading-relaxed text-sig-ink">
                                    All your CricGems balance, daily streak, battle stats, and friends list will be permanently deleted.
                                </p>
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <button
                                        type="button"
                                        wire:click="deleteAccount"
                                        wire:loading.attr="disabled"
                                        wire:target="deleteAccount"
                                        class="cw-btn-danger flex-1"
                                    >
                                        <span wire:loading.remove wire:target="deleteAccount">Yes, delete my account</span>
                                        <span wire:loading wire:target="deleteAccount">Deleting…</span>
                                    </button>
                                    <button type="button" @click="deleteConfirmOpen = false" class="cw-btn-secondary flex-1">Keep account</button>
                                </div>
                            </div>
                        </div>
                    </section>
                @endauth

                <p class="text-center text-[11px] text-sig-faint py-1">
                    CricWire v{{ $appVersion }} &bull; Built for local cricket
                </p>
            </div>
        </div>
    </main>

    <!-- Add-friend prompt from QR/invite links -->
    @if($user && $promptedPlayer)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-sig-heading/50 backdrop-blur-sm">
            <div class="bg-sig-surface border border-sig-line rounded-sig-lg max-w-sm w-full p-5 text-center shadow-sig-lift space-y-4">
                <span class="cw-chip bg-sig-accent-soft text-sig-accent">Friend invite</span>

                <div class="flex flex-col items-center gap-2">
                    <x-user-avatar :user="$promptedPlayer" size="lg" />
                    <h3 class="text-[16px] font-semibold text-sig-heading">{{ $promptedPlayer->name }}</h3>
                    <p class="text-[12px] font-mono text-sig-muted">
                        {{ $promptedPlayer->player_code }} · {{ (int) $promptedPlayer->battles_won }} wins
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <button type="button" wire:click="dismissAddFriendModal" class="cw-btn-secondary w-full">Dismiss</button>

                    @if($promptedRelation && $promptedRelation['status'] === 'accepted')
                        <button type="button" wire:click="dismissAddFriendModal" class="cw-btn-quiet w-full">Already friends</button>
                    @elseif($promptedRelation && $promptedRelation['status'] === 'outgoing_pending')
                        <button type="button" wire:click="dismissAddFriendModal" class="cw-btn-quiet w-full">Request sent</button>
                    @elseif($promptedRelation && $promptedRelation['status'] === 'incoming_pending')
                        <button type="button" wire:click="acceptFriendRequest({{ $promptedRelation['friendship_id'] }}); dismissAddFriendModal()" class="cw-btn-primary w-full">Accept request</button>
                    @else
                        <button type="button" wire:click="sendFriendRequest({{ $promptedPlayer->id }})" class="cw-btn-primary w-full">Add friend</button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <x-footer />

    <x-bottom-nav activeTab="more" />
</div>
