<?php

namespace App\Traits;

use App\Services\MasterDataService;
use Illuminate\Database\Eloquent\Model;

trait AuditsMasterCrud
{
    /**
     * @param  class-string<Model>  $modelClass
     */
    protected function storeWithAudit(string $modelClass, array $data, string $module, string $label, string $nameField = 'name'): Model
    {
        $display = $data[$nameField] ?? ($data['code'] ?? 'baru');

        return app(MasterDataService::class)->createRecord(
            $modelClass,
            [
                ...$data,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ],
            $module,
            "Menambah {$label}: {$display}"
        );
    }

    protected function updateWithAudit(Model $record, array $data, string $module, string $label, string $nameField = 'name'): Model
    {
        $display = $record->{$nameField} ?? $record->getKey();

        return app(MasterDataService::class)->updateRecord(
            $record,
            [
                ...$data,
                'is_active' => (bool) ($data['is_active'] ?? ($record->is_active ?? true)),
            ],
            $module,
            "Memperbarui {$label}: {$display}"
        );
    }

    protected function deleteWithAudit(Model $record, string $module, string $label, string $nameField = 'name'): void
    {
        $display = $record->{$nameField} ?? $record->getKey();

        app(MasterDataService::class)->deleteRecord(
            $record,
            $module,
            "Menghapus {$label}: {$display}"
        );
    }
}
