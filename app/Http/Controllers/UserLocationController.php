<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserLocationController extends Controller
{
    /** Store the signed-in user's browser location for travel estimates. */
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        $request->user()->forceFill([
            'latitude' => round((float) $data['latitude'], 6),
            'longitude' => round((float) $data['longitude'], 6),
            'location_accuracy' => isset($data['accuracy']) ? round((float) $data['accuracy'], 2) : null,
            'location_updated_at' => now(),
        ])->save();

        return response()->json(['ok' => true]);
    }
}
