<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use App\Models\Medication;
use App\Models\Patient;
use App\Services\Management\ExecutiveDashboardService;
use App\Services\Management\PeriodFilter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SimrsApiController extends Controller
{
    public function health(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'service' => config('app.name', 'SIMRS EMR'),
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    public function executiveSummary(Request $request, ExecutiveDashboardService $service): JsonResponse
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $token = $request->attributes->get('simrs_api_token');
        $abilities = $token?->abilities ?? [];
        $includeFinance = in_array('*', $abilities, true) || in_array('finance:read', $abilities, true);

        return response()->json([
            'success' => true,
            'period' => $filter->toViewArray(),
            'data' => $service->getDashboardData($filter, $includeFinance)['kpis'],
        ]);
    }

    public function patients(Request $request): JsonResponse
    {
        $patients = Patient::query()
            ->select(['id', 'medical_record_number', 'name', 'birth_date', 'gender', 'district_name', 'insurance_type', 'is_active'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = '%'.$request->input('search').'%';
                $q->where('medical_record_number', 'like', $s)->orWhere('name', 'like', $s);
            })
            ->latest('id')
            ->paginate(20);

        return response()->json(['success' => true, 'data' => $patients]);
    }

    public function beds(): JsonResponse
    {
        $beds = Bed::query()->with('room:id,room_code,name,ward_name,class_name')->orderBy('bed_code')->get();

        return response()->json([
            'success' => true,
            'summary' => [
                'total' => $beds->count(),
                'available' => $beds->where('status', 'available')->count(),
                'occupied' => $beds->where('status', 'occupied')->count(),
                'maintenance' => $beds->where('status', 'maintenance')->count(),
            ],
            'data' => $beds,
        ]);
    }

    public function pharmacyStocks(): JsonResponse
    {
        $meds = Medication::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'kfa_code', 'name', 'unit', 'stock', 'min_stock', 'price', 'is_formulary']);

        return response()->json(['success' => true, 'data' => $meds]);
    }

    public function financeSummary(Request $request, ExecutiveDashboardService $service): JsonResponse
    {
        $filter = PeriodFilter::fromRequest($request, 'month');
        $kpis = $service->getDashboardData($filter, true)['kpis'];

        return response()->json([
            'success' => true,
            'period' => $filter->toViewArray(),
            'data' => [
                'total_income' => $kpis['total_income'],
                'total_expense' => $kpis['total_expense'],
                'pharmacy_income' => $kpis['pharmacy_income'],
                'lab_income' => $kpis['lab_income'],
                'radiology_income' => $kpis['radiology_income'],
                'bpjs_receivable' => $kpis['bpjs_receivable'],
                'umum_receivable' => $kpis['umum_receivable'],
            ],
        ]);
    }
}
