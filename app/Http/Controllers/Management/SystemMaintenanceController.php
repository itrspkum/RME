<?php

namespace App\Http\Controllers\Management;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Models\SimrsApiToken;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SystemMaintenanceController extends Controller
{
    public function index(): View
    {
        $tokens = SimrsApiToken::query()->with('user:id,name,username')->latest()->get();
        $tables = collect(Schema::getTables())->map(function ($table) {
            $name = $table['name'];

            return [
                'name' => $name,
                'rows' => DB::table($name)->count(),
            ];
        })->sortBy('name')->values();

        return view('management.system.index', [
            'tokens' => $tokens,
            'tables' => $tables,
        ]);
    }

    public function createToken(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'abilities' => ['nullable', 'array'],
            'expires_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ]);

        $plainToken = 'SIMRS-'.Str::upper(Str::random(32));

        $token = SimrsApiToken::query()->create([
            'name' => $validated['name'],
            'token_hash' => hash('sha256', $plainToken),
            'user_id' => $request->user()->id,
            'abilities' => $validated['abilities'] ?? ['*'],
            'expires_at' => ! empty($validated['expires_days']) ? now()->addDays((int) $validated['expires_days']) : null,
            'is_active' => true,
        ]);

        AuditService::log(AuditAction::CREATE, 'SimrsApiToken', "Membuat token API SIMRS: {$token->name}", $token);

        return back()->with('generated_api_token', $plainToken)
            ->with('success', 'Token API SIMRS berhasil dibuat. Salin token sekarang karena tidak ditampilkan ulang.');
    }

    public function revokeToken(SimrsApiToken $token): RedirectResponse
    {
        $token->update(['is_active' => false]);
        AuditService::log(AuditAction::UPDATE, 'SimrsApiToken', "Menonaktifkan token API SIMRS: {$token->name}", $token);

        return back()->with('success', "Token {$token->name} berhasil dinonaktifkan.");
    }

    public function downloadDatabaseBackup(): StreamedResponse
    {
        $filename = 'backup_emr_simrs_'.now()->format('Ymd_His').'.sql';
        AuditService::log('export', 'DatabaseBackup', "Mengunduh backup SQL database: {$filename}");

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "-- SIMRS EMR SQL BACKUP\n-- Generated: ".now()->toDateTimeString()."\nSET FOREIGN_KEY_CHECKS=0;\n\n");
            $tables = Schema::getTables();
            foreach ($tables as $t) {
                $name = $t['name'];
                fwrite($out, "-- Table: {$name}\n");
                $rows = DB::table($name)->get();
                foreach ($rows as $row) {
                    $arr = (array) $row;
                    $cols = implode('`,`', array_keys($arr));
                    $vals = implode(', ', array_map(function ($v) {
                        if ($v === null) {
                            return 'NULL';
                        }
                        if (is_bool($v)) {
                            return $v ? '1' : '0';
                        }

                        return "'".str_replace(["\\", "'", "\r", "\n"], ["\\\\", "\\'", '\\r', '\\n'], (string) $v)."'";
                    }, array_values($arr)));
                    fwrite($out, "INSERT INTO `{$name}` (`{$cols}`) VALUES ({$vals});\n");
                }
                fwrite($out, "\n");
            }
            fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($out);
        }, $filename, ['Content-Type' => 'application/sql; charset=UTF-8']);
    }
}
