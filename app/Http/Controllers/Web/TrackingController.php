<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTrackingEventRequest;
use App\Models\Shipment;
use App\Services\TrackingService;
use Illuminate\Http\RedirectResponse;

class TrackingController extends Controller
{
    public function __construct(private readonly TrackingService $trackingService) {}

    public function store(StoreTrackingEventRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('addTrackingEvent', $shipment);

        $this->trackingService->addEvent($shipment, $request->validated(), $request->user());

        return back()->with('success', 'Tracking event recorded and timeline updated.');
    }
}
