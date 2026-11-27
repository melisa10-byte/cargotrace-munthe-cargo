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

    public function worldMap(Request $request): View
    {
        $this->authorize('viewAny', Shipment::class);

        $user = $request->user();
        $query = Shipment::query()
            ->with(['customer', 'carrier', 'origin', 'destination', 'trackingEvents'])
            ->withCount('openExceptions');

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('cargo_type', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('current_status', $request->query('status'));
        }

        if ($request->query('delayed') === '1') {
            $query->where('is_delayed', true);
        } elseif ($request->query('delayed') === '0') {
            $query->where('is_delayed', false);
        }

        $shipments = $query->latest()->get();

        $mapShipments = $shipments->map(function (Shipment $s) {
            $eta = $this->etaService->explain($s);
            $latestWithCoords = $s->trackingEvents
                ->filter(fn ($e) => $e->latitude !== null && $e->longitude !== null)
                ->last();

            return [
                'id' => $s->id,
                'shipment_number' => $s->shipment_number,
                'reference_number' => $s->reference_number,
                'carrier' => $s->carrier->name,
                'customer' => $s->customer->name,
                'cargo_type' => $s->cargo_type,
                'current_status' => $s->current_status,
                'current_location' => $s->current_location,
                'is_delayed' => $s->is_delayed,
                'delay_hours' => $s->delay_hours,
                'delay_severity' => $s->delay_severity,
                'delay_reason' => $eta['delay_reason'],
                'expected_arrival' => $s->expected_arrival?->format('Y-m-d H:i'),
                'estimated_arrival' => $s->estimated_arrival?->format('Y-m-d H:i'),
                'open_exceptions_count' => (int) $s->open_exceptions_count,
                'detail_url' => route('shipments.show', $s),
                'timeline_url' => route('shipments.timeline', $s),
                'map_url' => route('shipments.map', $s),
                'origin' => [
                    'name' => "{$s->origin->name}, {$s->origin->city}",
                    'code' => $s->origin->code,
                    'lat' => $s->origin->latitude,
                    'lng' => $s->origin->longitude,
                ],
                'destination' => [
                    'name' => "{$s->destination->name}, {$s->destination->city}",
                    'code' => $s->destination->code,
                    'lat' => $s->destination->latitude,
                    'lng' => $s->destination->longitude,
                ],
                'current_coords' => [
                    'lat' => $latestWithCoords?->latitude ?? $s->origin->latitude,
                    'lng' => $latestWithCoords?->longitude ?? $s->origin->longitude,
                ],
                'events' => $s->trackingEvents->map(fn ($e) => [
                    'status' => $e->status,
                    'event_type' => $e->event_type,
                    'location_name' => $e->location_name,
                    'occurred_at' => $e->occurred_at?->format('Y-m-d H:i'),
                    'description' => $e->description,
                    'lat' => $e->latitude,
                    'lng' => $e->longitude,
                ])->values()->all(),
            ];
        })->values()->all();

        return view('map.index', [
            'shipments' => $shipments,
            'mapShipments' => $mapShipments,
            'statuses' => Shipment::STATUSES,
            'filters' => $request->all(),
        ]);
    }
}
