<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreExceptionRequest;
use App\Http\Requests\UpdateExceptionRequest;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function __construct(private readonly ExceptionService $exceptionService) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = ShipmentException::query()
            ->with(['shipment.customer', 'reporter', 'resolver'])
            ->latest('detected_at');

        if ($user->isCustomer()) {
            $query->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('exception_type')) {
            $query->where('exception_type', $request->query('exception_type'));
        }

        if ($request->filled('severity')) {
            $query->where('severity', $request->query('severity'));
        }

        $exceptions = $query->paginate(12)->withQueryString();

        $shipments = $user->isCustomer()
            ? collect()
            : Shipment::orderByDesc('created_at')->limit(50)->get();

        return view('exceptions.index', [
            'exceptions' => $exceptions,
            'shipments' => $shipments,
            'exceptionTypes' => ShipmentException::TYPES,
            'severities' => ShipmentException::SEVERITIES,
            'statuses' => ShipmentException::STATUSES,
            'filters' => $request->all(),
        ]);
    }

    public function store(StoreExceptionRequest $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('manageException', $shipment);

        $this->exceptionService->reportException($shipment, $request->validated(), $request->user());

        return back()->with('success', "Exception reported for shipment {$shipment->shipment_number}.");
    }

    public function storeFromIndex(StoreExceptionRequest $request): RedirectResponse
    {
        $validated = $request->validate([
            'shipment_id' => ['required', 'integer', 'exists:shipments,id'],
        ]);

        $shipment = Shipment::findOrFail($validated['shipment_id']);
        $this->authorize('manageException', $shipment);

        $this->exceptionService->reportException($shipment, $request->validated(), $request->user());

        return redirect()->route('exceptions.index')->with('success', "Exception reported for shipment {$shipment->shipment_number}.");
    }

    public function update(UpdateExceptionRequest $request, ShipmentException $exception): RedirectResponse
    {
        $this->authorize('update', $exception);

        $this->exceptionService->updateException($exception, $request->validated(), $request->user());

        return back()->with('success', "Exception #{$exception->id} updated.");
    }
}
