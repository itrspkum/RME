<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\SaveLabResultsRequest;
use App\Models\LaboratoryOrder;
use App\Services\SupportFulfillmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaboratoryController extends Controller
{
    public function __construct(private readonly SupportFulfillmentService $supportService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $status = $request->input('status');

        $orders = LaboratoryOrder::query()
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
            'ordered' => LaboratoryOrder::query()->where('status', 'ordered')->count(),
            'sample_taken' => LaboratoryOrder::query()->where('status', 'sample_taken')->count(),
            'completed_today' => LaboratoryOrder::query()->where('status', 'completed')->whereDate('completed_at', today())->count(),
        ];

        return view('support.laboratory.index', compact('orders', 'summary', 'search', 'status'));
    }

    public function show(LaboratoryOrder $order): View
    {
        $order->load(['patient', 'doctor', 'encounter.polyclinic', 'orderedBy:id,name', 'processedBy:id,name', 'results.test']);

        return view('support.laboratory.show', compact('order'));
    }

    public function takeSample(Request $request, LaboratoryOrder $order): RedirectResponse
    {
        $this->supportService->markLabSampleTaken($order, $request->user());

        return redirect()->route('support.lab.show', $order)
            ->with('success', "Sampel untuk order {$order->order_number} telah dicatat.");
    }

    public function saveResults(SaveLabResultsRequest $request, LaboratoryOrder $order): RedirectResponse
    {
        $this->supportService->saveLabResults($order, $request->validated('results'), $request->user());

        return redirect()->route('support.lab.show', $order)
            ->with('success', "Hasil pemeriksaan laboratorium {$order->order_number} berhasil disimpan.");
    }
}
