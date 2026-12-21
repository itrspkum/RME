<?php

namespace App\Http\Controllers\Master;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\IcdCodeRequest;
use App\Http\Requests\Master\ImportIcdCsvRequest;
use App\Models\Icd10Code;
use App\Models\Icd9cmCode;
use App\Services\AuditService;
use App\Services\MasterDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IcdCodeController extends Controller
{
    public function __construct(private readonly MasterDataService $masterService)
    {
    }

    public function index(Request $request): View
    {
        $tab = $request->input('tab') === 'icd9cm' ? 'icd9cm' : 'icd10';
        $search = trim((string) $request->input('search'));

        $modelClass = $this->resolveModel($tab);

        $codes = $modelClass::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name_en', 'like', "%{$search}%")
                        ->orWhere('name_id', 'like', "%{$search}%")
                        ->orWhere('chapter', 'like', "%{$search}%");
                });
            })
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        $icd10Count = Icd10Code::query()->count();
        $icd9cmCount = Icd9cmCode::query()->count();

        return view('master.icd.index', compact('tab', 'codes', 'search', 'icd10Count', 'icd9cmCount'));
    }

    public function store(IcdCodeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $tab = $data['type'];
        unset($data['type']);

        $modelClass = $this->resolveModel($tab);

        $this->masterService->createRecord(
            $modelClass,
            $data,
            'master_' . $tab,
            "Menambahkan kode " . strtoupper($tab) . ": {$data['code']}"
        );

        return redirect()->route('master.icd.index', ['tab' => $tab])
            ->with('success', 'Kode ' . strtoupper($tab) . " {$data['code']} berhasil ditambahkan.");
    }

    public function update(IcdCodeRequest $request, int $id): RedirectResponse
    {
        $data = $request->validated();
        $tab = $data['type'];
        unset($data['type']);

        $modelClass = $this->resolveModel($tab);
        $record = $modelClass::query()->findOrFail($id);

        $this->masterService->updateRecord(
            $record,
            $data,
            'master_' . $tab,
            "Memperbarui kode " . strtoupper($tab) . ": {$record->code}"
        );

        return redirect()->route('master.icd.index', ['tab' => $tab])
            ->with('success', 'Kode ' . strtoupper($tab) . " {$data['code']} berhasil diperbarui.");
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $tab = $request->input('type') === 'icd9cm' ? 'icd9cm' : 'icd10';
        $modelClass = $this->resolveModel($tab);
        $record = $modelClass::query()->findOrFail($id);
        $code = $record->code;

        $this->masterService->deleteRecord(
            $record,
            'master_' . $tab,
            "Menghapus kode " . strtoupper($tab) . ": {$code}"
        );

        return redirect()->route('master.icd.index', ['tab' => $tab])
            ->with('success', 'Kode ' . strtoupper($tab) . " {$code} berhasil dihapus.");
    }

    public function import(ImportIcdCsvRequest $request): RedirectResponse
    {
        $tab = $request->validated('type');
        $modelClass = $this->resolveModel($tab);
        $path = $request->file('csv_file')->getRealPath();

        $imported = 0;
        DB::transaction(function () use ($path, $modelClass, &$imported): void {
            $handle = fopen($path, 'rb');
            if (! $handle) {
                return;
            }

            try {
                while (($row = fgetcsv($handle)) !== false) {
                    if (count($row) < 2) {
                        continue;
                    }

                    $code = strtoupper(trim((string) $row[0]));
                    $nameEn = trim((string) $row[1]);
                    $nameId = isset($row[2]) ? trim((string) $row[2]) : null;
                    $chapter = isset($row[3]) ? trim((string) $row[3]) : null;

                    if ($code === '' || $nameEn === '' || strtolower($code) === 'code') {
                        continue;
                    }

                    $modelClass::query()->updateOrCreate(
                        ['code' => $code],
                        [
                            'name_en' => $nameEn,
                            'name_id' => $nameId !== '' ? $nameId : null,
                            'chapter' => $chapter !== '' ? $chapter : null,
                            'is_active' => true,
                        ]
                    );
                    $imported++;
                }
            } finally {
                fclose($handle);
            }
        });

        AuditService::log(
            AuditAction::CREATE,
            'master_' . $tab,
            "Import CSV {$imported} kode " . strtoupper($tab)
        );

        return redirect()->route('master.icd.index', ['tab' => $tab])
            ->with('success', "Berhasil mengimpor {$imported} kode " . strtoupper($tab) . '.');
    }

    /**
     * @return class-string<Icd10Code|Icd9cmCode>
     */
    private function resolveModel(string $tab): string
    {
        return $tab === 'icd9cm' ? Icd9cmCode::class : Icd10Code::class;
    }
}
