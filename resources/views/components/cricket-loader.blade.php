<div id="cricket-loader"
     class="cw-loader"
     wire:persist="cricket-loader"
     role="status"
     aria-live="polite"
     aria-label="Loading CricWire live cricket">
    <div class="cw-loader__inner">
        <div class="cw-loader__top">
            <x-cricwire-logo size="small" />
            <span class="cw-loader__live">
                <span class="cw-loader__live-dot" aria-hidden="true"></span>
                LIVE
            </span>
        </div>

        <div class="cw-loader__card" aria-hidden="true">
            <svg class="cw-loader__art" viewBox="0 0 360 200" preserveAspectRatio="xMidYMid slice" focusable="false">
                <defs>
                    <linearGradient id="cwL-sky" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="#06122B"/>
                        <stop offset="0.62" stop-color="#0B1F4A"/>
                        <stop offset="1" stop-color="#102B5E"/>
                    </linearGradient>
                    <radialGradient id="cwL-glow" cx="50%" cy="64%" r="62%">
                        <stop offset="0" stop-color="#85EB01" stop-opacity="0.24"/>
                        <stop offset="1" stop-color="#85EB01" stop-opacity="0"/>
                    </radialGradient>
                    <linearGradient id="cwL-pitch" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="#C8B38B"/>
                        <stop offset="1" stop-color="#EBDCBB"/>
                    </linearGradient>
                    <linearGradient id="cwL-beam" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0" stop-color="#E8F1FF" stop-opacity="0.26"/>
                        <stop offset="1" stop-color="#E8F1FF" stop-opacity="0"/>
                    </linearGradient>
                    <linearGradient id="cwL-trail" x1="0" y1="1" x2="1" y2="0">
                        <stop offset="0" stop-color="#F7C948"/>
                        <stop offset="0.45" stop-color="#B6FF3B"/>
                        <stop offset="1" stop-color="#85EB01"/>
                    </linearGradient>
                    <linearGradient id="cwL-ball" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="#FF7A6B"/>
                        <stop offset="0.55" stop-color="#E23B2E"/>
                        <stop offset="1" stop-color="#A91B14"/>
                    </linearGradient>
                    <linearGradient id="cwL-badge" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="#C6FF5C"/>
                        <stop offset="1" stop-color="#85EB01"/>
                    </linearGradient>
                </defs>

                <rect width="360" height="200" fill="url(#cwL-sky)"/>
                <rect width="360" height="200" fill="url(#cwL-glow)"/>

                <polygon class="cwL-beam cwL-beam--a" points="18,0 72,0 190,200 108,200" fill="url(#cwL-beam)"/>
                <polygon class="cwL-beam cwL-beam--b" points="288,0 342,0 252,200 170,200" fill="url(#cwL-beam)"/>

                <path d="M-14 86 Q180 42 374 86" fill="none" stroke="#1B376D" stroke-width="28" opacity="0.7"/>
                <path d="M-14 82 Q180 39 374 82" fill="none" stroke="#7E9ACE" stroke-width="4" stroke-linecap="round" stroke-dasharray="0 12" opacity="0.42"/>

                <g class="cwL-floodlights">
                    <path d="M18 0 L64 0 L52 10 L6 10 Z" fill="#DCE9FF"/>
                    <path d="M296 0 L342 0 L354 10 L308 10 Z" fill="#DCE9FF"/>
                    <path d="M20 0 L60 0" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round"/>
                    <path d="M300 0 L340 0" stroke="#FFFFFF" stroke-width="3" stroke-linecap="round"/>
                </g>

                <ellipse cx="180" cy="152" rx="164" ry="64" fill="none" stroke="#85EB01" stroke-opacity="0.4" stroke-width="2.4" stroke-dasharray="10 6"/>
                <ellipse cx="180" cy="152" rx="130" ry="48" fill="none" stroke="#36558E" stroke-opacity="0.58" stroke-width="1.4"/>

                <path d="M141 200 L219 200 L198 82 L162 82 Z" fill="url(#cwL-pitch)"/>
                <path d="M156 200 L166 200 L175 82 L171 82 Z" fill="#FFFFFF" opacity="0.16"/>
                <g fill="none" stroke="#FFF7E8" stroke-width="1.6" stroke-opacity="0.74">
                    <path d="M158 92 H202"/>
                    <path d="M136 184 H224"/>
                    <path d="M180 82 V200" stroke-opacity="0.18" stroke-dasharray="3 7"/>
                </g>

                <g class="cwL-stumps">
                    <path d="M173 62 V92 M180 61 V92 M187 62 V92" stroke="#FFF3D6" stroke-width="3.2" stroke-linecap="round"/>
                    <path d="M170 58 H176 M180 58 H186" stroke="#F7C948" stroke-width="2.6" stroke-linecap="round"/>
                    <path d="M169 93 H191" stroke="#06122B" stroke-opacity="0.28" stroke-width="2.4" stroke-linecap="round"/>
                </g>

                <g class="cwL-batter">
                    <ellipse cx="241" cy="159" rx="28" ry="7" fill="#040D20" opacity="0.34"/>
                    <path d="M237 128 L228 154 M249 128 L261 153" stroke="#D2E0F6" stroke-width="8" stroke-linecap="round"/>
                    <path d="M228 154 L222 158 M261 153 L267 157" stroke="#F7C948" stroke-width="5" stroke-linecap="round"/>
                    <path d="M233 100 Q241 96 250 100 L252 126 Q242 132 232 127 Z" fill="#E8EEF8"/>
                    <circle cx="241" cy="88" r="9" fill="#D2E0F6"/>
                    <path d="M232 87 Q241 78 250 86" fill="none" stroke="#85EB01" stroke-width="2.4" stroke-linecap="round"/>
                    <path d="M236 104 L227 121" stroke="#E8EEF8" stroke-width="6" stroke-linecap="round"/>
                    <path d="M246 105 L228 122" stroke="#C7D7F0" stroke-width="5" stroke-linecap="round"/>
                    <circle cx="226" cy="122" r="4.6" fill="#F7C948"/>
                </g>

                <g transform="translate(226 122)">
                    <g class="cwL-bat">
                        <path d="M0 0 V-22" stroke="#D8B78A" stroke-width="5" stroke-linecap="round"/>
                        <rect x="-8" y="-68" width="16" height="48" rx="4.5" fill="#F7C948"/>
                        <rect x="-8" y="-68" width="16" height="48" rx="4.5" fill="none" stroke="#FFE8AA" stroke-width="1"/>
                        <rect x="-3" y="-60" width="6" height="32" rx="2" fill="#E09B1B" opacity="0.85"/>
                        <path d="M-5 -21 H5" stroke="#85EB01" stroke-width="3"/>
                    </g>
                </g>

                <path class="cwL-trail-glow" d="M198 114 Q252 62 356 10" pathLength="100"/>
                <path class="cwL-trail" d="M198 114 Q252 62 356 10" pathLength="100"/>

                <g transform="translate(198 114)">
                    <circle class="cwL-impact" r="6" fill="none" stroke="#B6FF3B" stroke-width="2"/>
                </g>

                <g class="cwL-ball-in">
                    <circle r="6" fill="url(#cwL-ball)"/>
                    <path d="M-2 -5 Q2 0 -2 5" fill="none" stroke="#FFF4E5" stroke-width="1.2" stroke-linecap="round"/>
                    <circle cx="-2.2" cy="-2.2" r="1.2" fill="#FFFFFF" opacity="0.7"/>
                </g>

                <g class="cwL-ball-hit">
                    <circle r="6" fill="url(#cwL-ball)"/>
                    <path d="M-2 -5 Q2 0 -2 5" fill="none" stroke="#FFF4E5" stroke-width="1.2" stroke-linecap="round"/>
                    <circle cx="-2.2" cy="-2.2" r="1.2" fill="#FFFFFF" opacity="0.7"/>
                </g>

                <g class="cwL-six">
                    <rect x="-40" y="-18" width="80" height="36" rx="10" fill="url(#cwL-badge)"/>
                    <rect x="-40" y="-18" width="80" height="36" rx="10" fill="none" stroke="#FFFFFF" stroke-opacity="0.5" stroke-width="1"/>
                    <text x="0" y="8" text-anchor="middle" font-family="ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif" font-size="21" font-weight="800" letter-spacing="0.5" fill="#0B1F4A">SIX!</text>
                </g>
            </svg>
        </div>

        <div class="cw-loader__meta">
            <p class="cw-loader__label">
                Loading live cricket<span class="cw-loader__dots" aria-hidden="true"><i>.</i><i>.</i><i>.</i></span>
            </p>
            <span class="cw-loader__hint">Ball by ball</span>
        </div>

        <div class="cw-loader__progress" aria-hidden="true">
            <span></span>
        </div>
    </div>

    <noscript>
        <style>#cricket-loader { display: none !important; }</style>
    </noscript>

    <style>
        #cricket-loader.cw-loader,
        #cricket-loader.cw-loader *,
        #cricket-loader.cw-loader *::before,
        #cricket-loader.cw-loader *::after {
            box-sizing: border-box;
        }

        #cricket-loader.cw-loader {
            --cw-l-bg: #F4F5F7;
            --cw-l-surface: #FFFFFF;
            --cw-l-ink: #12161C;
            --cw-l-navy: #0B1F4A;
            --cw-l-muted: #475569;
            --cw-l-border: #DDE3EC;
            --cw-l-lime: #85EB01;
            --cw-l-red: #E23B2E;

            position: fixed;
            inset: 0;
            z-index: 99999;
            display: grid;
            place-items: center;
            width: 100%;
            min-height: 100vh;
            min-height: 100dvh;
            padding: 24px 20px;
            overflow: hidden;
            background:
                radial-gradient(ellipse 80% 46% at 50% 0%, rgba(133, 235, 1, 0.18), transparent 70%),
                radial-gradient(ellipse 90% 56% at 50% 100%, rgba(11, 31, 74, 0.1), transparent 72%),
                var(--cw-l-bg);
            color: var(--cw-l-ink);
            font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            cursor: wait;
            touch-action: none;
            overscroll-behavior: contain;
            -webkit-tap-highlight-color: transparent;
            transition: opacity 200ms ease, visibility 0s linear 0s;
        }

        #cricket-loader.cw-loader::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 50%;
            width: min(132vw, 680px);
            aspect-ratio: 1;
            border: 1px solid rgba(11, 31, 74, 0.07);
            border-radius: 50%;
            box-shadow: 0 0 0 42px rgba(11, 31, 74, 0.025), 0 0 0 88px rgba(11, 31, 74, 0.018);
            transform: translate(-50%, -50%);
            pointer-events: none;
        }

        #cricket-loader.cw-loader.is-hidden {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
            transition: opacity 200ms ease, visibility 0s linear 200ms;
        }

        #cricket-loader .cw-loader__inner {
            position: relative;
            z-index: 1;
            display: flex;
            flex-direction: column;
            width: min(100%, 356px);
            gap: 14px;
            user-select: none;
            -webkit-user-select: none;
        }

        #cricket-loader .cw-loader__top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            min-height: 28px;
        }

        #cricket-loader .cw-loader__top picture img {
            height: 26px !important;
            width: auto;
        }

        #cricket-loader .cw-loader__live {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 9px 4px;
            border: 1px solid var(--cw-l-border);
            border-radius: 999px;
            background: var(--cw-l-surface);
            box-shadow: 0 1px 2px rgba(11, 31, 74, 0.05);
            color: var(--cw-l-navy);
            font-size: 10px;
            font-weight: 700;
            line-height: 1;
            letter-spacing: 0.12em;
        }

        #cricket-loader .cw-loader__live-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--cw-l-red);
            box-shadow: 0 0 0 3px rgba(226, 59, 46, 0.14);
            animation: cwLiveDot 1.5s ease-in-out infinite;
        }

        #cricket-loader .cw-loader__card {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 9;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 18px;
            background: #07142F;
            box-shadow:
                0 22px 46px -20px rgba(11, 31, 74, 0.52),
                0 6px 16px -6px rgba(11, 31, 74, 0.22);
        }

        #cricket-loader .cw-loader__art {
            display: block;
            width: 100%;
            height: 100%;
        }

        #cricket-loader .cw-loader__meta {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
            padding: 0 2px;
        }

        #cricket-loader .cw-loader__label {
            margin: 0;
            color: var(--cw-l-ink);
            font-size: 14px;
            font-weight: 600;
            line-height: 1.35;
            letter-spacing: -0.01em;
        }

        #cricket-loader .cw-loader__dots {
            display: inline-flex;
            justify-content: flex-start;
            width: 1.1em;
            margin-left: 1px;
            color: var(--cw-l-navy);
            font-weight: 800;
        }

        #cricket-loader .cw-loader__dots i {
            font-style: normal;
            animation: cwDot 1.2s ease-in-out infinite;
        }

        #cricket-loader .cw-loader__dots i:nth-child(2) {
            animation-delay: 0.16s;
        }

        #cricket-loader .cw-loader__dots i:nth-child(3) {
            animation-delay: 0.32s;
        }

        #cricket-loader .cw-loader__hint {
            flex-shrink: 0;
            color: var(--cw-l-muted);
            font-size: 11px;
            font-weight: 500;
            line-height: 1.4;
            letter-spacing: 0.07em;
            text-transform: uppercase;
        }

        #cricket-loader .cw-loader__progress {
            position: relative;
            width: 100%;
            height: 4px;
            overflow: hidden;
            border-radius: 999px;
            background: #D8DFE8;
        }

        #cricket-loader .cw-loader__progress span {
            display: block;
            width: 36%;
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, var(--cw-l-navy) 0%, #1D4ED8 52%, var(--cw-l-lime) 100%);
            transform: translateX(-110%);
            animation: cwProgress 1.55s cubic-bezier(0.45, 0, 0.25, 1) infinite;
        }

        #cricket-loader .cwL-beam--a {
            animation: cwFlood 4.8s ease-in-out infinite;
        }

        #cricket-loader .cwL-beam--b {
            animation: cwFlood 4.8s ease-in-out -2.4s infinite;
        }

        #cricket-loader .cwL-bat {
            transform: rotate(36deg);
            animation: cwBatSwing 2.4s cubic-bezier(0.3, 0, 0.2, 1) infinite;
        }

        #cricket-loader .cwL-ball-in {
            opacity: 0;
            animation: cwBallIn 2.4s linear infinite;
        }

        #cricket-loader .cwL-ball-hit {
            opacity: 0;
            animation: cwBallOut 2.4s cubic-bezier(0.2, 0.6, 0.35, 1) infinite;
        }

        #cricket-loader .cwL-trail,
        #cricket-loader .cwL-trail-glow {
            fill: none;
            stroke-linecap: round;
            stroke-dasharray: 100;
            stroke-dashoffset: 100;
            opacity: 0;
        }

        #cricket-loader .cwL-trail-glow {
            stroke: #85EB01;
            stroke-width: 10;
            filter: blur(3px);
            animation: cwTrail 2.4s ease-out infinite;
        }

        #cricket-loader .cwL-trail {
            stroke: url(#cwL-trail);
            stroke-width: 4.5;
            animation: cwTrail 2.4s ease-out infinite;
        }

        #cricket-loader .cwL-impact {
            opacity: 0;
            animation: cwImpact 2.4s ease-out infinite;
        }

        #cricket-loader .cwL-six {
            opacity: 0;
            animation: cwSix 2.4s cubic-bezier(0.2, 1.3, 0.4, 1) infinite;
        }

        @keyframes cwLiveDot {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.45; transform: scale(0.72); }
        }

        @keyframes cwDot {
            0%, 20%, 100% { opacity: 0.25; }
            55% { opacity: 1; }
        }

        @keyframes cwProgress {
            0% { transform: translateX(-110%); }
            100% { transform: translateX(285%); }
        }

        @keyframes cwFlood {
            0%, 100% { opacity: 0.55; }
            50% { opacity: 1; }
        }

        @keyframes cwBatSwing {
            0%, 33% { transform: rotate(36deg); }
            40% { transform: rotate(-12deg); }
            44% { transform: rotate(-58deg); }
            51% { transform: rotate(-40deg); }
            66%, 100% { transform: rotate(36deg); }
        }

        @keyframes cwBallIn {
            0%, 6% { transform: translate(132px, 190px) scale(0.7); opacity: 0; }
            10% { transform: translate(136px, 180px) scale(1); opacity: 1; }
            25% { transform: translate(154px, 153px) scale(1); opacity: 1; }
            39% { transform: translate(191px, 117px) scale(0.96); opacity: 1; }
            43% { transform: translate(198px, 113px) scale(0.92); opacity: 1; }
            45%, 100% { transform: translate(198px, 113px) scale(0.92); opacity: 0; }
        }

        @keyframes cwBallOut {
            0%, 42% { transform: translate(198px, 114px) scale(0.92); opacity: 0; }
            44% { transform: translate(198px, 114px) scale(0.95); opacity: 1; }
            50% { transform: translate(222px, 78px) scale(1); opacity: 1; }
            58% { transform: translate(260px, 44px) scale(0.95); opacity: 1; }
            68% { transform: translate(306px, 24px) scale(0.85); opacity: 1; }
            78% { transform: translate(350px, 8px) scale(0.65); opacity: 1; }
            84%, 100% { transform: translate(374px, -2px) scale(0.45); opacity: 0; }
        }

        @keyframes cwTrail {
            0%, 43% { stroke-dashoffset: 100; opacity: 0; }
            46% { stroke-dashoffset: 100; opacity: 1; }
            78% { stroke-dashoffset: 0; opacity: 1; }
            86%, 100% { stroke-dashoffset: 0; opacity: 0; }
        }

        @keyframes cwImpact {
            0%, 42% { transform: scale(0.4); opacity: 0; }
            44% { transform: scale(0.8); opacity: 0.9; }
            58%, 100% { transform: scale(4.8); opacity: 0; }
        }

        @keyframes cwSix {
            0%, 43% { transform: translate(78px, 48px) scale(0.4) rotate(-14deg); opacity: 0; }
            49% { transform: translate(78px, 48px) scale(1.14) rotate(-6deg); opacity: 1; }
            55% { transform: translate(78px, 48px) scale(1) rotate(-6deg); opacity: 1; }
            78% { transform: translate(78px, 48px) scale(1) rotate(-6deg); opacity: 1; }
            86%, 100% { transform: translate(78px, 40px) scale(0.92) rotate(-6deg); opacity: 0; }
        }

        @media (max-width: 380px) {
            #cricket-loader.cw-loader {
                padding: 20px 16px;
            }

            #cricket-loader .cw-loader__inner {
                gap: 12px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            #cricket-loader.cw-loader,
            #cricket-loader.cw-loader * {
                animation: none !important;
                transition: none !important;
            }

            #cricket-loader .cwL-ball-in,
            #cricket-loader .cwL-ball-hit,
            #cricket-loader .cwL-impact {
                opacity: 0;
            }

            #cricket-loader .cwL-bat {
                transform: rotate(-18deg);
            }

            #cricket-loader .cwL-trail,
            #cricket-loader .cwL-trail-glow {
                stroke-dashoffset: 0;
                opacity: 0.85;
            }

            #cricket-loader .cwL-six {
                opacity: 1;
                transform: translate(78px, 48px) rotate(-6deg);
            }

            #cricket-loader .cwL-beam--a,
            #cricket-loader .cwL-beam--b {
                opacity: 0.75;
            }

            #cricket-loader .cw-loader__progress span {
                width: 44%;
                transform: translateX(64%);
            }
        }
    </style>

    <script>
        (function () {
            var loader = document.getElementById('cricket-loader');
            if (!loader) return;

            if (window.__cricwireLoader) {
                window.__cricwireLoader.attach(loader);
                return;
            }

            var state = {
                loader: loader,
                hideTimer: null,
                navigating: false,
                loaded: false,
                locked: false,
                previousOverflow: ''
            };

            function lockScroll() {
                if (state.locked) return;
                state.previousOverflow = document.documentElement.style.overflow;
                document.documentElement.style.overflow = 'hidden';
                state.locked = true;
            }

            function unlockScroll() {
                if (!state.locked) return;
                document.documentElement.style.overflow = state.previousOverflow;
                state.locked = false;
            }

            function show() {
                clearTimeout(state.hideTimer);
                state.hideTimer = null;
                state.loader.classList.remove('is-hidden');
                state.loader.removeAttribute('aria-hidden');
                lockScroll();
            }

            function hide() {
                clearTimeout(state.hideTimer);
                state.hideTimer = null;
                state.loader.classList.add('is-hidden');
                state.loader.setAttribute('aria-hidden', 'true');
                unlockScroll();
            }

            function startNavigation() {
                state.navigating = true;
                show();
            }

            function finishNavigation() {
                state.navigating = false;
                state.loaded = true;
                hide();
            }

            function attach(element) {
                state.loader = element;
                if (state.loaded && !state.navigating) {
                    hide();
                }
            }

            window.__cricwireLoader = {
                attach: attach,
                show: show,
                hide: hide
            };

            if (document.readyState === 'complete') {
                finishNavigation();
            } else {
                window.addEventListener('load', function () {
                    state.loaded = true;
                    if (!state.navigating) hide();
                }, { once: true });
            }

            document.addEventListener('livewire:navigate', startNavigation);
            document.addEventListener('livewire:navigating', startNavigation);
            document.addEventListener('livewire:navigated', finishNavigation);
            window.addEventListener('pageshow', finishNavigation);

            document.addEventListener('click', function (event) {
                if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                    return;
                }

                var target = event.target;
                if (!target || !target.closest) return;

                var link = target.closest('a[href]');
                if (!link || target.closest('button, [data-no-loader]')) return;
                if (link.hasAttribute('download') || link.hasAttribute('data-no-loader')) return;
                if (link.getAttribute('target') === '_blank') return;

                var href = link.getAttribute('href');
                if (!href || href.charAt(0) === '#' || /^(mailto|tel|javascript):/i.test(href)) return;

                try {
                    var url = new URL(link.href, window.location.href);
                    if (url.origin !== window.location.origin) return;
                    if (url.pathname === window.location.pathname && url.search === window.location.search) return;
                    show();
                } catch (error) {}
            });
        })();
    </script>
</div>
