<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCarrierRequest;
use App\Http\Requests\UpdateCarrierRequest;
use App\Models\Carrier;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function index(Request $request): View
    {
        $this->authorize('create', Carrier::class);

        $carriers = Carrier::query()
            ->withCount('shipments')
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = trim($request->query('search'));
                $q->where('name', 'like', "%{$s}%")->orWhere('code', 'like', "%{$s}%");
            })
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('carriers.index', [
            'carriers' => $carriers,
            'serviceTypes' => Carrier::SERVICE_TYPES,
        ]);
    }

    public function store(StoreCarrierRequest $request): RedirectResponse
    {
        $this->authorize('create', Carrier::class);

        $data = $request->validated();
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active', true);

        $carrier = Carrier::create($data);

        $this->auditLogService->log(
            $request->user(),
            'CARRIER_CREATED',
            'Carrier',
            $carrier->id,
            "Created carrier {$carrier->name} ({$carrier->code})."
        );

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} created.");
    }

    public function update(UpdateCarrierRequest $request, Carrier $carrier): RedirectResponse
    {
        $this->authorize('update', $carrier);

        $data = $request->validated();
        if (isset($data['code'])) {
            $data['code'] = strtoupper($data['code']);
        }
        $data['is_active'] = $request->boolean('is_active');
        $carrier->update($data);

        $this->auditLogService->log(
            $request->user(),
            'CARRIER_UPDATED',
            'Carrier',
            $carrier->id,
            "Updated carrier {$carrier->name} ({$carrier->code})."
        );

        return redirect()->route('carriers.index')->with('success', "Carrier {$carrier->name} updated.");
    }

    public function destroy(Request $request, Carrier $carrier): RedirectResponse
    {
        $this->authorize('delete', $carrier);

        if ($carrier->shipments()->exists()) {
            return back()->withErrors(['carrier' => 'Cannot delete a carrier that has assigned shipments.']);
        }

        $name = $carrier->name;
        $id = $carrier->id;
        $carrier->delete();

        $this->auditLogService->log(
            $request->user(),
            'CARRIER_DELETED',
            'Carrier',
            $id,
            "Deleted carrier {$name}."
        );

        return redirect()->route('carriers.index')->with('success', "Carrier {$name} deleted.");
    }
}
