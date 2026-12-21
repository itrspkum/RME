<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Http\Requests\Documents\SaveMedicalSummaryRequest;
use App\Http\Requests\Documents\StoreMedicalDocumentRequest;
use App\Http\Requests\Documents\VerifyCasemixRequest;
use App\Models\Encounter;
use App\Models\LaboratoryOrder;
use App\Models\MedicalDocument;
use App\Models\MedicalSummary;
use App\Models\RadiologyOrder;
use App\Services\AuditService;
use App\Services\MedicalDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class MedicalDocumentController extends Controller
{
    public function __construct(private readonly MedicalDocumentService $documentService)
    {
    }

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search'));
        $casemixFilter = $request->input('casemix');

        $summaries = MedicalSummary::query()
            ->with(['patient:id,medical_record_number,name', 'doctor:id,name', 'encounter:id,encounter_number,encounter_type'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('summary_number', 'like', "%{$search}%")
                        ->orWhere('ina_cbg_code', 'like', "%{$search}%")
                        ->orWhereHas('patient', fn ($p) => $p->where('medical_record_number', 'like', "%{$search}%")->orWhere('name', 'like', "%{$search}%"));
                });
            })
            ->when($casemixFilter === 'verified', fn ($q) => $q->where('casemix_verified', true))
            ->when($casemixFilter === 'unverified', fn ($q) => $q->where('casemix_verified', false))
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'summaries_page')
            ->withQueryString();

        $documents = MedicalDocument::query()
            ->with(['patient:id,medical_record_number,name', 'issuedBy:id,name', 'encounter:id,encounter_number'])
            ->latest('issued_at')
            ->limit(15)
            ->get();

        $encountersWithoutSummary = Encounter::query()
            ->whereDoesntHave('medicalSummary')
            ->with(['patient:id,medical_record_number,name', 'polyclinic:id,name', 'doctor:id,name'])
            ->latest('id')
            ->limit(10)
            ->get();

        $stats = [
            'total_summaries' => MedicalSummary::query()->count(),
            'casemix_verified' => MedicalSummary::query()->where('casemix_verified', true)->count(),
            'finalized' => MedicalSummary::query()->where('is_finalized', true)->count(),
            'total_documents' => MedicalDocument::query()->count(),
        ];

        return view('documents.index', compact('summaries', 'documents', 'encountersWithoutSummary', 'stats', 'search', 'casemixFilter'));
    }

    public function openForEncounter(Request $request, Encounter $encounter): RedirectResponse
    {
        $summary = $this->documentService->generateOrLoadSummary($encounter, $request->user());

        return redirect()->route('documents.summaries.show', $summary);
    }

    public function showSummary(MedicalSummary $summary): View
    {
        $summary->load([
            'patient',
            'doctor',
            'encounter.polyclinic',
            'encounter.registration',
            'encounter.diagnosisDetails',
            'encounter.procedures',
            'encounter.medicalDocuments.issuedBy:id,name',
            'casemixVerifiedBy:id,name',
            'finalizedBy:id,name',
        ]);

        AuditService::log(
            AuditAction::VIEW,
            'medical_documents',
            "Membuka Resume Medis {$summary->summary_number} ({$summary->patient?->name})",
            $summary
        );

        return view('documents.summary', compact('summary'));
    }

    public function updateSummary(SaveMedicalSummaryRequest $request, MedicalSummary $summary): RedirectResponse
    {
        $this->documentService->updateSummary($summary, $request->validated(), $request->user());

        return redirect()->route('documents.summaries.show', $summary)
            ->with('success', "Resume Medis {$summary->summary_number} berhasil diperbarui.");
    }

    public function verifyCasemix(VerifyCasemixRequest $request, MedicalSummary $summary): RedirectResponse
    {
        $this->documentService->verifyCasemix($summary, $request->validated(), $request->user());

        return redirect()->route('documents.summaries.show', $summary)
            ->with('success', "Koding & Resume Medis {$summary->summary_number} berhasil diverifikasi Casemix.");
    }

    public function finalizeSummary(Request $request, MedicalSummary $summary): RedirectResponse
    {
        $this->documentService->finalizeSummary($summary, $request->user());

        return redirect()->route('documents.summaries.show', $summary)
            ->with('success', "Resume Medis {$summary->summary_number} telah difinalisasi & ditandatangani (TTE).");
    }

    public function downloadSummaryPdf(MedicalSummary $summary): Response
    {
        $summary->load(['patient', 'doctor', 'encounter.polyclinic', 'encounter.registration', 'finalizedBy:id,name', 'casemixVerifiedBy:id,name']);

        AuditService::log(
            AuditAction::VIEW,
            'medical_documents',
            "Mencetak PDF Resume Medis {$summary->summary_number}",
            $summary
        );

        return $this->documentService->renderPdfResponse(
            'documents.pdf.summary',
            ['summary' => $summary],
            $summary->summary_number . '.pdf'
        );
    }

    public function storeDocument(StoreMedicalDocumentRequest $request, Encounter $encounter): RedirectResponse
    {
        $doc = $this->documentService->createDocument($encounter, $request->validated(), $request->user());

        return back()->with('success', "Dokumen {$doc->document_number} ({$doc->title}) berhasil diterbitkan.");
    }

    public function downloadDocumentPdf(MedicalDocument $document): Response
    {
        $document->load(['patient', 'encounter.doctor', 'encounter.polyclinic', 'issuedBy:id,name']);

        return $this->documentService->renderPdfResponse(
            'documents.pdf.certificate',
            ['document' => $document],
            $document->document_number . '.pdf'
        );
    }

    public function downloadLabPdf(LaboratoryOrder $order): Response
    {
        $order->load(['patient', 'doctor', 'encounter.polyclinic', 'results', 'processedBy:id,name']);

        return $this->documentService->renderPdfResponse(
            'documents.pdf.laboratory',
            ['order' => $order],
            $order->order_number . '.pdf'
        );
    }

    public function downloadRadiologyPdf(RadiologyOrder $order): Response
    {
        $order->load(['patient', 'doctor', 'encounter.polyclinic', 'results', 'processedBy:id,name']);

        return $this->documentService->renderPdfResponse(
            'documents.pdf.radiology',
            ['order' => $order],
            $order->order_number . '.pdf'
        );
    }
}
