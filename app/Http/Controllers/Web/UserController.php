<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\EtaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
        private readonly EtaService $etaService
    ) {}

    public function index(Request $request): View
    {
        $users = User::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = trim($request->query('search'));
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('company_name', 'like', "%{$s}%");
            })
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->query('role')))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        $thresholds = $this->etaService->getThresholds();

        return view('admin.users', [
            'users' => $users,
            'roles' => User::ROLES,
            'thresholds' => $thresholds,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(User::ROLES)],
            'password' => ['required', 'string', 'min:8'],
            'phone' => ['nullable', 'string', 'max:30'],
            'company_name' => ['nullable', 'string', 'max:255'],
        ]);

        $user = User::create([
            ...$validated,
            'is_active' => true,
        ]);

        $this->auditLogService->log(
            $request->user(),
            'USER_CREATED',
            'User',
            $user->id,
            "Administrator created user {$user->email} with role {$user->role}."
        );

        return redirect()->route('admin.users.index')->with('success', "User {$user->name} created.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in(User::ROLES)],
            'phone' => ['nullable', 'string', 'max:30'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if ((int) $user->id === (int) $request->user()->id && ! $request->boolean('is_active', true)) {
            return back()->withErrors(['user' => 'You cannot deactivate your own administrator account.']);
        }

        $old = $user->only(['role', 'is_active']);
        $user->update([
            'name' => $validated['name'],
            'role' => $validated['role'],
            'phone' => $validated['phone'] ?? null,
            'company_name' => $validated['company_name'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        $this->auditLogService->log(
            $request->user(),
            'USER_UPDATED',
            'User',
            $user->id,
            "Administrator updated user {$user->email}.",
            $old,
            $user->only(['role', 'is_active'])
        );

        return redirect()->route('admin.users.index')->with('success', "User {$user->name} updated.");
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'delay_threshold_hours' => ['required', 'numeric', 'min:0', 'max:72'],
            'low_delay_max_hours' => ['required', 'numeric', 'min:1', 'max:48'],
            'medium_delay_max_hours' => ['required', 'numeric', 'gt:low_delay_max_hours', 'max:168'],
        ]);

        SystemSetting::setValue('delay_threshold_hours', $validated['delay_threshold_hours'], 'Minimum delay hours to flag shipment as delayed', $request->user()->id);
        SystemSetting::setValue('low_delay_max_hours', $validated['low_delay_max_hours'], 'Upper bound in hours for LOW delay severity', $request->user()->id);
        SystemSetting::setValue('medium_delay_max_hours', $validated['medium_delay_max_hours'], 'Upper bound in hours for MEDIUM delay severity', $request->user()->id);

        $recalculated = $this->etaService->recalculateAll();

        $this->auditLogService->log(
            $request->user(),
            'SETTINGS_UPDATED',
            'SystemSetting',
            null,
            "Updated ETA delay thresholds and recalculated {$recalculated} shipments.",
            null,
            $validated
        );

        return redirect()->route('admin.users.index')->with('success', "Delay thresholds updated and {$recalculated} shipments recalculated.");
    }
}
