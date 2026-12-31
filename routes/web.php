<?php

use App\Helpers\CricketSlugHelper;
use App\Http\Controllers\AdRedirectController;
use App\Http\Controllers\Auth\SocialiteController;
use App\Http\Controllers\SitemapController;
use App\Services\Cricket\CricketUrlService;
use App\Services\Cricket\RapidApiCricketService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Home & Live Scores
Route::get('/', App\Livewire\Pages\HomeLiveScores::class)->name('home');
Route::get('/live-scores', App\Livewire\Pages\HomeLiveScores::class);
Route::get('/img/opt', \App\Http\Controllers\ImageOptimizeController::class)->name('img.opt');

Route::get('/dev/styleguide', function () {
    abort_unless(app()->environment('local') || (auth()->check() && (auth()->user()->is_admin ?? false)), 404);
    return view('dev.styleguide');
})->name('dev.styleguide');

// Match Detail Views - Primary SEO Industry-Standard URL Structure
Route::get('/match-detail/{seriesSlug}/{tab}/{matchSlug}', App\Livewire\Pages\MatchDetail::class)
    ->where('tab', 'live-line|commentary|scorecard|squad|highlights|odds|info|pointstable')
    ->name('match.detail');

// Match Detail Views - Backward Compatibility & Redirect Route
Route::get('/live-cricket-score/{matchId}/{tab?}', function (string $matchId, ?string $tab = 'live-line', RapidApiCricketService $cricketService = null) {
    $cleanTab = CricketUrlService::normalizeTab($tab);
    $resolvedId = CricketSlugHelper::extractMatchId($matchId) ?? CricketUrlService::resolveMatchId($matchId) ?? $matchId;

    // Check home matches cache or detail to build rich dynamic slug
    $matchedItem = null;
    if ($cricketService) {
        $homeData = $cricketService->getHomeMatches();
        $matchesList = $homeData['data'] ?? $homeData['matches'] ?? [];
        foreach ($matchesList as $m) {
            $id = $m['match_id'] ?? $m['id'] ?? null;
            if ((string) $id === (string) $resolvedId) {
                $matchedItem = $m;
                break;
            }
        }
    }

    if ($matchedItem) {
        $seriesSlug = CricketSlugHelper::makeSeriesSlug($matchedItem);
        $matchSlug = CricketSlugHelper::makeMatchSlug($matchedItem, $resolvedId);
    } else {
        $seriesSlug = 'cricket-tournament';
        $matchSlug = "match-{$resolvedId}";
    }

    // Redirect to clean dynamic SEO URL format with 301 Permanent Redirect
    return redirect()->to(
        route('match.detail', [
            'seriesSlug' => $seriesSlug,
            'tab' => $cleanTab,
            'matchSlug' => $matchSlug,
        ]),
        301
    );
})->name('match.detail.legacy');

// Tournament Schedules, Series Hub & Tables
Route::get('/cricket-schedule/{status?}/{category?}', App\Livewire\Pages\SchedulePage::class)->name('schedule');

Route::get('/cricket-series', \App\Livewire\Pages\SeriesListPage::class)
    ->name('series.index');

Route::get('/cricket-series/{seriesSlug}/{tab?}', \App\Livewire\Pages\SeriesDetailPage::class)
    ->where('tab', 'matches|points-table|news|squads')
    ->name('series.detail');

Route::get('/cricket-rankings/{category?}/{format?}', App\Livewire\Pages\RankingsPage::class)
    ->whereIn('category', ['batting', 'bowling', 'allrounder', 'teams'])
    ->whereIn('format', ['t20', 'odi', 'test'])
    ->name('rankings');

Route::get('/cricket-rankings/{gender}', fn () => redirect()->route('rankings', [], 301))
    ->whereIn('gender', ['men', 'women'])
    ->name('rankings.legacy');

// Editorial & Fan Engagement
Route::get('/cricket-news', App\Livewire\Pages\NewsIndex::class)->name('news.index');
Route::get('/cricket-news/{article:slug}', App\Livewire\Pages\NewsShow::class)->name('news.show');
Route::get('/write-for-us', \App\Livewire\Pages\WriteForUsPage::class)->name('guest-post.create');
Route::get('/polls', App\Livewire\Pages\PollsPage::class)->name('polls');

// Games Hub & Captain vs Captain Squad Battles
Route::get('/games', App\Livewire\Pages\GamesHub::class)->name('games.index');
Route::get('/games/toss-prediction', App\Livewire\Pages\TossPredictionPage::class)->name('games.toss');
Route::get('/games/captain-battle', App\Livewire\Pages\CaptainBattlePage::class)->name('games.captain-battle');
Route::get('/games/battle/{slug}', App\Livewire\Pages\BattleRoom::class)->name('games.battle.show');

// User Settings & More Hub (Formerly Profile)
Route::get('/more', App\Livewire\Pages\MorePage::class)->name('more');
Route::get('/profile', fn () => redirect()->route('more', [], 301))->name('profile');

// Local Cricket Landing & Report
Route::get('/local-cricket', App\Livewire\Pages\LocalCricketLanding::class)
    ->name('local-cricket.landing');
Route::view('/organise-tournaments-free', 'pages.organise-tournaments-free')
    ->name('organise-tournaments-free');
Route::get('/local-cricket/quick-create/{type}', function (string $type) {
    $map = [
        'match' => route('local-cricket.matches.create', [], false),
        'team' => route('local-cricket.teams.create', [], false),
        'tournament' => route('local-cricket.tournaments.create', [], false),
    ];

    abort_unless(array_key_exists($type, $map), 404);

    $targetPath = $map[$type];

    if (auth()->check()) {
        $user = auth()->user();
        if (method_exists($user, 'isLocalBlocked') && $user->isLocalBlocked()) {
            session()->forget('local_cricket_intended_url');
            return redirect()->route('local-cricket.landing')
                ->with('error', $user->localBlockedMessage());
        }

        return redirect()->to($targetPath);
    }

    session(['local_cricket_intended_url' => $targetPath]);

    return redirect()->route('google.redirect');
})->name('local-cricket.quick-create');

Route::get('/local-cricket/intent/{intent}', function (string $intent) {
    $map = [
        'join_team' => route('local-cricket.teams.index'),
        'create_team' => route('local-cricket.teams.create'),
        'create_tournament' => route('local-cricket.tournaments.create'),
        'join_tournament' => route('local-cricket.tournaments.index'),
    ];
    $targetUrl = $map[$intent] ?? route('local-cricket.landing');
    session(['local_cricket_intended_url' => $targetUrl]);

    if (auth()->check()) {
        $user = auth()->user();
        $roles = \App\Models\LocalUserRole::where('user_id', $user->id)->pluck('role')->all();
        $hasOrganizer = in_array(\App\Models\LocalUserRole::ROLE_ORGANIZER, $roles, true) || in_array(\App\Models\LocalUserRole::ROLE_CREATOR, $roles, true);
        $hasScorer = in_array(\App\Models\LocalUserRole::ROLE_SCORER, $roles, true);
        $intentGroup = str_starts_with($intent, 'score') || str_contains($intent, 'scor')
            ? 'scorer'
            : ((str_starts_with($intent, 'organi') || str_contains($intent, 'tournament') || str_starts_with($intent, 'create_match')) ? 'organizer' : 'player');
        $profileComplete = ! empty($user->state) && ! empty($user->city) && ! empty($user->playing_role);

        if ($intentGroup === 'scorer') {
            if (! $hasScorer && ! $hasOrganizer && ! $profileComplete) {
                return redirect()->route('more', ['tab' => 'cricket-profile', 'next' => $targetUrl]);
            }
        } elseif ($intentGroup === 'organizer') {
            if (! $hasOrganizer && ! $profileComplete) {
                return redirect()->route('more', ['tab' => 'cricket-profile', 'next' => $targetUrl]);
            }
        } elseif (! $hasOrganizer && ! $hasScorer && ! $profileComplete) {
            return redirect()->route('more', ['tab' => 'cricket-profile', 'next' => $targetUrl]);
        }

        session()->forget('local_cricket_intended_url');
        return redirect()->to($targetUrl);
    }

    return redirect()->route('google.redirect', ['intended' => $targetUrl]);
})->name('local-cricket.intent');
Route::get('/local-cricket/organise', App\Livewire\Pages\LocalOrganiseMatch::class)
    ->name('local-cricket.organise');
Route::get('/local-cricket/report', App\Livewire\Pages\LocalCricketReportPage::class)
    ->name('local-cricket.report');

// Old Dashboard URL -> Redirect to single /local-cricket route (302 during testing)
Route::get('/local-cricket/dashboard', function (\Illuminate\Http\Request $request) {
    $query = $request->getQueryString();
    $target = route('local-cricket.landing') . ($query ? '?' . $query : '');
    return redirect()->to($target, 302);
})->name('local-cricket.dashboard');

// Public Players Directory & Profile
Route::get('/local-cricket/players', App\Livewire\Pages\LocalPlayerIndex::class)
    ->name('local-cricket.players.index');
Route::get('/local-cricket/player/{identifier}', App\Livewire\Pages\LocalPlayerShow::class)
    ->name('local-cricket.players.show');

Route::get('/local-cricket/teams', App\Livewire\Pages\LocalTeamIndex::class)
    ->middleware('auth')
    ->name('local-cricket.teams.index');
Route::get('/local-cricket/team/create', App\Livewire\Pages\LocalTeamCreate::class)
    ->middleware('auth')
    ->name('local-cricket.teams.create');
Route::get('/local-cricket/team/{slug}', App\Livewire\Pages\LocalTeamShow::class)
    ->name('local-cricket.teams.show');
// Need to add a new feature here if team is created by me so i can edit details of team if not then i can't edit
Route::get('/local-cricket/team/{slug}/edit', App\Livewire\Pages\LocalTeamEdit::class)
    ->middleware('auth')
    ->name('local-cricket.teams.edit');

// Team Challenges
Route::get('/local-cricket/challenges/my', App\Livewire\Pages\LocalMyChallenges::class)
    ->middleware('auth')
    ->name('local-cricket.challenges.my');
Route::get('/local-cricket/challenges/create', App\Livewire\Pages\LocalChallengeCreate::class)
    ->middleware('auth')
    ->name('local-cricket.challenges.create');
Route::get('/local-cricket/challenges/open', App\Livewire\Pages\LocalOpenChallenges::class)
    ->middleware('auth')
    ->name('local-cricket.challenges.open');
Route::get('/local-cricket/challenges/{challenge}', App\Livewire\Pages\LocalChallengeShow::class)
    ->name('local-cricket.challenges.show');

Route::get('/local-cricket/tournaments', App\Livewire\Pages\LocalTournamentIndex::class)
    ->name('local-cricket.tournaments.index');

Route::get('/local-cricket/my-tournaments', App\Livewire\Pages\LocalMyTournaments::class)
    ->middleware('auth')
    ->name('local-cricket.my-tournaments');

Route::get('/local-cricket/tournament/create', App\Livewire\Pages\LocalTournamentCreate::class)
    ->middleware('auth')
    ->name('local-cricket.tournaments.create');

Route::get('/local-cricket/tournament/{slug}/edit', App\Livewire\Pages\LocalTournamentCreate::class)
    ->middleware('auth')
    ->name('local-cricket.tournaments.edit');

Route::get('/local-cricket/tournament/{slug}/manage', App\Livewire\Pages\LocalTournamentManage::class)
    ->middleware('auth')
    ->name('local-cricket.tournaments.manage');

Route::get('/local-cricket/tournament/{slug}/invite-teams', App\Livewire\Pages\LocalTournamentInviteTeams::class)
    ->middleware('auth')
    ->name('local-cricket.tournaments.invite-teams');

Route::get('/local-cricket/tournament/{slug}', App\Livewire\Pages\LocalTournamentShow::class)
    ->name('local-cricket.tournaments.show');

Route::get('/local-cricket/organizer/dashboard', App\Livewire\Pages\LocalOrganizerDashboard::class)
    ->middleware('auth')
    ->name('local-cricket.organizer.dashboard');

Route::get('/local-cricket/organizer/create', App\Livewire\Pages\LocalOrganizerProfileForm::class)
    ->middleware('auth')
    ->name('local-cricket.organizer.create');

Route::get('/local-cricket/organizer/edit', App\Livewire\Pages\LocalOrganizerProfileForm::class)
    ->middleware('auth')
    ->name('local-cricket.organizer.edit');

Route::get('/local-cricket/organizer/{username}', App\Livewire\Pages\LocalOrganizerShow::class)
    ->name('local-cricket.organizer.show');

Route::get('/local-cricket/join-team/{token}', App\Livewire\Pages\LocalTeamJoin::class)
    ->middleware('auth')
    ->name('local-cricket.join-team');

Route::get('/claim/{token}', App\Livewire\Pages\LocalPlayerClaim::class)
    ->name('local-cricket.players.claim');

Route::get('/local-cricket/matches', App\Livewire\Pages\LocalMatchIndex::class)
    ->name('local-cricket.matches.index');

Route::get('/local-cricket/match/create', App\Livewire\Pages\LocalMatchCreate::class)
    ->middleware('auth')
    ->name('local-cricket.matches.create');

Route::get('/local-cricket/match/{id}', App\Livewire\Pages\LocalMatchShow::class)
    ->whereNumber('id')
    ->name('local-cricket.matches.show');
Route::get('/local-cricket/match/{match}/live-snapshot', [\App\Http\Controllers\LocalMatchLiveSnapshotController::class, 'show'])
    ->whereNumber('match')
    ->middleware('throttle:60,1')
    ->name('local-cricket.matches.live-snapshot');
Route::get('/local-match/{slugAndId}/{state}/{city}', App\Livewire\Pages\LocalMatchShow::class)
    ->name('local-match.public');
Route::get('/local-cricket/score/{match}', App\Livewire\Pages\LocalMatchScore::class)
    ->middleware('auth')
    ->name('local-cricket.matches.score');
Route::get('/local-cricket/scorer-invite/{token}', App\Livewire\Pages\LocalScorerInvite::class)
    ->middleware('auth')
    ->name('local-cricket.scorer-invite');

// Public Tokenized Broadcast Overlay (PRISM Live / OBS / YouTube)
Route::get('/overlay/matches/{match}', [\App\Http\Controllers\LocalMatchOverlayController::class, 'show'])
    ->name('overlay.match.show');
Route::get('/overlay/matches/{match}/data', [\App\Http\Controllers\LocalMatchOverlayController::class, 'data'])
    ->name('overlay.match.data');

// Temporary UI/UX testing preview for the Scorer Screen (noindex, nofollow). Comment out to disable.
Route::get('/local-cricket/scorer-preview', function () {
    return response()
        ->view('local-cricket.scorer-preview')
        ->header('X-Robots-Tag', 'noindex, nofollow');
})->name('local-cricket.scorer-preview');

// Legal & Informational Pages
Route::view('/privacy-policy', 'legal.privacy', ['title' => 'Privacy Policy & Disclaimers | Cricwire'])->name('privacy.policy');
Route::view('/terms-and-conditions', 'legal.terms', ['title' => 'Terms and Conditions | Cricwire'])->name('terms');
Route::view('/about-us', 'legal.about', ['title' => 'About Cricwire | Cricwire'])->name('about');
Route::view('/contact-us', 'legal.contact', ['title' => 'Contact Us | Cricwire'])->name('contact');
Route::view('/advertise-with-us', 'legal.advertise', ['title' => 'Advertise With Us | Cricwire'])->name('advertise');
// Backward compatibility route alias
Route::get('/privacy', fn () => redirect()->route('privacy.policy', [], 301))->name('privacy');

// OAuth Authentication & Session Logout
Route::get('/auth/google', [SocialiteController::class, 'redirect'])->name('auth.google');
Route::get('/auth/google/redirect', [SocialiteController::class, 'redirect'])->name('google.redirect');
Route::get('/auth/google/callback', [SocialiteController::class, 'callback'])->name('google.callback');
Route::match(['get', 'post'], '/logout', function () {
    if (Auth::check()) {
        Auth::logout();
    }
    request()->session()->invalidate();
    request()->session()->regenerateToken();

    return redirect('/')->with('status', 'Logged out successfully.');
})->withoutMiddleware([
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
    \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
])->name('logout');

// Monetization Gateway
Route::get('/go/{banner}', [AdRedirectController::class, 'trackAndRedirect'])->name('ad.redirect');

// Cricket Session & Fancy API
Route::get('/api/matches/{matchId}/sessions', [\App\Http\Controllers\Cricket\SessionController::class, 'show'])->name('match.sessions');

// Match Viewer Presence Heartbeat Ping
Route::post('/api/matches/{matchId}/ping', function (string|int $matchId, \Illuminate\Http\Request $request) {
    if (!$request->attributes->get('is_search_crawler') && !app()->bound('crawler_read_only_mode')) {
        $ts = now()->timestamp;
        \Illuminate\Support\Facades\Cache::put('active_site_visitor', $ts, 120);
        \Illuminate\Support\Facades\Cache::put("watching:match:{$matchId}", $ts, 45);
        \Illuminate\Support\Facades\Cache::put("cricket:watchers:match:{$matchId}", $ts, 45);
    }
    return response()
        ->json(['status' => true, 'match_id' => $matchId])
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
})->name('match.ping');

// Segregated Cricket Match API Endpoints
Route::get('/api/matches/live', [\App\Http\Controllers\Cricket\LiveMatchController::class, 'index'])->name('api.matches.live');
Route::get('/api/matches/live/{matchId}', [\App\Http\Controllers\Cricket\LiveMatchController::class, 'show'])->name('api.matches.live.show');
Route::get('/api/matches/upcoming', [\App\Http\Controllers\Cricket\UpcomingMatchController::class, 'index'])->name('api.matches.upcoming');
Route::get('/api/matches/finished', [\App\Http\Controllers\Cricket\FinishedMatchController::class, 'index'])->name('api.matches.finished');
Route::get('/api/matches/finished/{matchId}', [\App\Http\Controllers\Cricket\FinishedMatchController::class, 'show'])->name('api.matches.finished.show');

// Direct Fast Real-Time Live Cricket JSON Endpoints (Delegated to LiveMatchController)
Route::get('/api/live/home', [\App\Http\Controllers\Cricket\LiveMatchController::class, 'index'])->name('api.live.home');
Route::get('/api/live/match/{matchId}', [\App\Http\Controllers\Cricket\LiveMatchController::class, 'show'])->name('api.live.match');

// High-Speed Dynamic XML Sitemaps & Robots.txt
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemap-static.xml', [SitemapController::class, 'staticPages'])->name('sitemap.static');
Route::get('/sitemap-matches.xml', [SitemapController::class, 'matches'])->name('sitemap.matches');
Route::get('/sitemap-news.xml', [SitemapController::class, 'news'])->name('sitemap.news');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots.txt');

// Push Notifications & FCM Subscription API
Route::get('/firebase-messaging-sw.js', [\App\Http\Controllers\PushSubscriptionController::class, 'serviceWorker'])->name('firebase.sw');
Route::post('/api/push/subscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'subscribe'])->name('api.push.subscribe');
Route::post('/api/push/unsubscribe', [\App\Http\Controllers\PushSubscriptionController::class, 'unsubscribe'])->name('api.push.unsubscribe');
Route::get('/api/notifications/latest', [\App\Http\Controllers\PushSubscriptionController::class, 'latest'])->name('api.notifications.latest');
Route::post('/api/notifications/mark-read', [\App\Http\Controllers\PushSubscriptionController::class, 'markRead'])->name('api.notifications.mark-read');
Route::get('/api/firebase/config', [\App\Http\Controllers\PushSubscriptionController::class, 'firebaseConfig'])->name('api.firebase.config');


Route::get('/api/finished-match/{matchId}', [\App\Http\Controllers\Cricket\CompletedMatchController::class, 'showJson'])->name('api.finished-match.show');

Route::post('/analytics/click', [\App\Http\Controllers\AnalyticsController::class, 'trackClick'])->name('analytics.click');
Route::get('/analytics/summary', [\App\Http\Controllers\AnalyticsController::class, 'summary'])->name('analytics.summary');

// Header Location Selector (State & District using seeded tables + IP detection)
Route::get('/api/location/cities/{stateId}', function (int $stateId) {
    $cities = \App\Models\City::cachedForState($stateId)->map(fn ($c) => [
        'id' => $c->id,
        'name' => $c->name,
    ])->values();
    return response()->json($cities);
})->name('api.location.cities');

Route::post('/location/set', function (\Illuminate\Http\Request $request, \App\Services\LocalCricketLocationService $locService) {
    $stateId = $request->integer('state_id') ?: null;
    $cityId = $request->integer('city_id') ?: null;
    if ($stateId || $cityId) {
        $locService->saveManualLocation($stateId, $cityId);
    } else {
        $locService->clearManualLocation();
    }
    return back();
})->name('location.set');

Route::post('/location/reset', function (\App\Services\LocalCricketLocationService $locService) {
    $locService->clearManualLocation();
    return back();
})->name('location.reset');
