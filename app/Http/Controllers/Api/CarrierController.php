<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCarrierRequest;
use App\Http\Requests\UpdateCarrierRequest;
use App\Http\Resources\CarrierResource;
use App\Models\Carrier;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CarrierController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Carrier::class);

        $query = Carrier::query()->orderBy('name');
        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%"));
        }

        $carriers = $query->paginate(min(max((int) $request->query('per_page', 15), 1), 100));

        return response()->json([
            'success' => true,
            'data' => CarrierResource::collection($carriers->items()),
            'meta' => [
                'current_page' => $carriers->currentPage(),
                'last_page' => $carriers->lastPage(),
                'per_page' => $carriers->perPage(),
                'total' => $carriers->total(),
            ],
        ], 200);
    }

    public function store(StoreCarrierRequest $request): JsonResponse
    {
        $this->authorize('create', Carrier::class);

        $data = $request->validated();
        $data['code'] = strtoupper($data['code']);
        $carrier = Carrier::create($data);

        $this->auditLogService->log(
            $request->user(),
            'CARRIER_CREATED',
            'Carrier',
            $carrier->id,
            "Created carrier {$carrier->name} ({$carrier->code}).",
            null,
            $carrier->toArray()
        );

        return response()->json([
            'success' => true,
            'message' => 'Carrier created successfully.',
            'data' => new CarrierResource($carrier),
        ], 201);
    }

    public function show(Carrier $carrier): JsonResponse
    {
        $this->authorize('view', $carrier);

        return response()->json([
            'success' => true,
            'data' => new CarrierResource($carrier),
        ], 200);
    }

    public function update(UpdateCarrierRequest $request, Carrier $carrier): JsonResponse
    {
        $this->authorize('update', $carrier);

        $old = $carrier->toArray();
        $data = $request->validated();
        if (isset($data['code'])) {
            $data['code'] = strtoupper($data['code']);
        }
        $carrier->update($data);

        $this->auditLogService->log(
            $request->user(),
            'CARRIER_UPDATED',
            'Carrier',
            $carrier->id,
            "Updated carrier {$carrier->name} ({$carrier->code}).",
            $old,
            $carrier->toArray()
        );

        return response()->json([
            'success' => true,
            'message' => 'Carrier updated successfully.',
            'data' => new CarrierResource($carrier),
        ], 200);
    }

    public function destroy(Request $request, Carrier $carrier): JsonResponse
    {
        $this->authorize('delete', $carrier);

        if ($carrier->shipments()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete carrier assigned to existing shipments.',
            ], 422);
        }

        $old = $carrier->toArray();
        $carrier->delete();

        $this->auditLogService->log(
            $request->user(),
            'CARRIER_DELETED',
            'Carrier',
            $old['id'],
            "Deleted carrier {$old['name']} ({$old['code']}).",
            $old,
            null
        );

        return response()->json([
            'success' => true,
            'message' => 'Carrier deleted successfully.',
        ], 200);
    }
}
