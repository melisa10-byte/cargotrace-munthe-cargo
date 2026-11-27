<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ShipmentExceptionResource;
use App\Http\Resources\ShipmentResource;
use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService) {}

    public function index(Request $request): JsonResponse
    {
        $metrics = $this->dashboardService->getMetrics($request->user());

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $metrics['summary'],
                'shipments_by_status' => $metrics['shipments_by_status'],
                'shipments_by_carrier' => $metrics['shipments_by_carrier'],
                'recent_shipments' => ShipmentResource::collection($metrics['recent_shipments']),
                'recent_exceptions' => ShipmentExceptionResource::collection($metrics['recent_exceptions']),
            ],
        ], 200);
    }
}
