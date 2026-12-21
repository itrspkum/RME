<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboardService)
    {
    }

    public function index(): View
    {
        $overview = $this->dashboardService->getOverviewData();

        return view('dashboard.index', $overview);
    }

    public function stats(): JsonResponse
    {
        $overview = $this->dashboardService->getOverviewData();

        return response()->json([
            'kpis' => $overview['kpis'],
            'systemStats' => $overview['systemStats'],
            'visitTrend' => $overview['visitTrend'],
            'topDiagnoses' => $overview['topDiagnoses'],
            'doctorStats' => $overview['doctorStats'],
            'refreshed_at' => now()->format('d/m/Y H:i:s'),
        ]);
    }
}
