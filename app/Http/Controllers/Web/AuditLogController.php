<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = AuditLog::query()
            ->with('actor')
            ->when($request->filled('action'), fn ($q) => $q->where('action', $request->query('action')))
            ->when($request->filled('entity_type'), fn ($q) => $q->where('entity_type', $request->query('entity_type')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = trim($request->query('search'));
                $q->where('description', 'like', "%{$s}%")->orWhere('action', 'like', "%{$s}%");
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $actions = AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');
        $entityTypes = AuditLog::query()->select('entity_type')->distinct()->orderBy('entity_type')->pluck('entity_type');

        return view('admin.audit-logs', compact('logs', 'actions', 'entityTypes'));
    }
}
