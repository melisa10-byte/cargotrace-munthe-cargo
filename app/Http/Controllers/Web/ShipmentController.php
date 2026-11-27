<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentRequest;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\User;
use App\Services\EtaService;
use App\Services\ShipmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShipmentController extends Controller
{
    public function __construct(
        private readonly ShipmentService $shipmentService,
        private readonly EtaService $etaService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Shipment::class);

        $shipments = $this->shipmentService->listShipments($request->user(), $request->all(), 10);
        $carriers = Carrier::orderBy('name')->get();
        $locations = Location::orderBy('city')->get();

        return view('shipments.index', [
            'shipments' => $shipments,
            'carriers' => $carriers,
            'locations' => $locations,
            'statuses' => Shipment::STATUSES,
            'filters' => $request->all(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Shipment::class);

        return view('shipments.create', [
            'customers' => User::where('role', User::ROLE_CUSTOMER)->where('is_active', true)->orderBy('name')->get(),
            'carriers' => Carrier::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::orderBy('country')->orderBy('city')->get(),
        ]);
    }

    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $this->authorize('create', Shipment::class);

        $shipment = $this->shipmentService->createShipment($request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $shipment)
            ->with('success', "Shipment {$shipment->shipment_number} created successfully.");
    }

    public function show(Shipment $shipment): View
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'origin',
            'destination',
            'items',
            'trackingEvents.creator',
            'trackingEvents.location',
            'exceptions.reporter',
            'exceptions.resolver',
        ]);

        $etaAnalysis = $this->etaService->explain($shipment);
        $allowedNextStatuses = config('cargotrace.transitions.' . $shipment->current_status, []);
        $locations = Location::orderBy('country')->orderBy('city')->get();

        return view('shipments.show', compact('shipment', 'etaAnalysis', 'allowedNextStatuses', 'locations'));
    }

    public function edit(Shipment $shipment): View
    {
        $this->authorize('update', $shipment);
        $shipment->load('items');

        return view('shipments.edit', [
            'shipment' => $shipment,
            'customers' => User::where('role', User::ROLE_CUSTOMER)->where('is_active', true)->orderBy('name')->get(),
            'carriers' => Carrier::orderBy('name')->get(),
            'locations' => Location::orderBy('country')->orderBy('city')->get(),
            'allowedNextStatuses' => array_unique(array_merge(
                [$shipment->current_status],
                config('cargotrace.transitions.' . $shipment->current_status, [])
            )),
        ]);
    }

    public function update(UpdateShipmentRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('update', $shipment);

        $updated = $this->shipmentService->updateShipment($shipment, $request->validated(), $request->user());

        return redirect()
            ->route('shipments.show', $updated)
            ->with('success', "Shipment {$updated->shipment_number} updated successfully.");
    }

    public function destroy(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('delete', $shipment);

        $number = $shipment->shipment_number;
        $this->shipmentService->deleteShipment($shipment, $request->user());

        return redirect()
            ->route('shipments.index')
            ->with('success', "Shipment {$number} deleted.");
    }

    public function timeline(Shipment $shipment): View
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'origin',
            'destination',
            'trackingEvents.creator',
            'trackingEvents.location',
        ]);

        $allowedNextStatuses = config('cargotrace.transitions.' . $shipment->current_status, []);
        $locations = Location::orderBy('country')->orderBy('city')->get();

        return view('shipments.timeline', compact('shipment', 'allowedNextStatuses', 'locations'));
    }

    public function map(Shipment $shipment): View
    {
        $this->authorize('view', $shipment);

        $shipment->load([
            'customer',
            'carrier',
            'origin',
            'destination',
            'trackingEvents.location',
        ]);

        return view('shipments.map', compact('shipment'));
    }
}
