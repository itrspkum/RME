<?php

namespace App\Providers;

use App\Models\Icd10Code;
use App\Models\Icd9cmCode;
use App\Models\LaboratoryTest;
use App\Models\MedicalAction;
use App\Models\Medication;
use App\Models\RadiologyTest;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
        Paginator::useBootstrapFive();

        View::composer('emr.partials._clinical_orders', function ($view): void {
            $data = $view->getData();
            $encounter = $data['encounter'] ?? null;

            if ($encounter) {
                $encounter->loadMissing([
                    'diagnosis.details',
                    'procedures.performedBy:id,name',
                    'prescriptions.details',
                    'laboratoryOrders.results',
                    'radiologyOrders.results',
                ]);
            }

            $view->with([
                'catalogIcd10' => Icd10Code::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name_en', 'name_id']),
                'catalogIcd9cm' => Icd9cmCode::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name_en', 'name_id']),
                'catalogActions' => MedicalAction::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'icd9cm_code', 'name', 'tariff']),
                'catalogMedications' => Medication::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name', 'strength', 'unit', 'stock', 'price']),
                'catalogLabTests' => LaboratoryTest::query()->where('is_active', true)->orderBy('category')->orderBy('name')->get(['id', 'code', 'name', 'category', 'tariff']),
                'catalogRadTests' => RadiologyTest::query()->where('is_active', true)->orderBy('modality')->orderBy('name')->get(['id', 'code', 'name', 'modality', 'tariff']),
            ]);
        });
    }
}
