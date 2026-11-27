<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Services\EtaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly DashboardService $dashboardService,
        private readonly EtaService $etaService
    ) {}

    public function index(Request $request): View
    {
        $metrics = $this->dashboardService->getMetrics($request->user());
        $thresholds = $this->etaService->getThresholds();

        return view('dashboard.index', compact('metrics', 'thresholds'));
    }
}
