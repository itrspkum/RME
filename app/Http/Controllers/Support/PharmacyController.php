<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Support\DispensePrescriptionRequest;
use App\Models\Prescription;
use App\Services\SupportFulfillmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PharmacyController extends Controller
{
    public function __construct(private readonly SupportFulfillmentService $supportService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $status = $request->input('status');

        $prescriptions = Prescription::query()
            ->with([
                'patient:id,medical_record_number,name,allergy_notes',
                'doctor:id,name',
                'encounter:id,encounter_number,encounter_type',
                'details.medication:id,stock,unit',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('prescription_number', 'like', "%{$search}%")
                        ->orWhereHas('patient', fn ($p) => $p->where('medical_record_number', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
                });
            })
            ->when(filled($status), fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $summary = [
            'pending' => Prescription::query()->where('status', 'pending')->count(),
            'verified' => Prescription::query()->where('status', 'verified')->count(),
            'dispensed_today' => Prescription::query()->where('status', 'dispensed')->whereDate('dispensed_at', today())->count(),
        ];

        return view('support.pharmacy.index', compact('prescriptions', 'summary', 'search', 'status'));
    }

    public function show(Prescription $prescription): View
    {
        $prescription->load([
            'patient',
            'doctor',
            'encounter.polyclinic',
            'prescribedBy:id,name',
            'verifiedBy:id,name',
            'dispensedBy:id,name',
            'details.medication',
        ]);

        return view('support.pharmacy.show', compact('prescription'));
    }

    public function verify(Request $request, Prescription $prescription): RedirectResponse
    {
        $this->supportService->verifyPrescription($prescription, $request->user());

        return redirect()->route('support.pharmacy.show', $prescription)
            ->with('success', "Resep {$prescription->prescription_number} berhasil diverifikasi.");
    }

    public function dispense(DispensePrescriptionRequest $request, Prescription $prescription): RedirectResponse
    {
        $this->supportService->dispensePrescription($prescription, $request->validated('quantities', []), $request->user());

        return redirect()->route('support.pharmacy.show', $prescription)
            ->with('success', "Resep {$prescription->prescription_number} berhasil diserahkan dan stok obat telah dikurangi.");
    }

    public function cancel(Request $request, Prescription $prescription): RedirectResponse
    {
        $this->supportService->cancelPrescription($prescription, $request->user());

        return redirect()->route('support.pharmacy.index')
            ->with('success', "Resep {$prescription->prescription_number} dibatalkan.");
    }
}
