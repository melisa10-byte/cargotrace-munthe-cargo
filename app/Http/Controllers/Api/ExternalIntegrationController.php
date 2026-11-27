<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ExternalApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExternalIntegrationController extends Controller
{
    public function __construct(private readonly ExternalApiService $externalApiService) {}

    public function geocode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:200'],
        ]);

        $result = $this->externalApiService->geocode($validated['q']);

        return response()->json($result, $result['success'] ? 200 : 502);
    }

    public function weather(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lon' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = $this->externalApiService->getWeather((float) $validated['lat'], (float) $validated['lon']);

        return response()->json($result, $result['success'] ? 200 : 502);
    }
}
