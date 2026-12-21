<?php

namespace App\Http\Controllers\Emr;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clinical\StoreDiagnosisRequest;
use App\Http\Requests\Clinical\StoreLabOrderRequest;
use App\Http\Requests\Clinical\StorePrescriptionRequest;
use App\Http\Requests\Clinical\StoreProcedureRequest;
use App\Http\Requests\Clinical\StoreRadiologyOrderRequest;
use App\Models\DiagnosisDetail;
use App\Models\Encounter;
use App\Models\Procedure;
use App\Services\ClinicalOrderService;
use Illuminate\Http\RedirectResponse;

class ClinicalOrderController extends Controller
{
    public function __construct(private readonly ClinicalOrderService $orderService)
    {
    }

    public function storeDiagnosis(StoreDiagnosisRequest $request, Encounter $encounter): RedirectResponse
    {
        $detail = $this->orderService->addDiagnosis($encounter, $request->validated(), $request->user());

        return back()->with('success', "Diagnosis {$detail->icd10_code} berhasil ditambahkan.");
    }

    public function destroyDiagnosis(DiagnosisDetail $detail): RedirectResponse
    {
        $this->orderService->removeDiagnosisDetail($detail);

        return back()->with('success', 'Diagnosis berhasil dihapus.');
    }

    public function storeProcedure(StoreProcedureRequest $request, Encounter $encounter): RedirectResponse
    {
        $procedure = $this->orderService->addProcedure($encounter, $request->validated(), $request->user());

        return back()->with('success', "Tindakan {$procedure->procedure_name} berhasil ditambahkan.");
    }

    public function destroyProcedure(Procedure $procedure): RedirectResponse
    {
        $this->orderService->removeProcedure($procedure);

        return back()->with('success', 'Tindakan berhasil dihapus.');
    }

    public function storePrescription(StorePrescriptionRequest $request, Encounter $encounter): RedirectResponse
    {
        $prescription = $this->orderService->createPrescription(
            $encounter,
            $request->validated('items'),
            $request->validated('notes'),
            $request->user()
        );

        return back()->with('success', "Resep {$prescription->prescription_number} berhasil dikirim ke Instalasi Farmasi.");
    }

    public function storeLabOrder(StoreLabOrderRequest $request, Encounter $encounter): RedirectResponse
    {
        $order = $this->orderService->createLabOrder(
            $encounter,
            $request->validated('test_ids'),
            $request->validated('priority'),
            $request->validated('clinical_notes'),
            $request->user()
        );

        return back()->with('success', "Order Lab {$order->order_number} berhasil dikirim ke Laboratorium.");
    }

    public function storeRadiologyOrder(StoreRadiologyOrderRequest $request, Encounter $encounter): RedirectResponse
    {
        $order = $this->orderService->createRadiologyOrder(
            $encounter,
            $request->validated('test_ids'),
            $request->validated('priority'),
            $request->validated('clinical_indication'),
            $request->user()
        );

        return back()->with('success', "Order Radiologi {$order->order_number} berhasil dikirim ke Radiologi.");
    }
}
