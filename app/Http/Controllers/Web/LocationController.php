<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Models\Location;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LocationController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function index(Request $request): View
    {
        $this->authorize('create', Location::class);

        $locations = Location::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = trim($request->query('search'));
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('code', 'like', "%{$s}%")
                    ->orWhere('city', 'like', "%{$s}%")
                    ->orWhere('country', 'like', "%{$s}%");
            })
            ->orderBy('country')
            ->orderBy('city')
            ->paginate(12)
            ->withQueryString();

        return view('locations.index', [
            'locations' => $locations,
            'locationTypes' => Location::TYPES,
        ]);
    }

    public function store(StoreLocationRequest $request): RedirectResponse
    {
        $this->authorize('create', Location::class);

        $data = $request->validated();
        $data['code'] = strtoupper($data['code']);
        $location = Location::create($data);

        $this->auditLogService->log(
            $request->user(),
            'LOCATION_CREATED',
            'Location',
            $location->id,
            "Created location {$location->name} ({$location->code})."
        );

        return redirect()->route('locations.index')->with('success', "Location {$location->name} created.");
    }

    public function update(UpdateLocationRequest $request, Location $location): RedirectResponse
    {
        $this->authorize('update', $location);

        $data = $request->validated();
        if (isset($data['code'])) {
            $data['code'] = strtoupper($data['code']);
        }
        $location->update($data);

        $this->auditLogService->log(
            $request->user(),
            'LOCATION_UPDATED',
            'Location',
            $location->id,
            "Updated location {$location->name} ({$location->code})."
        );

        return redirect()->route('locations.index')->with('success', "Location {$location->name} updated.");
    }

    public function destroy(Request $request, Location $location): RedirectResponse
    {
        $this->authorize('delete', $location);

        if ($location->originShipments()->exists() || $location->destinationShipments()->exists()) {
            return back()->withErrors(['location' => 'Cannot delete a location referenced by shipments.']);
        }

        $name = $location->name;
        $id = $location->id;
        $location->delete();

        $this->auditLogService->log(
            $request->user(),
            'LOCATION_DELETED',
            'Location',
            $id,
            "Deleted location {$name}."
        );

        return redirect()->route('locations.index')->with('success', "Location {$name} deleted.");
    }
}
