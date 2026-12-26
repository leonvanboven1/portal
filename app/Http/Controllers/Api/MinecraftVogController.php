<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Plugin\VogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Tells the plugin the outcome of a VOG that an agent requests in-game with /boek krijg vog. */
class MinecraftVogController extends Controller
{
    public function __invoke(Request $request, VogService $vogs): JsonResponse
    {
        $validated = $request->validate(['minecraft_uuid' => 'required|uuid']);

        $outcome = $vogs->decide($validated['minecraft_uuid']);

        if ($outcome === null) {
            return response()->json([
                'success' => false,
                'message' => 'The plugin did not return the criminal records.',
                'error_code' => 'records_unavailable',
            ], 503);
        }

        return response()->json(['success' => true] + $outcome);
    }
}
