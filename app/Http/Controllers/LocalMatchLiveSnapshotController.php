<?php

namespace App\Http\Controllers;

use App\Models\LocalMatch;
use App\Services\LocalMatchLiveSnapshotService;
use Illuminate\Http\JsonResponse;

class LocalMatchLiveSnapshotController extends Controller
{
    public function show(int $match, LocalMatchLiveSnapshotService $service): JsonResponse
    {
        $localMatch = LocalMatch::with(['teamA', 'teamB', 'tournament'])->findOrFail($match);
        $snapshot = $service->getSnapshot($localMatch);

        return response()->json($snapshot);
    }
}
