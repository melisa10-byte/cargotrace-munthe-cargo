<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Http\Resources\ShipmentExceptionResource;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;

class ExceptionController extends Controller
{
    public function __construct(private readonly ExceptionService $exceptionService) {}

    public function index(Shipment $shipment): JsonResponse
    {
        $this->authorize('view', $shipment);

        $exceptions = $shipment->exceptions()->with(['reporter', 'resolver'])->get();

        return response()->json([
            'success' => true,
            'shipment_number' => $shipment->shipment_number,
            'data' => ShipmentExceptionResource::collection($exceptions),
        ], 200);
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment): JsonResponse
    {
        $this->authorize('manageException', $shipment);

        $exception = $this->exceptionService->reportException($shipment, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment exception reported successfully.',
            'data' => new ShipmentExceptionResource($exception),
        ], 201);
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception): JsonResponse
    {
        $this->authorize('update', $exception);

        $updated = $this->exceptionService->updateException($exception, $request->validated(), $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Shipment exception updated successfully.',
            'data' => new ShipmentExceptionResource($updated),
        ], 200);
    }
}
