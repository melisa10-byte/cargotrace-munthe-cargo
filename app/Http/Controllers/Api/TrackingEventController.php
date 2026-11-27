<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Http\Resources\TrackingEventResource;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;

class TrackingEventController extends Controller
{
    public function __construct(private readonly TrackingService $trackingService) {}

    public function index(Shipment $shipment): JsonResponse
    {
        $this->authorize('view', $shipment);

        $events = $shipment->trackingEvents()->with(['location', 'creator'])->get();

        return response()->json([
            'success' => true,
            'shipment_number' => $shipment->shipment_number,
            'current_status' => $shipment->current_status,
            'current_location' => $shipment->current_location,
            'data' => TrackingEventResource::collection($events),
        ], 200);
    }

    public function store(StoreTrackingEventRequest $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('addTrackingEvent', $shipment);

        $event = $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Tracking event recorded successfully.',
            'data' => new TrackingEventResource($event),
        ], 201);
    }
}
