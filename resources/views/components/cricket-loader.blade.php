<div id="cricket-loader"
     wire:persist="cricket-loader"
     x-data="{
        isLoading: false,
        safetyTimer: null,
        show() {
            this.isLoading = true;
            clearTimeout(this.safetyTimer);
            // Safety fallback: auto-hide after 4s so user is never stuck
            this.safetyTimer = setTimeout(() => { this.isLoading = false; }, 4000);
        },
        hide() {
            clearTimeout(this.safetyTimer);
            setTimeout(() => { this.isLoading = false; }, 100);
        }
     }"
     x-init="
        // 1. Trigger ONLY on actual SPA page navigation link clicks (never on wire:click or wire:poll)
        document.addEventListener('click', (e) => {
            const link = e.target.closest('a[href]');

            // Trigger on internal navigation links (excluding # anchors, mailto, tel, target=_blank, and nested action buttons)
            if (link && !e.target.closest('button, [data-no-loader]')) {
                const href = link.getAttribute('href');
                const target = link.getAttribute('target');
                if (href && !href.startsWith('#') && !href.startsWith('mailto:') && !href.startsWith('tel:') && target !== '_blank') {
                    try {
                        const url = new URL(href, window.location.origin);
                        if (url.origin === window.location.origin && (url.pathname !== window.location.pathname || url.search !== window.location.search)) {
                            show();
                        }
                    } catch (_) {}
                }
            }
        }, true);

        // 2. Livewire 3 SPA Page Navigation Events ONLY (never global Livewire.hook('request'))
        document.addEventListener('livewire:navigate', () => show());
        document.addEventListener('livewire:navigating', () => show());
        document.addEventListener('livewire:navigated', () => hide());
        document.addEventListener('DOMContentLoaded', () => hide());

        // 3. Browser back/forward cache restore cleanup
        window.addEventListener('pageshow', () => hide());
     "
     x-show="isLoading"
     x-transition:enter="transition ease-out duration-150"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="cricket-loader-overlay"
     aria-label="Loading, please wait"
     role="alert"
     aria-live="assertive"
     style="display: none;">

    <div class="loader-badge">
        <img src="{{ asset('images/loader.png') }}" alt="Loading" class="loader-gif" width="44" height="44">
    </div>

    <style>
        .cricket-loader-overlay {
            position: fixed;
            inset: 0;
            width: 100vw;
            height: 100dvh;
            background: rgba(248, 250, 252, 0.65);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 99999;
            pointer-events: all;
            cursor: wait;
            touch-action: none;
        }

        .cricket-loader-overlay * {
            pointer-events: none !important;
            user-select: none;
            -webkit-user-select: none;
        }

        .loader-badge {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.12), 0 4px 10px -2px rgba(15, 23, 42, 0.05);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .loader-gif {
            width: 44px;
            height: 44px;
            object-fit: contain;
            animation: clCompactPulse 0.9s infinite alternate ease-in-out;
        }

        @keyframes clCompactPulse {
            0% { transform: translateY(2px) scale(0.95); opacity: 0.85; }
            100% { transform: translateY(-3px) scale(1.05); opacity: 1; }
        }
    </style>
</div>