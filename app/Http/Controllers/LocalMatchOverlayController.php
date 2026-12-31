<?php

namespace App\Http\Controllers;

use App\Models\LocalMatch;
use App\Services\OverlaySnapshotPublisher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LocalMatchOverlayController extends Controller
{
    /** @var array<string, string> */
    public const THEMES = [
        'daylight' => 'Emerald Dark',
        'ipl-gold' => 'Royal Gold',
        'crimson' => 'Crimson Pro',
        'ocean' => 'Ocean Blue',
        'light' => 'Daylight White',
    ];

    private function resolveTheme(Request $request): string
    {
        $theme = (string) $request->query('theme', 'daylight');
        return array_key_exists($theme, self::THEMES) ? $theme : 'daylight';
    }

    public function show(Request $request, LocalMatch $match, OverlaySnapshotPublisher $publisher): View
    {
        $token = $request->query('token');
        abort_unless($publisher->validateToken($match, is_string($token) ? $token : null), 403, 'Invalid or revoked overlay token.');

        $snapshot = $publisher->getSnapshot($match);
        $dataUrl = route('overlay.match.data', ['match' => $match->id, 'token' => $token]);

        return view('overlays.match-ticker', [
            'snapshot' => $snapshot,
            'dataUrl' => $dataUrl,
            'theme' => $this->resolveTheme($request),
        ]);
    }

    public function data(Request $request, LocalMatch $match, OverlaySnapshotPublisher $publisher): JsonResponse|Response
    {
        $token = $request->query('token');
        if (! $publisher->validateToken($match, is_string($token) ? $token : null)) {
            return response()->json(['error' => 'Invalid or revoked overlay token.'], 403);
        }

        $snapshot = $publisher->getSnapshot($match);
        $etag = '"v' . ($snapshot['version'] ?? 1) . '"';

        if ($request->headers->get('If-None-Match') === $etag) {
            return response('', 304)->header('ETag', $etag);
        }

        return response()
            ->json($snapshot)
            ->header('ETag', $etag)
            ->header('Cache-Control', 'no-cache, must-revalidate');
    }

    public function preview(Request $request): Response
    {
        $snapshot = [
            'version' => 1,
            'match_id' => 0,
            'status' => 'live',
            'status_text' => 'LIVE',
            'stage_label' => 'FINAL',
            'result_text' => null,
            'tournament_name' => 'Cricwire Premier League',
            'team_a' => 'Chennai Ke Superstars Winners',
            'team_b' => 'Delhi Titans',
            'team_a_short' => 'CKSW',
            'team_b_short' => 'DTTN',
            'innings_number' => 2,
            'batting_team' => 'Chennai Ke Superstars Winners',
            'bowling_team' => 'Delhi Titans',
            'batting_team_short' => 'CKSW',
            'bowling_team_short' => 'DTTN',
            'score' => 148,
            'wickets' => 4,
            'overs' => '16.2',
            'max_overs' => 20,
            'target' => 182,
            'crr' => '9.06',
            'rrr' => '9.27',
            'striker' => 'rohit sharma',
            'striker_runs' => 54,
            'striker_balls' => 31,
            'non_striker' => 'suryakumar yadav',
            'non_striker_runs' => 28,
            'non_striker_balls' => 17,
            'bowler' => 'jasprit bumrah',
            'bowler_figures' => '2/26 (3.2)',
            'last_six_balls' => ['1', '4', '0', '6', 'W', '2'],
            'updated_at' => now()->toIso8601String(),
        ];

        return response()
            ->view('overlays.match-ticker', [
                'snapshot' => $snapshot,
                'dataUrl' => null,
                'preview' => true,
                'theme' => $this->resolveTheme($request),
            ])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
