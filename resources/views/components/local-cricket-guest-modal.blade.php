@guest
<div
    x-data="{
        open: false,
        intent: 'join_team',
        cooldownKey: 'cricwire_local_guest_popup_dismissed_at',
        intents: {
            join_team: 'Join Team',
            create_team: 'Create Team',
            create_tournament: 'Create Tournament',
            join_tournament: 'Join Tournament'
        },
        init() {
            window.addEventListener('open-local-guest-modal', (e) => {
                if (e.detail && e.detail.intent && this.intents[e.detail.intent]) {
                    this.intent = e.detail.intent;
                }
                this.open = true;
            });
        },
        isOnCooldown() {
            try {
                const ts = parseInt(localStorage.getItem(this.cooldownKey) || '0', 10);
                return ts > 0 && (Date.now() - ts) < 24 * 60 * 60 * 1000;
            } catch (e) {
                return false;
            }
        },
        dismiss() {
            this.open = false;
            try {
                localStorage.setItem(this.cooldownKey, String(Date.now()));
            } catch (e) {}
        }
    }"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-sm"
    style="display: none;"
>
    <div
        @click.outside="dismiss()"
        class="relative w-full max-w-md rounded-2xl bg-white border border-slate-200 p-6 shadow-2xl text-slate-900 space-y-5"
    >
        <button
            type="button"
            @click="dismiss()"
            aria-label="Close"
            class="absolute top-4 right-4 w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900 flex items-center justify-center text-sm font-bold transition"
        >
            ✕
        </button>

        <div class="space-y-2 pr-6">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-brand-lime-soft border border-lime-300 text-brand-lime-ink text-[11px] font-bold uppercase tracking-wider">
                Local Cricket • 100% Free
            </span>
            <h3 class="text-lg sm:text-xl font-extrabold text-brand-navy leading-snug">
                Bring Your City Cricket Live
            </h3>
            <p class="text-xs text-slate-600 leading-relaxed">
                Create your team, challenge nearby teams and score your next match ball by ball — completely free.
            </p>
        </div>

        <div class="space-y-2">
            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                What would you like to do?
            </div>
            <div class="grid grid-cols-2 gap-2">
                <template x-for="(label, key) in intents" :key="key">
                    <button
                        type="button"
                        @click="intent = key"
                        :class="intent === key
                            ? 'bg-brand-navy text-white border-brand-navy font-bold'
                            : 'bg-slate-50 text-slate-700 border-slate-300 hover:border-brand-navy/50 font-semibold'"
                        class="px-3 py-2.5 rounded-xl border text-xs transition text-center"
                        x-text="label"
                    ></button>
                </template>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-2.5 pt-1">
            <a
                :href="'/local-cricket/intent/' + intent"
                class="flex-1 text-center px-4 py-2.5 rounded-xl bg-brand-lime hover:opacity-90 text-brand-navy font-bold text-sm transition"
            >
                Login &amp; Complete Profile
            </a>
            <button
                type="button"
                @click="dismiss()"
                class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition"
            >
                Maybe Later
            </button>
        </div>
    </div>
</div>
@endguest
