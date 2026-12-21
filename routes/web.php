<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Casemix\CasemixAnalyzerController;
use App\Http\Controllers\Casemix\CasemixTxtImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Emr\ClinicalOrderController;
use App\Http\Controllers\Emr\IgdEmrController;
use App\Http\Controllers\Emr\InpatientEmrController;
use App\Http\Controllers\Emr\OutpatientEmrController;
use App\Http\Controllers\Management\AiAnalyticsController;
use App\Http\Controllers\Management\CasemixManagementController;
use App\Http\Controllers\Management\ExecutiveDashboardController;
use App\Http\Controllers\Management\FinanceManagementController;
use App\Http\Controllers\Management\InpatientManagementController;
use App\Http\Controllers\Management\IntegrationManagementController;
use App\Http\Controllers\Management\NotificationCenterController;
use App\Http\Controllers\Management\OperationsManagementController;
use App\Http\Controllers\Management\PatientReportController;
use App\Http\Controllers\Management\PharmacyManagementController;
use App\Http\Controllers\Management\SupportAnalyticsController;
use App\Http\Controllers\Management\SystemMaintenanceController;
use App\Http\Controllers\Master\DoctorController;
use App\Http\Controllers\Master\HealthcareFacilityController;
use App\Http\Controllers\Master\IcdCodeController;
use App\Http\Controllers\Master\LaboratoryTestController;
use App\Http\Controllers\Master\MasterHubController;
use App\Http\Controllers\Master\MedicalActionController;
use App\Http\Controllers\Master\MedicationController;
use App\Http\Controllers\Master\PatientController;
use App\Http\Controllers\Master\PolyclinicController;
use App\Http\Controllers\Master\PractitionerController;
use App\Http\Controllers\Master\RadiologyTestController;
use App\Http\Controllers\Master\RoomController;
use App\Http\Controllers\MedicalDocumentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SatusehatController;
use App\Http\Controllers\Support\LaboratoryController;
use App\Http\Controllers\Support\PharmacyController;
use App\Http\Controllers\Support\RadiologyController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active.user', 'session.timeout'])->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');
    Route::get('/dashboard/stats', [DashboardController::class, 'stats'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard.stats');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::prefix('registrations')->name('registrations.')->group(function () {
        Route::middleware('permission:registration.manage')->group(function () {
            Route::get('/create', [RegistrationController::class, 'create'])->name('create');
            Route::post('/', [RegistrationController::class, 'store'])->name('store');
            Route::patch('/{registration}/status', [RegistrationController::class, 'updateStatus'])->name('status.update');
        });

        Route::middleware('permission:registration.view')->group(function () {
            Route::get('/', [RegistrationController::class, 'index'])->name('index');
            Route::get('/queue', [RegistrationController::class, 'queueBoard'])->name('queue');
            Route::get('/{registration}', [RegistrationController::class, 'show'])->name('show');
        });
    });

    Route::prefix('emr/outpatient')->name('emr.outpatient.')->group(function () {
        Route::middleware('permission:emr.outpatient.view')->group(function () {
            Route::get('/', [OutpatientEmrController::class, 'index'])->name('index');
            Route::get('/patient/{patient}/history', [OutpatientEmrController::class, 'history'])->name('history');
            Route::get('/{encounter}', [OutpatientEmrController::class, 'show'])->name('show');
        });

        Route::middleware('permission:emr.outpatient.write')->group(function () {
            Route::put('/{encounter}', [OutpatientEmrController::class, 'save'])->name('save');
        });

        Route::middleware('permission:emr.sign')->group(function () {
            Route::post('/{encounter}/sign', [OutpatientEmrController::class, 'sign'])->name('sign');
        });
    });

    Route::prefix('emr/igd')->name('emr.igd.')->group(function () {
        Route::middleware('permission:emr.igd.view')->group(function () {
            Route::get('/', [IgdEmrController::class, 'index'])->name('index');
            Route::get('/{encounter}', [IgdEmrController::class, 'show'])->name('show');
        });

        Route::middleware('permission:emr.igd.write')->group(function () {
            Route::put('/{encounter}/triage', [IgdEmrController::class, 'saveTriage'])->name('triage');
            Route::put('/{encounter}/assessment', [IgdEmrController::class, 'saveAssessment'])->name('assessment');
            Route::post('/{encounter}/observations', [IgdEmrController::class, 'storeObservation'])->name('observations.store');
            Route::put('/{encounter}/disposition', [IgdEmrController::class, 'saveDisposition'])->name('disposition');
        });

        Route::middleware('permission:emr.sign')->group(function () {
            Route::post('/{encounter}/sign', [IgdEmrController::class, 'sign'])->name('sign');
        });
    });

    Route::prefix('emr/inpatient')->name('emr.inpatient.')->group(function () {
        Route::middleware('permission:emr.inpatient.view')->group(function () {
            Route::get('/', [InpatientEmrController::class, 'index'])->name('index');
            Route::get('/{encounter}', [InpatientEmrController::class, 'show'])->name('show');
        });

        Route::middleware('permission:emr.inpatient.write')->group(function () {
            Route::put('/{encounter}/assessment', [InpatientEmrController::class, 'saveAssessment'])->name('assessment');
            Route::post('/{encounter}/cppt', [InpatientEmrController::class, 'storeCppt'])->name('cppt.store');
            Route::post('/{encounter}/instructions', [InpatientEmrController::class, 'storeInstruction'])->name('instructions.store');
            Route::patch('/instructions/{instruction}/toggle', [InpatientEmrController::class, 'toggleInstruction'])->name('instructions.toggle');
            Route::post('/{encounter}/vitals', [InpatientEmrController::class, 'storeVital'])->name('vitals.store');
            Route::post('/{encounter}/medications', [InpatientEmrController::class, 'storeMedication'])->name('medications.store');
            Route::post('/{encounter}/discharge', [InpatientEmrController::class, 'discharge'])->name('discharge');
        });

        Route::middleware('permission:emr.sign')->group(function () {
            Route::patch('/cppt/{cppt}/verify', [InpatientEmrController::class, 'verifyCppt'])->name('cppt.verify');
        });
    });

    Route::prefix('emr/orders')->name('emr.orders.')->middleware('permission:emr.outpatient.write|emr.igd.write|emr.inpatient.write')->group(function () {
        Route::post('/{encounter}/diagnoses', [ClinicalOrderController::class, 'storeDiagnosis'])->name('diagnoses.store');
        Route::delete('/diagnoses/{detail}', [ClinicalOrderController::class, 'destroyDiagnosis'])->name('diagnoses.destroy');
        Route::post('/{encounter}/procedures', [ClinicalOrderController::class, 'storeProcedure'])->name('procedures.store');
        Route::delete('/procedures/{procedure}', [ClinicalOrderController::class, 'destroyProcedure'])->name('procedures.destroy');
        Route::post('/{encounter}/prescriptions', [ClinicalOrderController::class, 'storePrescription'])->name('prescriptions.store');
        Route::post('/{encounter}/lab', [ClinicalOrderController::class, 'storeLabOrder'])->name('lab.store');
        Route::post('/{encounter}/radiology', [ClinicalOrderController::class, 'storeRadiologyOrder'])->name('radiology.store');
    });

    Route::prefix('support')->name('support.')->group(function () {
        Route::prefix('pharmacy')->name('pharmacy.')->middleware('permission:support.pharmacy.manage')->group(function () {
            Route::get('/', [PharmacyController::class, 'index'])->name('index');
            Route::get('/{prescription}', [PharmacyController::class, 'show'])->name('show');
            Route::patch('/{prescription}/verify', [PharmacyController::class, 'verify'])->name('verify');
            Route::post('/{prescription}/dispense', [PharmacyController::class, 'dispense'])->name('dispense');
            Route::patch('/{prescription}/cancel', [PharmacyController::class, 'cancel'])->name('cancel');
        });

        Route::prefix('lab')->name('lab.')->middleware('permission:support.lab.manage')->group(function () {
            Route::get('/', [LaboratoryController::class, 'index'])->name('index');
            Route::get('/{order}', [LaboratoryController::class, 'show'])->name('show');
            Route::patch('/{order}/take-sample', [LaboratoryController::class, 'takeSample'])->name('take-sample');
            Route::put('/{order}/results', [LaboratoryController::class, 'saveResults'])->name('results.save');
        });

        Route::prefix('radiology')->name('radiology.')->middleware('permission:support.radiology.manage')->group(function () {
            Route::get('/', [RadiologyController::class, 'index'])->name('index');
            Route::get('/{order}', [RadiologyController::class, 'show'])->name('show');
            Route::patch('/{order}/start', [RadiologyController::class, 'startExam'])->name('start');
            Route::put('/{order}/results', [RadiologyController::class, 'saveResults'])->name('results.save');
        });
    });

    Route::prefix('documents')->name('documents.')->group(function () {
        Route::middleware('permission:documents.view')->group(function () {
            Route::get('/', [MedicalDocumentController::class, 'index'])->name('index');
            Route::get('/encounter/{encounter}/summary', [MedicalDocumentController::class, 'openForEncounter'])->name('encounter.summary');
            Route::get('/summaries/{summary}', [MedicalDocumentController::class, 'showSummary'])->name('summaries.show');
            Route::put('/summaries/{summary}', [MedicalDocumentController::class, 'updateSummary'])->name('summaries.update');
            Route::get('/summaries/{summary}/pdf', [MedicalDocumentController::class, 'downloadSummaryPdf'])->name('summaries.pdf');
            Route::post('/encounter/{encounter}/issue', [MedicalDocumentController::class, 'storeDocument'])->name('issue');
            Route::get('/{document}/pdf', [MedicalDocumentController::class, 'downloadDocumentPdf'])->name('pdf');
            Route::get('/lab/{order}/pdf', [MedicalDocumentController::class, 'downloadLabPdf'])->name('lab.pdf');
            Route::get('/radiology/{order}/pdf', [MedicalDocumentController::class, 'downloadRadiologyPdf'])->name('radiology.pdf');
        });

        Route::middleware('permission:casemix.verify')->group(function () {
            Route::patch('/summaries/{summary}/casemix', [MedicalDocumentController::class, 'verifyCasemix'])->name('summaries.casemix');
        });

        Route::middleware('permission:emr.sign')->group(function () {
            Route::post('/summaries/{summary}/finalize', [MedicalDocumentController::class, 'finalizeSummary'])->name('summaries.finalize');
        });
    });

    Route::prefix('casemix')->name('casemix.')->middleware('permission:casemix.verify')->group(function () {
        Route::get('/imports', [CasemixTxtImportController::class, 'index'])->name('imports.index');
        Route::post('/imports', [CasemixTxtImportController::class, 'store'])->name('imports.store');
        Route::get('/imports/{import}/preview', [CasemixTxtImportController::class, 'preview'])->name('imports.preview');
        Route::get('/imports/{import}/mapping', [CasemixTxtImportController::class, 'mapping'])->name('imports.mapping');
        Route::post('/imports/{import}/mapping', [CasemixTxtImportController::class, 'saveMapping'])->name('imports.mapping.save');
        Route::post('/imports/{import}/process', [CasemixTxtImportController::class, 'process'])->name('imports.process');
        Route::get('/imports/{import}', [CasemixTxtImportController::class, 'show'])->name('imports.show');
        Route::get('/imports/{import}/records/{record}', [CasemixTxtImportController::class, 'recordDetail'])->name('imports.records.show');
        Route::get('/imports/{import}/report', [CasemixTxtImportController::class, 'downloadReport'])->name('imports.report');

        Route::get('/profiles', [CasemixTxtImportController::class, 'profiles'])->name('profiles.index');
        Route::delete('/profiles/{profile}', [CasemixTxtImportController::class, 'destroyProfile'])->name('profiles.destroy');

        Route::get('/analysis', [CasemixAnalyzerController::class, 'index'])->name('analysis.index');
        Route::get('/analysis/claims/{claim}', [CasemixAnalyzerController::class, 'show'])->name('analysis.show');
    });

    Route::prefix('satusehat')->name('satusehat.')->group(function () {
        Route::middleware('permission:satusehat.view')->group(function () {
            Route::get('/', [SatusehatController::class, 'index'])->name('index');
        });

        Route::middleware('permission:satusehat.manage')->group(function () {
            Route::get('/config', [SatusehatController::class, 'configuration'])->name('config');
            Route::put('/config', [SatusehatController::class, 'updateConfiguration'])->name('config.update');
            Route::post('/test-connection', [SatusehatController::class, 'testConnection'])->name('test-connection');
            Route::post('/encounters/{encounter}/sync', [SatusehatController::class, 'syncEncounter'])->name('encounters.sync');
            Route::post('/patients/{patient}/lookup-ihs', [SatusehatController::class, 'lookupPatientIhs'])->name('patients.lookup-ihs');
            Route::post('/doctors/{doctor}/lookup-ihs', [SatusehatController::class, 'lookupDoctorIhs'])->name('doctors.lookup-ihs');
            Route::post('/logs/{log}/retry', [SatusehatController::class, 'retryLog'])->name('logs.retry');
            Route::post('/logs/retry-all', [SatusehatController::class, 'retryAllFailed'])->name('logs.retry-all');
        });
    });

    Route::prefix('master')->name('master.')->group(function () {
        Route::middleware('permission:master.view')->group(function () {
            Route::get('/', [MasterHubController::class, 'index'])->name('index');

            Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
            Route::get('/patients/search', [PatientController::class, 'search'])->name('patients.search');
            Route::get('/patients/{patient}', [PatientController::class, 'show'])->name('patients.show');

            Route::get('/doctors', [DoctorController::class, 'index'])->name('doctors.index');
            Route::get('/practitioners', [PractitionerController::class, 'index'])->name('practitioners.index');
            Route::get('/polyclinics', [PolyclinicController::class, 'index'])->name('polyclinics.index');
            Route::get('/rooms', [RoomController::class, 'index'])->name('rooms.index');
            Route::get('/facilities', [HealthcareFacilityController::class, 'index'])->name('facilities.index');
            Route::get('/medications', [MedicationController::class, 'index'])->name('medications.index');
            Route::get('/actions', [MedicalActionController::class, 'index'])->name('actions.index');
            Route::get('/icd', [IcdCodeController::class, 'index'])->name('icd.index');
            Route::get('/lab-tests', [LaboratoryTestController::class, 'index'])->name('lab-tests.index');
            Route::get('/radiology-tests', [RadiologyTestController::class, 'index'])->name('radiology-tests.index');
        });

        Route::middleware('permission:master.manage|registration.manage')->group(function () {
            Route::post('/patients', [PatientController::class, 'store'])->name('patients.store');
            Route::put('/patients/{patient}', [PatientController::class, 'update'])->name('patients.update');
        });

        Route::middleware('permission:master.manage|support.pharmacy.manage')->group(function () {
            Route::post('/medications', [MedicationController::class, 'store'])->name('medications.store');
            Route::put('/medications/{medication}', [MedicationController::class, 'update'])->name('medications.update');
        });

        Route::middleware('permission:master.manage|support.lab.manage')->group(function () {
            Route::post('/lab-tests', [LaboratoryTestController::class, 'store'])->name('lab-tests.store');
            Route::put('/lab-tests/{labTest}', [LaboratoryTestController::class, 'update'])->name('lab-tests.update');
        });

        Route::middleware('permission:master.manage|support.radiology.manage')->group(function () {
            Route::post('/radiology-tests', [RadiologyTestController::class, 'store'])->name('radiology-tests.store');
            Route::put('/radiology-tests/{radiologyTest}', [RadiologyTestController::class, 'update'])->name('radiology-tests.update');
        });

        Route::middleware('permission:master.manage')->group(function () {
            Route::delete('/patients/{patient}', [PatientController::class, 'destroy'])->name('patients.destroy');
            Route::delete('/medications/{medication}', [MedicationController::class, 'destroy'])->name('medications.destroy');
            Route::delete('/lab-tests/{labTest}', [LaboratoryTestController::class, 'destroy'])->name('lab-tests.destroy');
            Route::delete('/radiology-tests/{radiologyTest}', [RadiologyTestController::class, 'destroy'])->name('radiology-tests.destroy');

            Route::post('/doctors', [DoctorController::class, 'store'])->name('doctors.store');
            Route::put('/doctors/{doctor}', [DoctorController::class, 'update'])->name('doctors.update');
            Route::delete('/doctors/{doctor}', [DoctorController::class, 'destroy'])->name('doctors.destroy');

            Route::post('/practitioners', [PractitionerController::class, 'store'])->name('practitioners.store');
            Route::put('/practitioners/{practitioner}', [PractitionerController::class, 'update'])->name('practitioners.update');
            Route::delete('/practitioners/{practitioner}', [PractitionerController::class, 'destroy'])->name('practitioners.destroy');

            Route::post('/polyclinics', [PolyclinicController::class, 'store'])->name('polyclinics.store');
            Route::put('/polyclinics/{polyclinic}', [PolyclinicController::class, 'update'])->name('polyclinics.update');
            Route::delete('/polyclinics/{polyclinic}', [PolyclinicController::class, 'destroy'])->name('polyclinics.destroy');

            Route::post('/rooms', [RoomController::class, 'store'])->name('rooms.store');
            Route::put('/rooms/{room}', [RoomController::class, 'update'])->name('rooms.update');
            Route::delete('/rooms/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');

            Route::post('/facilities', [HealthcareFacilityController::class, 'store'])->name('facilities.store');
            Route::put('/facilities/{facility}', [HealthcareFacilityController::class, 'update'])->name('facilities.update');
            Route::delete('/facilities/{facility}', [HealthcareFacilityController::class, 'destroy'])->name('facilities.destroy');

            Route::post('/actions', [MedicalActionController::class, 'store'])->name('actions.store');
            Route::put('/actions/{action}', [MedicalActionController::class, 'update'])->name('actions.update');
            Route::delete('/actions/{action}', [MedicalActionController::class, 'destroy'])->name('actions.destroy');

            Route::post('/icd', [IcdCodeController::class, 'store'])->name('icd.store');
            Route::post('/icd/import', [IcdCodeController::class, 'import'])->name('icd.import');
            Route::put('/icd/{id}', [IcdCodeController::class, 'update'])->name('icd.update');
            Route::delete('/icd/{id}', [IcdCodeController::class, 'destroy'])->name('icd.destroy');
        });
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('permission:users.view')->group(function () {
            Route::get('/users', [UserController::class, 'index'])->name('users.index');
        });

        Route::middleware('permission:users.manage')->group(function () {
            Route::post('/users', [UserController::class, 'store'])->name('users.store');
            Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
            Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
            Route::patch('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');
            Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
        });

        Route::middleware('permission:roles.manage')->group(function () {
            Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
            Route::put('/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('roles.permissions.update');
        });

        Route::middleware('permission:audit.view')->group(function () {
            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        });
    });

    Route::prefix('management')->name('management.')->group(function () {
        Route::get('/executive', [ExecutiveDashboardController::class, 'index'])
            ->middleware('permission:executive.dashboard.view')
            ->name('executive.index');
        Route::get('/executive/stats', [ExecutiveDashboardController::class, 'statsJson'])
            ->middleware('permission:executive.dashboard.view')
            ->name('executive.stats');
        Route::get('/executive/export', [ExecutiveDashboardController::class, 'export'])
            ->middleware('permission:executive.dashboard.view')
            ->name('executive.export');

        Route::prefix('reports/patients')->name('reports.patients.')->middleware('permission:reports.patients.view')->group(function () {
            Route::get('/', [PatientReportController::class, 'index'])->name('index');
            Route::get('/export', [PatientReportController::class, 'export'])->name('export');
            Route::get('/{encounter}', [PatientReportController::class, 'show'])->name('show');
        });

        Route::prefix('inpatient')->name('inpatient.')->middleware('permission:inpatient.monitor.view')->group(function () {
            Route::get('/', [InpatientManagementController::class, 'index'])->name('index');
            Route::get('/export', [InpatientManagementController::class, 'export'])->name('export');
            Route::middleware('permission:inpatient.bed.manage')->group(function () {
                Route::post('/{inpatientRecord}/transfer', [InpatientManagementController::class, 'transferRoom'])->name('transfer');
                Route::patch('/{inpatientRecord}/readiness', [InpatientManagementController::class, 'updateDischargeReadiness'])->name('readiness');
            });
        });

        Route::prefix('pharmacy')->name('pharmacy.')->middleware('permission:pharmacy.analytics.view')->group(function () {
            Route::get('/', [PharmacyManagementController::class, 'index'])->name('index');
            Route::get('/export', [PharmacyManagementController::class, 'export'])->name('export');
            Route::post('/transactions', [PharmacyManagementController::class, 'storeTransaction'])
                ->middleware('permission:pharmacy.inventory.manage|support.pharmacy.manage')
                ->name('transactions.store');
        });

        Route::prefix('finance')->name('finance.')->middleware('permission:finance.view')->group(function () {
            Route::get('/', [FinanceManagementController::class, 'index'])->name('index');
            Route::get('/export', [FinanceManagementController::class, 'export'])->name('export');
            Route::middleware('permission:finance.manage')->group(function () {
                Route::post('/transactions', [FinanceManagementController::class, 'storeTransaction'])->name('transactions.store');
                Route::post('/receivables/{receivable}/settle', [FinanceManagementController::class, 'settleReceivable'])->name('receivables.settle');
            });
        });

        Route::prefix('casemix')->name('casemix.')->middleware('permission:casemix.claims.view|casemix.verify')->group(function () {
            Route::get('/', [CasemixManagementController::class, 'index'])->name('index');
            Route::get('/export', [CasemixManagementController::class, 'export'])->name('export');
            Route::patch('/claims/{claim}/status', [CasemixManagementController::class, 'updateStatus'])
                ->middleware('permission:casemix.claims.manage|casemix.verify')
                ->name('claims.status');
        });

        Route::prefix('support')->name('support.')->middleware('permission:lab.analytics.view|radiology.analytics.view|support.lab.manage|support.radiology.manage')->group(function () {
            Route::get('/', [SupportAnalyticsController::class, 'index'])->name('index');
            Route::get('/export', [SupportAnalyticsController::class, 'export'])->name('export');
            Route::post('/lab/{result}/validate', [SupportAnalyticsController::class, 'validateLab'])
                ->middleware('permission:support.lab.manage|lab.analytics.view')
                ->name('lab.validate');
            Route::post('/radiology/{result}/read', [SupportAnalyticsController::class, 'markRadRead'])
                ->middleware('permission:support.radiology.manage|radiology.analytics.view')
                ->name('radiology.read');
        });

        Route::prefix('hr')->name('hr.')->middleware('permission:hr.view')->group(function () {
            Route::get('/', [OperationsManagementController::class, 'hrIndex'])->name('index');
            Route::get('/export', [OperationsManagementController::class, 'hrExport'])->name('export');
            Route::middleware('permission:hr.manage')->group(function () {
                Route::post('/employees', [OperationsManagementController::class, 'storeEmployee'])->name('employees.store');
                Route::post('/shifts-attendance', [OperationsManagementController::class, 'storeShiftOrAttendance'])->name('shifts-attendance.store');
            });
        });

        Route::prefix('assets')->name('assets.')->middleware('permission:assets.view')->group(function () {
            Route::get('/', [OperationsManagementController::class, 'assetsIndex'])->name('index');
            Route::get('/export', [OperationsManagementController::class, 'assetsExport'])->name('export');
            Route::middleware('permission:assets.manage')->group(function () {
                Route::post('/', [OperationsManagementController::class, 'storeAsset'])->name('store');
                Route::post('/{asset}/maintenance', [OperationsManagementController::class, 'storeMaintenance'])->name('maintenance.store');
                Route::post('/inventory/{item}/restock', [OperationsManagementController::class, 'restockInventory'])->name('inventory.restock');
            });
        });

        Route::prefix('referrals')->name('referrals.')->middleware('permission:referrals.view')->group(function () {
            Route::get('/', [OperationsManagementController::class, 'referralsIndex'])->name('index');
            Route::get('/export', [OperationsManagementController::class, 'referralsExport'])->name('export');
            Route::post('/', [OperationsManagementController::class, 'storeReferral'])
                ->middleware('permission:referrals.manage')
                ->name('store');
        });

        Route::prefix('quality')->name('quality.')->middleware('permission:quality.view')->group(function () {
            Route::get('/', [OperationsManagementController::class, 'qualityIndex'])->name('index');
            Route::get('/export', [OperationsManagementController::class, 'qualityExport'])->name('export');
            Route::post('/', [OperationsManagementController::class, 'storeQuality'])
                ->middleware('permission:quality.manage')
                ->name('store');
        });

        Route::prefix('integrations')->name('integrations.')->middleware('permission:integrations.view|satusehat.view')->group(function () {
            Route::get('/', [IntegrationManagementController::class, 'index'])->name('index');
            Route::get('/export', [IntegrationManagementController::class, 'export'])->name('export');
            Route::post('/satusehat/{log}/retry', [IntegrationManagementController::class, 'retrySatusehat'])
                ->middleware('permission:integrations.manage|satusehat.manage')
                ->name('satusehat.retry');
            Route::post('/bpjs/{log}/retry', [IntegrationManagementController::class, 'retryBpjs'])
                ->middleware('permission:integrations.manage')
                ->name('bpjs.retry');
        });

        Route::prefix('ai-analytics')->name('ai-analytics.')->middleware('permission:ai.analytics.view')->group(function () {
            Route::get('/', [AiAnalyticsController::class, 'index'])->name('index');
            Route::get('/export', [AiAnalyticsController::class, 'export'])->name('export');
        });

        Route::prefix('notifications')->name('notifications.')->middleware('permission:notifications.view')->group(function () {
            Route::get('/', [NotificationCenterController::class, 'index'])->name('index');
            Route::get('/summary', [NotificationCenterController::class, 'summaryJson'])->name('summary');
            Route::post('/scan', [NotificationCenterController::class, 'scan'])->name('scan');
            Route::patch('/{notification}/status', [NotificationCenterController::class, 'updateStatus'])
                ->middleware('permission:notifications.manage')
                ->name('status');
        });

        Route::prefix('system')->name('system.')->middleware('permission:system.backup')->group(function () {
            Route::get('/', [SystemMaintenanceController::class, 'index'])->name('index');
            Route::post('/tokens', [SystemMaintenanceController::class, 'createToken'])->name('tokens.store');
            Route::patch('/tokens/{token}/revoke', [SystemMaintenanceController::class, 'revokeToken'])->name('tokens.revoke');
            Route::get('/backup-sql', [SystemMaintenanceController::class, 'downloadDatabaseBackup'])->name('backup-sql');
        });
    });
});
