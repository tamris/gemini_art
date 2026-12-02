<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WhatsNewController extends Controller
{
    /**
     * Record that the authenticated user has seen the current application version.
     */
    public function acknowledge(Request $request): JsonResponse
    {
        $user = $request->user();
        $currentVersion = (string) config('changelog.version', '1.0.0');

        if ($user && $user->last_seen_version !== $currentVersion) {
            $user->forceFill(['last_seen_version' => $currentVersion])->save();
        }

        return response()->json([
            'success' => true,
            'version' => $currentVersion,
        ]);
    }
}
