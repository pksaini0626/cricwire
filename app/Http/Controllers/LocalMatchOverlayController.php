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
    public function show(Request $request, LocalMatch $match, OverlaySnapshotPublisher $publisher): View
    {
        $token = $request->query('token');
        abort_unless($publisher->validateToken($match, is_string($token) ? $token : null), 403, 'Invalid or revoked overlay token.');

        $snapshot = $publisher->getSnapshot($match);
        $dataUrl = route('overlay.match.data', ['match' => $match->id, 'token' => $token]);

        return view('overlays.match-ticker', [
            'snapshot' => $snapshot,
            'dataUrl' => $dataUrl,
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
}
