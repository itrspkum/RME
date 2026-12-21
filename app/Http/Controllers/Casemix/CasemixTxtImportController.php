<?php

namespace App\Http\Controllers\Casemix;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Casemix\SaveCasemixMappingRequest;
use App\Http\Requests\Casemix\UploadCasemixTxtRequest;
use App\Models\CasemixImport;
use App\Models\CasemixImportRecord;
use App\Models\CasemixParserProfile;
use App\Services\AuditService;
use App\Services\Casemix\TxtParserService;
use App\Services\Casemix\TxtRecordMapper;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CasemixTxtImportController extends Controller
{
    public function __construct(private readonly TxtParserService $parserService)
    {
    }

    public function index(Request $request): View
    {
        $imports = CasemixImport::query()
            ->with(['uploader:id,name', 'profile:id,name'])
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        $profiles = CasemixParserProfile::query()
            ->where('is_active', true)
            ->withCount('columnMappings')
            ->orderByDesc('is_system')
            ->orderBy('name')
            ->get();

        $stats = [
            'total_imports' => CasemixImport::query()->count(),
            'completed_imports' => CasemixImport::query()->whereIn('status', ['completed', 'completed_with_errors'])->count(),
            'total_valid' => (int) CasemixImport::query()->sum('valid_count'),
            'total_warning' => (int) CasemixImport::query()->sum('warning_count'),
            'total_error' => (int) CasemixImport::query()->sum('error_count'),
        ];

        return view('casemix.imports.index', compact('imports', 'profiles', 'stats'));
    }

    public function store(UploadCasemixTxtRequest $request): RedirectResponse
    {
        $import = $this->parserService->ingestUploadedFile(
            file: $request->file('txt_file'),
            uploader: $request->user(),
            profileId: $request->filled('profile_id') ? (int) $request->input('profile_id') : null
        );

        AuditService::log(
            AuditAction::CREATE,
            'casemix_parser',
            "Mengunggah file TXT {$import->original_filename} ({$import->import_code})",
            $import
        );

        return redirect()
            ->route('casemix.imports.preview', $import)
            ->with('success', "File {$import->original_filename} berhasil diunggah dan dianalisis. Silakan tinjau preview sebelum menyimpan permanen.");
    }

    public function preview(Request $request, CasemixImport $import): View
    {
        $preview = $this->parserService->buildPreviewData(
            $import,
            page: max(1, (int) $request->input('page', 1)),
            perPage: 15
        );

        $profiles = CasemixParserProfile::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('casemix.imports.preview', compact('import', 'preview', 'profiles'));
    }

    public function mapping(CasemixImport $import): View
    {
        $preview = $this->parserService->buildPreviewData($import, 1, 10);
        $targetFieldGroups = TxtRecordMapper::TARGET_FIELDS;
        $sampleRows = array_slice($preview['raw_lines'], 0, 10);

        return view('casemix.imports.mapping', compact('import', 'preview', 'targetFieldGroups', 'sampleRows'));
    }

    public function saveMapping(SaveCasemixMappingRequest $request, CasemixImport $import): RedirectResponse
    {
        $updated = $this->parserService->applyManualMapping(
            import: $import,
            mappings: $request->input('mappings', []),
            saveAsProfile: $request->boolean('save_as_profile'),
            profileName: $request->input('profile_name'),
            customDelimiter: $request->input('custom_delimiter'),
            hasHeader: $request->has('has_header') ? $request->boolean('has_header') : null,
            actor: $request->user()
        );

        AuditService::log(
            AuditAction::UPDATE,
            'casemix_parser',
            "Memperbarui mapping kolom manual untuk import {$updated->import_code}",
            $updated
        );

        return redirect()
            ->route('casemix.imports.preview', $updated)
            ->with('success', 'Mapping kolom berhasil disimpan. Periksa preview lalu jalankan proses parsing.');
    }

    public function process(Request $request, CasemixImport $import): RedirectResponse
    {
        $runSync = $request->boolean('sync', true) || $import->total_lines <= 2000;
        $updated = $this->parserService->dispatchProcessing($import, $runSync);

        $message = $updated->status === 'queued'
            ? "Import {$updated->import_code} masuk antrean Laravel Queue untuk diproses bertahap."
            : "Parsing selesai: {$updated->valid_count} valid, {$updated->warning_count} warning, {$updated->error_count} error.";

        return redirect()
            ->route('casemix.imports.show', $updated)
            ->with($updated->error_count > 0 ? 'warning' : 'success', $message);
    }

    public function show(Request $request, CasemixImport $import): View
    {
        $statusFilter = strtoupper((string) $request->input('status', 'ALL'));
        $search = trim((string) $request->input('search', ''));

        $recordsQuery = $import->records()
            ->with(['claim.analysis', 'parsingErrors'])
            ->when(in_array($statusFilter, ['VALID', 'WARNING', 'ERROR'], true), fn ($q) => $q->where('validation_status', $statusFilter))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('claim_key', 'like', "%{$search}%")
                        ->orWhereHas('claim', fn ($c) => $c->where('nama_pasien', 'like', "%{$search}%")
                            ->orWhere('kode_inacbg', 'like', "%{$search}%")
                            ->orWhere('diagnosis_utama', 'like', "%{$search}%"));
                });
            })
            ->orderBy('row_number');

        $records = $recordsQuery->paginate(20)->withQueryString();

        $topErrors = $import->parsingErrors()
            ->selectRaw('error_code, severity, COUNT(*) as total, MIN(message) as sample_message')
            ->groupBy('error_code', 'severity')
            ->orderByDesc('total')
            ->get();

        return view('casemix.imports.show', compact('import', 'records', 'statusFilter', 'search', 'topErrors'));
    }

    public function recordDetail(CasemixImport $import, CasemixImportRecord $record): View
    {
        abort_unless($record->casemix_import_id === $import->id, 404);

        $record->load(['rawData', 'claim.analysis', 'parsingErrors']);
        $targetFieldGroups = TxtRecordMapper::TARGET_FIELDS;

        return view('casemix.imports.record-detail', compact('import', 'record', 'targetFieldGroups'));
    }

    public function downloadReport(Request $request, CasemixImport $import): StreamedResponse|Response
    {
        $format = strtolower((string) $request->input('format', 'csv'));

        if ($format === 'pdf') {
            $import->load(['uploader:id,name', 'profile:id,name']);
            $topErrors = $import->parsingErrors()
                ->selectRaw('error_code, severity, COUNT(*) as total, MIN(message) as sample_message')
                ->groupBy('error_code', 'severity')
                ->orderByDesc('total')
                ->get();
            $sampleClaims = $import->claims()->with('analysis')->limit(50)->get();

            $pdf = Pdf::loadView('casemix.imports.report-pdf', compact('import', 'topErrors', 'sampleClaims'))
                ->setPaper('a4', 'landscape');

            return $pdf->download("laporan-parsing-{$import->import_code}.pdf");
        }

        $filename = "laporan-parsing-{$import->import_code}.csv";

        return response()->streamDownload(function () use ($import): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Baris TXT',
                'Status Validasi',
                'Nomor SEP',
                'Nomor Kartu',
                'Nama Pasien',
                'Jenis Pelayanan',
                'Tgl Masuk',
                'Tgl Keluar',
                'Diagnosis Utama',
                'Kode INA-CBG',
                'Severity',
                'Tarif INA-CBG',
                'Tarif RS',
                'Skor Risiko Pending',
                'Level Risiko',
                'Pesan Validasi',
            ]);

            $import->records()
                ->with(['claim.analysis', 'parsingErrors'])
                ->orderBy('row_number')
                ->chunk(200, function ($records) use ($out): void {
                    foreach ($records as $rec) {
                        $claim = $rec->claim;
                        $analysis = $claim?->analysis;
                        $messages = $rec->parsingErrors->pluck('message')->implode(' | ');

                        fputcsv($out, [
                            $rec->row_number,
                            $rec->validation_status,
                            $claim?->nomor_sep ?? $rec->claim_key ?? '',
                            $claim?->nomor_kartu ?? '',
                            $claim?->nama_pasien ?? '',
                            $claim?->jenis_pelayanan ?? '',
                            $claim?->tanggal_masuk?->format('Y-m-d') ?? '',
                            $claim?->tanggal_keluar?->format('Y-m-d') ?? '',
                            $claim?->diagnosis_utama ?? '',
                            $claim?->kode_inacbg ?? '',
                            $claim?->severity_level ?? '',
                            $claim?->tarif_inacbg ?? '',
                            $claim?->tarif_rs ?? '',
                            $analysis?->pending_risk_score ?? '',
                            $analysis?->pending_risk_level ?? '',
                            $messages,
                        ]);
                    }
                });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function profiles(): View
    {
        $profiles = CasemixParserProfile::query()
            ->with(['columnMappings', 'creator:id,name'])
            ->orderByDesc('is_system')
            ->orderByDesc('id')
            ->get();

        return view('casemix.profiles.index', compact('profiles'));
    }

    public function destroyProfile(CasemixParserProfile $profile): RedirectResponse
    {
        if ($profile->is_system) {
            return back()->with('error', 'Profil bawaan sistem tidak dapat dihapus.');
        }

        $profile->delete();

        return back()->with('success', "Profil parser '{$profile->name}' berhasil dihapus.");
    }
}
