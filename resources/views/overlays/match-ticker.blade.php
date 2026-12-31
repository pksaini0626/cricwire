<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>cricwire Broadcast Overlay</title>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            width: 100%;
            height: 100%;
            background: transparent !important;
            margin: 0;
            padding: 0;
            overflow: hidden;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Inter, "Helvetica Neue", Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        [x-cloak] { display: none !important; }

        .viewport {
            position: fixed;
            inset: 0;
            width: 100vw;
            height: 100vh;
            background: transparent !important;
            overflow: hidden;
            pointer-events: none;
        }

        /* 1920x1080 logical broadcast canvas scaled uniformly to fit viewport */
        .stage {
            position: absolute;
            left: 50%;
            top: 50%;
            width: 1920px;
            height: 1080px;
            transform-origin: center center;
            transform: translate(-50%, -50%) scale(var(--cw-scale, 1));
            background: transparent;
        }

        .num {
            font-variant-numeric: tabular-nums;
        }

        /* Compact cricwire watermark badge: x: 1596–1856 (260px), y: 840–876 (36px) */
        .watermark {
            position: absolute;
            left: 1596px;
            top: 840px;
            width: 260px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border-radius: 8px 8px 0 0;
            background: rgba(15, 23, 42, 0.90);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-bottom: none;
            color: #e2e8f0;
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.10em;
            text-transform: uppercase;
            box-shadow: 0 -4px 14px rgba(0, 0, 0, 0.35);
        }
        .watermark-dot {
            width: 7px;
            height: 7px;
            border-radius: 9999px;
            background: #10b981;
        }

        /* Primary Daylight Ticker: 1792x120px at x: 64–1856, y: 880–1000 */
        .ticker {
            position: absolute;
            left: 64px;
            top: 880px;
            width: 1792px;
            height: 120px;
            display: grid;
            grid-template-columns: 220px 470px 390px 492px 220px;
            align-items: stretch;
            border-radius: 12px 0 12px 12px;
            overflow: hidden;
            background: rgba(15, 23, 42, 0.90);
            border: 1px solid rgba(255, 255, 255, 0.14);
            border-top: 1px solid rgba(255, 255, 255, 0.18);
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.55);
            color: #f8fafc;
            transition: opacity 280ms ease, transform 280ms ease, box-shadow 220ms ease;
        }

        /* Subtle event flash transitions */
        .ticker.flash-four {
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.9), 0 12px 36px rgba(37, 99, 235, 0.55);
        }
        .ticker.flash-six {
            box-shadow: 0 0 0 2px rgba(34, 197, 94, 0.95), 0 12px 36px rgba(22, 163, 74, 0.6);
        }
        .ticker.flash-wicket {
            box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.95), 0 12px 36px rgba(220, 38, 38, 0.65);
        }

        .slot {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 12px 20px;
            border-right: 1px solid rgba(255, 255, 255, 0.12);
            min-width: 0;
        }
        .slot:last-child {
            border-right: none;
        }

        /* Slot A: Stage & Status Pill */
        .slot-stage {
            align-items: center;
            text-align: center;
            gap: 8px;
            background: rgba(2, 6, 23, 0.45);
        }
        .stage-label {
            font-size: 13px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #cbd5e1;
            max-width: 184px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 5px 12px;
            border-radius: 9999px;
            font-size: 12px;
            font-weight: 900;
            letter-spacing: 0.09em;
            text-transform: uppercase;
            background: rgba(220, 38, 38, 0.22);
            border: 1px solid rgba(248, 113, 113, 0.55);
            color: #fecaca;
        }
        .status-pill.is-break {
            background: rgba(245, 158, 11, 0.22);
            border-color: rgba(251, 191, 36, 0.6);
            color: #fde68a;
        }
        .status-pill.is-done {
            background: rgba(16, 185, 129, 0.22);
            border-color: rgba(52, 211, 153, 0.55);
            color: #a7f3d0;
        }
        .live-dot {
            width: 8px;
            height: 8px;
            border-radius: 9999px;
            background: #ef4444;
            animation: pulse-live 1.4s ease-in-out infinite;
        }
        @keyframes pulse-live {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.35; transform: scale(0.8); }
        }

        /* Slot B: Team & Score Block */
        .slot-score {
            background: linear-gradient(135deg, rgba(6, 95, 70, 0.92) 0%, rgba(4, 120, 87, 0.88) 100%);
            gap: 6px;
        }
        .score-top {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 12px;
        }
        .team-code {
            font-size: 22px;
            font-weight: 900;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #ecfdf5;
        }
        .score-main {
            font-size: 40px;
            font-weight: 900;
            line-height: 1;
            color: #ffffff;
            letter-spacing: -0.02em;
        }
        .score-overs {
            font-size: 20px;
            font-weight: 700;
            color: #a7f3d0;
            margin-left: 6px;
        }
        .score-sub {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 14px;
            font-weight: 700;
            color: #d1fae5;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Slot C: Active Batters */
        .slot-batters {
            gap: 8px;
        }
        .batter-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 19px;
            font-weight: 700;
            color: #e2e8f0;
        }
        .batter-row.is-striker {
            color: #ffffff;
        }
        .batter-name {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 245px;
        }
        .batter-stat {
            font-size: 17px;
            font-weight: 800;
            color: #fde047;
            white-space: nowrap;
        }

        /* Slot D: Bowler & Last 6 Deliveries */
        .slot-bowler {
            gap: 10px;
        }
        .bowler-line {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-size: 18px;
            font-weight: 700;
            color: #f1f5f9;
        }
        .bowler-name {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 280px;
        }
        .bowler-fig {
            font-size: 16px;
            font-weight: 800;
            color: #93c5fd;
            white-space: nowrap;
        }
        .balls-strip {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .ball-pill {
            min-width: 38px;
            height: 32px;
            padding: 0 8px;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            font-weight: 900;
            background: rgba(255, 255, 255, 0.14);
            border: 1px solid rgba(255, 255, 255, 0.18);
            color: #f8fafc;
        }
        .ball-pill.is-four {
            background: #2563eb;
            border-color: #93c5fd;
            color: #ffffff;
        }
        .ball-pill.is-six {
            background: #16a34a;
            border-color: #86efac;
            color: #ffffff;
        }
        .ball-pill.is-wicket {
            background: #dc2626;
            border-color: #fca5a5;
            color: #ffffff;
        }
        .ball-pill.is-extra {
            background: #d97706;
            border-color: #fcd34d;
            color: #ffffff;
        }

        /* Slot E: Right Rates / Event Banner */
        .slot-right {
            align-items: center;
            justify-content: center;
            text-align: center;
            gap: 4px;
            background: rgba(2, 6, 23, 0.42);
        }
        .metric-label {
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            color: #94a3b8;
        }
        .metric-value {
            font-size: 26px;
            font-weight: 900;
            color: #fde047;
            line-height: 1.05;
        }
        .event-banner {
            font-size: 22px;
            font-weight: 900;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #ffffff;
        }

        /* Preview-only backdrop & controls (never shown on live broadcast overlay) */
        body.is-preview {
            background: radial-gradient(circle at 50% 35%, #1e4d3a 0%, #0f2a20 55%, #07130f 100%) !important;
        }
        .preview-bar {
            position: fixed;
            top: 14px;
            left: 14px;
            z-index: 50;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 10px;
            background: rgba(15, 23, 42, 0.88);
            border: 1px solid rgba(255, 255, 255, 0.16);
            color: #e2e8f0;
            font-size: 12px;
            font-weight: 700;
            pointer-events: auto;
        }
        .preview-btn {
            cursor: pointer;
            border: 1px solid rgba(255, 255, 255, 0.2);
            background: rgba(255, 255, 255, 0.08);
            color: #f8fafc;
            border-radius: 6px;
            padding: 4px 10px;
            font-size: 12px;
            font-weight: 700;
        }
        .preview-btn:hover { background: rgba(255, 255, 255, 0.18); }
        .preview-btn.is-active {
            background: #10b981;
            border-color: #34d399;
            color: #022c22;
        }
        .preview-sep {
            width: 1px;
            height: 18px;
            background: rgba(255, 255, 255, 0.2);
            margin: 0 2px;
        }

        /* Theme: ipl-gold (Deep Navy + Royal Gold) */
        [data-theme="ipl-gold"] .watermark,
        [data-theme="ipl-gold"] .ticker {
            background: rgba(10, 22, 51, 0.94);
            border-color: rgba(251, 191, 36, 0.35);
        }
        [data-theme="ipl-gold"] .watermark-dot { background: #fbbf24; }
        [data-theme="ipl-gold"] .slot { border-right-color: rgba(251, 191, 36, 0.18); }
        [data-theme="ipl-gold"] .slot-score {
            background: linear-gradient(135deg, #1d3a8a 0%, #0f2557 100%);
        }
        [data-theme="ipl-gold"] .team-code,
        [data-theme="ipl-gold"] .score-overs { color: #fde68a; }
        [data-theme="ipl-gold"] .metric-value,
        [data-theme="ipl-gold"] .batter-stat { color: #fbbf24; }

        /* Theme: crimson (Carbon Black + Broadcast Red) */
        [data-theme="crimson"] .watermark,
        [data-theme="crimson"] .ticker {
            background: rgba(17, 17, 19, 0.94);
            border-color: rgba(248, 113, 113, 0.28);
        }
        [data-theme="crimson"] .watermark-dot { background: #ef4444; }
        [data-theme="crimson"] .slot-score {
            background: linear-gradient(135deg, #b91c1c 0%, #7f1d1d 100%);
        }
        [data-theme="crimson"] .team-code,
        [data-theme="crimson"] .score-overs { color: #fecaca; }
        [data-theme="crimson"] .score-sub { color: #fee2e2; }

        /* Theme: ocean (Midnight Blue + Electric Cyan) */
        [data-theme="ocean"] .watermark,
        [data-theme="ocean"] .ticker {
            background: rgba(6, 32, 56, 0.93);
            border-color: rgba(56, 189, 248, 0.30);
        }
        [data-theme="ocean"] .watermark-dot { background: #38bdf8; }
        [data-theme="ocean"] .slot-score {
            background: linear-gradient(135deg, #0369a1 0%, #075985 100%);
        }
        [data-theme="ocean"] .team-code,
        [data-theme="ocean"] .score-overs { color: #bae6fd; }
        [data-theme="ocean"] .metric-value,
        [data-theme="ocean"] .batter-stat { color: #7dd3fc; }

        /* Theme: light (Daylight White Glass) */
        [data-theme="light"] .watermark,
        [data-theme="light"] .ticker {
            background: rgba(248, 250, 252, 0.95);
            border-color: rgba(15, 23, 42, 0.16);
            color: #0f172a;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.28);
        }
        [data-theme="light"] .slot { border-right-color: rgba(15, 23, 42, 0.12); }
        [data-theme="light"] .slot-stage,
        [data-theme="light"] .slot-right { background: rgba(226, 232, 240, 0.55); }
        [data-theme="light"] .stage-label { color: #334155; }
        [data-theme="light"] .status-pill {
            background: rgba(220, 38, 38, 0.12);
            border-color: rgba(220, 38, 38, 0.4);
            color: #b91c1c;
        }
        [data-theme="light"] .batter-row { color: #334155; }
        [data-theme="light"] .batter-row.is-striker { color: #0f172a; }
        [data-theme="light"] .batter-stat { color: #b45309; }
        [data-theme="light"] .bowler-line { color: #0f172a; }
        [data-theme="light"] .bowler-fig { color: #1d4ed8; }
        [data-theme="light"] .metric-label { color: #475569; }
        [data-theme="light"] .metric-value { color: #047857; }
        [data-theme="light"] .ball-pill {
            background: rgba(15, 23, 42, 0.08);
            border-color: rgba(15, 23, 42, 0.16);
            color: #0f172a;
        }
        [data-theme="light"] .ball-pill.is-four,
        [data-theme="light"] .ball-pill.is-six,
        [data-theme="light"] .ball-pill.is-wicket,
        [data-theme="light"] .ball-pill.is-extra { color: #ffffff; }
    </style>
</head>
<body class="{{ ($preview ?? false) ? 'is-preview' : '' }}">
    <div
        class="viewport"
        x-data="{
            s: @js($snapshot),
            theme: @js($theme ?? 'daylight'),
            etag: @js('"v' . ($snapshot['version'] ?? 1) . '"'),
            pollUrl: @js($dataUrl),
            hidden: false,
            timer: null,
            flashType: null,
            flashTimer: null,
            scale: 1,
            init() {
                this.updateScale();
                window.addEventListener('resize', () => this.updateScale());
                if (this.pollUrl) {
                    this.timer = setInterval(() => this.refresh(), 2000);
                }
            },
            updateScale() {
                const sx = window.innerWidth / 1920;
                const sy = window.innerHeight / 1080;
                this.scale = Math.min(sx, sy);
            },
            async refresh() {
                if (this.hidden) return;
                try {
                    const res = await fetch(this.pollUrl, {
                        headers: { 'If-None-Match': this.etag, 'Accept': 'application/json' },
                        cache: 'no-store'
                    });
                    if (res.status === 403 || res.status === 404) {
                        this.stopAndHide();
                        return;
                    }
                    if (res.status === 304) return;
                    if (!res.ok) return;
                    const newEtag = res.headers.get('ETag');
                    const data = await res.json();
                    if (data && data.version !== this.s.version) {
                        const prevCount = (this.s.last_six_balls || []).length;
                        const prevLast = (this.s.last_six_balls || [])[prevCount - 1];
                        const nextBalls = data.last_six_balls || [];
                        const nextLast = nextBalls[nextBalls.length - 1];

                        this.s = data;
                        if (newEtag) this.etag = newEtag;

                        if (nextLast && (nextLast !== prevLast || data.version > 0)) {
                            this.triggerFlash(String(nextLast));
                        }
                    }
                } catch (e) {}
            },
            stopAndHide() {
                this.hidden = true;
                if (this.timer) {
                    clearInterval(this.timer);
                    this.timer = null;
                }
            },
            triggerFlash(ball) {
                if (this.flashTimer) clearTimeout(this.flashTimer);
                if (ball === 'W') {
                    this.flashType = 'wicket';
                } else if (ball === '6') {
                    this.flashType = 'six';
                } else if (ball === '4') {
                    this.flashType = 'four';
                } else {
                    this.flashType = null;
                    return;
                }
                this.flashTimer = setTimeout(() => { this.flashType = null; }, 2200);
            },
            teamCode(name, shortName) {
                if (shortName && String(shortName).trim()) {
                    return String(shortName).trim().slice(0, 4).toUpperCase();
                }
                if (!name) return 'TBD';
                const parts = String(name).trim().split(/\s+/);
                if (parts.length === 1) return parts[0].slice(0, 4).toUpperCase();
                return parts.map(p => p[0]).join('').slice(0, 4).toUpperCase();
            },
            formatPlayerName(name, fallback) {
                if (!name || !String(name).trim()) return fallback || '';
                const titled = String(name).trim().replace(/\S+/g, w => w.charAt(0).toUpperCase() + w.slice(1).toLowerCase());
                if (titled.length > 15) {
                    return titled.slice(0, 15).trimEnd() + '.';
                }
                return titled;
            },
            stageLabel() {
                if (this.s.stage_label) return this.s.stage_label;
                if (this.s.tournament_name) return this.s.tournament_name;
                return 'LOCAL MATCH';
            },
            isLive() {
                return String(this.s.status || '').toLowerCase() === 'live';
            },
            isBreak() {
                const st = String(this.s.status || '').toLowerCase();
                const tx = String(this.s.status_text || '').toUpperCase();
                return st === 'innings_break' || tx.includes('BREAK') || tx.includes('RAIN') || tx.includes('DELAY');
            },
            isCompleted() {
                const st = String(this.s.status || '').toLowerCase();
                return st === 'completed' || st === 'cancelled' || st === 'pending_confirmation';
            },
            statusLabel() {
                if (this.s.status_text) return this.s.status_text;
                if (this.isLive()) return 'LIVE';
                return String(this.s.status || 'LIVE').replaceAll('_', ' ').toUpperCase();
            },
            chaseSummary() {
                if (this.s.target !== null && this.s.target !== undefined) {
                    const maxBalls = (parseInt(this.s.max_overs || 20, 10)) * 6;
                    const parts = String(this.s.overs || '0.0').split('.');
                    const used = (parseInt(parts[0] || 0, 10) * 6) + parseInt(parts[1] || 0, 10);
                    const left = Math.max(0, maxBalls - used);
                    const need = Math.max(0, parseInt(this.s.target, 10) - parseInt(this.s.score || 0, 10));
                    if (need === 0) return `Target ${this.s.target} · Won`;
                    return `Target ${this.s.target} · Need ${need} off ${left}`;
                }
                return `vs ${this.teamCode(this.s.bowling_team, this.s.bowling_team_short)}`;
            },
            ballClass(b) {
                const v = String(b || '').toUpperCase();
                if (v === 'W') return 'is-wicket';
                if (v === '6') return 'is-six';
                if (v === '4') return 'is-four';
                if (v.includes('WD') || v.includes('NB')) return 'is-extra';
                return '';
            },
            flashBanner() {
                if (this.flashType === 'wicket') return 'WICKET!';
                if (this.flashType === 'six') return 'SIX!';
                if (this.flashType === 'four') return 'FOUR!';
                return null;
            }
        }"
        :style="`--cw-scale: ${scale}`"
        :data-theme="theme"
    >
        @if ($preview ?? false)
            <div class="preview-bar">
                <span style="opacity:.8;">THEME:</span>
                @foreach (\App\Http\Controllers\LocalMatchOverlayController::THEMES as $themeKey => $themeLabel)
                    <button type="button" class="preview-btn" :class="{ 'is-active': theme === '{{ $themeKey }}' }" @click="theme = '{{ $themeKey }}'">{{ $themeLabel }}</button>
                @endforeach
                <span class="preview-sep"></span>
                <button type="button" class="preview-btn" @click="triggerFlash('4')">Flash 4</button>
                <button type="button" class="preview-btn" @click="triggerFlash('6')">Flash 6</button>
                <button type="button" class="preview-btn" @click="triggerFlash('W')">Flash W</button>
                <button type="button" class="preview-btn" @click="s.status='live'; s.status_text='LIVE'">Live</button>
                <button type="button" class="preview-btn" @click="s.status='innings_break'; s.status_text='INNINGS BREAK'">Break</button>
                <button type="button" class="preview-btn" @click="s.status='completed'; s.status_text='COMPLETED'; s.result_text='CKSW won by 12 runs'">Done</button>
            </div>
        @endif
        <div class="stage" x-show="!hidden" x-cloak>
            {{-- Slot E (positioned above right edge of ticker): cricwire watermark badge (x: 1596–1856, y: 840–876) --}}
            <div class="watermark">
                <span class="watermark-dot"></span>
                <span>cricwire</span>
            </div>

            {{-- Primary Broadcast Ticker: 1792x120px at y: 880–1000 --}}
            <div
                class="ticker"
                :class="{
                    'flash-four': flashType === 'four',
                    'flash-six': flashType === 'six',
                    'flash-wicket': flashType === 'wicket'
                }"
            >
                {{-- Slot A: Stage & Status Pill --}}
                <div class="slot slot-stage">
                    <div class="stage-label" x-text="stageLabel()"></div>
                    <div
                        class="status-pill"
                        :class="{ 'is-break': isBreak(), 'is-done': isCompleted() }"
                    >
                        <span class="live-dot" x-show="isLive()"></span>
                        <span x-text="statusLabel()"></span>
                    </div>
                </div>

                {{-- Slot B: Team & Score Block --}}
                <div class="slot slot-score">
                    <div class="score-top">
                        <span class="team-code" x-text="teamCode(s.batting_team, s.batting_team_short)"></span>
                        <span class="num">
                            <span class="score-main" x-text="`${s.score}/${s.wickets}`"></span>
                            <span class="score-overs" x-text="`(${s.overs})`"></span>
                        </span>
                    </div>
                    <div class="score-sub">
                        <span class="num" x-text="chaseSummary()"></span>
                        <span class="num" x-text="`CRR ${s.crr}`"></span>
                    </div>
                </div>

                {{-- Slot C: Active Batters --}}
                <div class="slot slot-batters">
                    <template x-if="!isCompleted()">
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <div class="batter-row is-striker">
                                <span class="batter-name" x-text="s.striker ? `${formatPlayerName(s.striker)}*` : 'Striker TBA'"></span>
                                <span class="batter-stat num" x-show="s.striker_runs !== undefined && s.striker_runs !== null" x-text="`${s.striker_runs} (${s.striker_balls ?? 0})`"></span>
                            </div>
                            <div class="batter-row">
                                <span class="batter-name" x-text="formatPlayerName(s.non_striker, 'Non-Striker TBA')"></span>
                                <span class="batter-stat num" x-show="s.non_striker_runs !== undefined && s.non_striker_runs !== null" x-text="`${s.non_striker_runs} (${s.non_striker_balls ?? 0})`"></span>
                            </div>
                        </div>
                    </template>
                    <template x-if="isCompleted()">
                        <div style="display:flex;flex-direction:column;gap:4px;">
                            <span class="metric-label">Result</span>
                            <span style="font-size:18px;font-weight:800;color:#ffffff;" x-text="s.result_text || statusLabel()"></span>
                        </div>
                    </template>
                </div>

                {{-- Slot D: Bowler & Last 6 Deliveries --}}
                <div class="slot slot-bowler">
                    <div class="bowler-line">
                        <span class="bowler-name" x-text="formatPlayerName(s.bowler, 'Bowler TBA')"></span>
                        <span class="bowler-fig num" x-show="s.bowler_figures" x-text="s.bowler_figures"></span>
                    </div>
                    <div class="balls-strip">
                        <template x-for="(b, idx) in (s.last_six_balls || [])" :key="idx">
                            <span class="ball-pill num" :class="ballClass(b)" x-text="b"></span>
                        </template>
                    </div>
                </div>

                {{-- Slot E (inline right): Event Flash or RRR / CRR --}}
                <div class="slot slot-right">
                    <template x-if="flashBanner()">
                        <div class="event-banner" x-text="flashBanner()"></div>
                    </template>
                    <template x-if="!flashBanner() && s.rrr !== null && s.rrr !== undefined">
                        <div>
                            <div class="metric-label">RRR</div>
                            <div class="metric-value num" x-text="s.rrr"></div>
                        </div>
                    </template>
                    <template x-if="!flashBanner() && (s.rrr === null || s.rrr === undefined)">
                        <div>
                            <div class="metric-label">CRR</div>
                            <div class="metric-value num" x-text="s.crr"></div>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
