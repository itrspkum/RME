<?php

use App\Http\Controllers\Api\SimrsApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', [SimrsApiController::class, 'health']);

    Route::middleware('simrs.api')->group(function () {
        Route::get('/executive-summary', [SimrsApiController::class, 'executiveSummary'])->middleware('simrs.api:dashboard:read');
        Route::get('/patients', [SimrsApiController::class, 'patients'])->middleware('simrs.api:patients:read');
        Route::get('/beds', [SimrsApiController::class, 'beds'])->middleware('simrs.api:beds:read');
        Route::get('/pharmacy/stocks', [SimrsApiController::class, 'pharmacyStocks'])->middleware('simrs.api:pharmacy:read');
        Route::get('/finance/summary', [SimrsApiController::class, 'financeSummary'])->middleware('simrs.api:finance:read');
    });
});
