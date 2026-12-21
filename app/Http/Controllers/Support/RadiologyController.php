<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\SaveRadiologyResultsRequest;
use App\Models\RadiologyOrder;
use App\Services\SupportFulfillmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RadiologyController extends Controller
{
    public function __construct(private readonly SupportFulfillmentService $supportService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $status = $request->input('status');

        $orders = RadiologyOrder::query()
            ->with([
                'patient:id,medical_record_number,name',
                'doctor:id,name',
                'encounter:id,encounter_number,encounter_type',
                'results',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('order_number', 'like', "%{$search}%")
                        ->orWhereHas('patient', fn ($p) => $p->where('medical_record_number', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
                });
            })
            ->when(filled($status), fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $summary = [
            'ordered' => RadiologyOrder::query()->where('status', 'ordered')->count(),
            'in_progress' => RadiologyOrder::query()->where('status', 'in_progress')->count(),
            'completed_today' => RadiologyOrder::query()->where('status', 'completed')->whereDate('completed_at', today())->count(),
        ];

        return view('support.radiology.index', compact('orders', 'summary', 'search', 'status'));
    }

    public function show(RadiologyOrder $order): View
    {
        $order->load(['patient', 'doctor', 'encounter.polyclinic', 'orderedBy:id,name', 'processedBy:id,name', 'results.test']);

        return view('support.radiology.show', compact('order'));
    }

    public function startExam(Request $request, RadiologyOrder $order): RedirectResponse
    {
        $this->supportService->markRadiologyInProgress($order, $request->user());

        return redirect()->route('support.radiology.show', $order)
            ->with('success', "Pemeriksaan radiologi {$order->order_number} dimulai.");
    }

    public function saveResults(SaveRadiologyResultsRequest $request, RadiologyOrder $order): RedirectResponse
    {
        $this->supportService->saveRadiologyResults($order, $request->validated('results'), $request->user());

        return redirect()->route('support.radiology.show', $order)
            ->with('success', "Expertise radiologi {$order->order_number} berhasil disimpan.");
    }
}
