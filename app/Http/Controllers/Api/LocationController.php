<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Location::class);

        $query = Location::query()->orderBy('country')->orderBy('city');
        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")
                ->orWhere('city', 'like', "%{$search}%")
                ->orWhere('country', 'like', "%{$search}%"));
        }

        $locations = $query->paginate(min(max((int) $request->query('per_page', 15), 1), 100));

        return response()->json([
            'success' => true,
            'data' => LocationResource::collection($locations->items()),
            'meta' => [
                'current_page' => $locations->currentPage(),
                'last_page' => $locations->lastPage(),
                'per_page' => $locations->perPage(),
                'total' => $locations->total(),
            ],
        ], 200);
    }

    public function store(StoreLocationRequest $request): JsonResponse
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
            "Created location {$location->name} ({$location->code}).",
            null,
            $location->toArray()
        );

        return response()->json([
            'success' => true,
            'message' => 'Location created successfully.',
            'data' => new LocationResource($location),
        ], 201);
    }

    public function show(Location $location): JsonResponse
    {
        $this->authorize('view', $location);

        return response()->json([
            'success' => true,
            'data' => new LocationResource($location),
        ], 200);
    }

    public function update(UpdateLocationRequest $request, Location $location): JsonResponse
    {
        $this->authorize('update', $location);

        $old = $location->toArray();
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
            "Updated location {$location->name} ({$location->code}).",
            $old,
            $location->toArray()
        );

        return response()->json([
            'success' => true,
            'message' => 'Location updated successfully.',
            'data' => new LocationResource($location),
        ], 200);
    }

    public function destroy(Request $request, Location $location): JsonResponse
    {
        $this->authorize('delete', $location);

        if ($location->originShipments()->exists() || $location->destinationShipments()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete location referenced by existing shipments.',
            ], 422);
        }

        $old = $location->toArray();
        $location->delete();

        $this->auditLogService->log(
            $request->user(),
            'LOCATION_DELETED',
            'Location',
            $old['id'],
            "Deleted location {$old['name']} ({$old['code']}).",
            $old,
            null
        );

        return response()->json([
            'success' => true,
            'message' => 'Location deleted successfully.',
        ], 200);
    }
}
