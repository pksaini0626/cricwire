<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | CricWire</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; }
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            -webkit-font-smoothing: antialiased;
        }
        a { color: inherit; }
        .cw-header {
            border-bottom: 1px solid #e2e8f0;
            background: #ffffff;
        }
        .cw-header-inner {
            max-width: 960px;
            margin: 0 auto;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .cw-logo img { display: block; height: 30px; width: auto; }
        .cw-header-link {
            font-size: 14px;
            font-weight: 600;
            color: #334155;
            text-decoration: none;
        }
        .cw-header-link:hover { color: #0f172a; }
        .cw-main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        .cw-card {
            width: 100%;
            max-width: 520px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 12px 32px -12px rgba(15, 23, 42, .12);
            padding: 32px 28px;
            text-align: center;
        }
        .cw-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 5px 12px;
            border-radius: 999px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #047857;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .08em;
            text-transform: uppercase;
        }
        .cw-code {
            margin: 18px 0 6px;
            font-size: 56px;
            line-height: 1;
            font-weight: 800;
            letter-spacing: -.03em;
            color: #1e293b;
        }
        .cw-heading {
            margin: 0 0 10px;
            font-size: 22px;
            line-height: 1.3;
            font-weight: 700;
            color: #0f172a;
        }
        .cw-message {
            margin: 0 auto 24px;
            max-width: 420px;
            font-size: 15px;
            line-height: 1.6;
            color: #475569;
        }
        .cw-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 10px;
            margin-bottom: 24px;
        }
        .cw-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            padding: 0 18px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            border: 1px solid transparent;
            cursor: pointer;
            transition: background-color .15s ease, border-color .15s ease, box-shadow .15s ease;
        }
        .cw-btn-primary {
            background: #1e293b;
            color: #ffffff;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .15);
        }
        .cw-btn-primary:hover { background: #334155; }
        .cw-btn-secondary {
            background: #ffffff;
            color: #1e293b;
            border-color: #cbd5e1;
        }
        .cw-btn-secondary:hover { background: #f1f5f9; border-color: #94a3b8; }
        .cw-btn svg { width: 16px; height: 16px; flex: none; }
        .cw-links {
            border-top: 1px solid #e2e8f0;
            padding-top: 18px;
        }
        .cw-links-label {
            margin: 0 0 10px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .06em;
            text-transform: uppercase;
            color: #64748b;
        }
        .cw-links-list {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .cw-links-list a {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            font-size: 13px;
            font-weight: 500;
            color: #334155;
            text-decoration: none;
        }
        .cw-links-list a:hover { background: #f1f5f9; border-color: #cbd5e1; color: #0f172a; }
        .cw-footer {
            padding: 18px 20px 24px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
        }
        @media (max-width: 480px) {
            .cw-card { padding: 26px 20px; }
            .cw-code { font-size: 46px; }
            .cw-heading { font-size: 20px; }
            .cw-actions { flex-direction: column; }
            .cw-btn { width: 100%; }
        }
    </style>
</head>
<body>
    <header class="cw-header">
        <div class="cw-header-inner">
            <a class="cw-logo" href="{{ url('/') }}" aria-label="CricWire home">
                <picture>
                    <source srcset="{{ asset('images/cricwire-logo-v2.webp') }}" type="image/webp">
                    <img src="{{ asset('images/cricwire-logo-v2.png') }}" alt="CricWire" width="128" height="30">
                </picture>
            </a>
            <a class="cw-header-link" href="{{ url('/live-scores') }}">Live Scores</a>
        </div>
    </header>

    <main class="cw-main">
        <div class="cw-card">
            <span class="cw-badge">@yield('badge')</span>
            <div class="cw-code">@yield('code')</div>
            <h1 class="cw-heading">@yield('heading')</h1>
            <p class="cw-message">@yield('message')</p>

            <div class="cw-actions">
                @yield('actions')
            </div>

            <div class="cw-links">
                <p class="cw-links-label">Explore CricWire</p>
                <ul class="cw-links-list">
                    <li><a href="{{ url('/live-scores') }}">Live Scores</a></li>
                    <li><a href="{{ url('/cricket-schedule') }}">Schedule</a></li>
                    <li><a href="{{ url('/cricket-rankings') }}">Rankings</a></li>
                    <li><a href="{{ url('/cricket-news') }}">Cricket News</a></li>
                    <li><a href="{{ url('/local-cricket') }}">Local Cricket</a></li>
                    <li><a href="{{ url('/games') }}">Games</a></li>
                </ul>
            </div>
        </div>
    </main>

    <footer class="cw-footer">
        &copy; {{ date('Y') }} CricWire. Live cricket scores, news and local matches.
    </footer>
</body>
</html>
