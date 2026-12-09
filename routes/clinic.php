<?php

use App\Http\Controllers\Admin\ClinicSettingController;
use App\Http\Controllers\Admin\DiagnosisController;
use App\Http\Controllers\Admin\DoctorAttendanceController;
use App\Http\Controllers\Admin\DoctorController;
use App\Http\Controllers\Admin\DoctorScheduleController;
use App\Http\Controllers\Admin\InsurancePolicyController;
use App\Http\Controllers\Admin\MedicalActionController;
use App\Http\Controllers\Admin\MedicineController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Admin\PatientTransferController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VisitController;
use App\Http\Controllers\Cashier\BillController;
use App\Http\Controllers\Cashier\PaymentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Doctor\ExaminationController;
use App\Http\Controllers\Doctor\QueueController;
use App\Http\Controllers\Insurance\ClaimController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('patients', PatientController::class)->except('show');
        Route::post('patients/{patient}/policies', [InsurancePolicyController::class, 'store'])->name('patients.policies.store');
        Route::put('policies/{policy}', [InsurancePolicyController::class, 'update'])->name('policies.update');
        Route::delete('policies/{policy}', [InsurancePolicyController::class, 'destroy'])->name('policies.destroy');

        Route::resource('doctors', DoctorController::class)->except('show');
        Route::post('doctors/{doctor}/schedules', [DoctorScheduleController::class, 'store'])->name('doctors.schedules.store');
        Route::put('schedules/{schedule}', [DoctorScheduleController::class, 'update'])->name('schedules.update');
        Route::delete('schedules/{schedule}', [DoctorScheduleController::class, 'destroy'])->name('schedules.destroy');

        Route::get('attendance', [DoctorAttendanceController::class, 'index'])->name('attendance.index');
        Route::patch('doctors/{doctor}/attendance', [DoctorAttendanceController::class, 'update'])->name('doctors.attendance.update');
        Route::post('transfers', [PatientTransferController::class, 'store'])->name('transfers.store');

        Route::resource('visits', VisitController::class)->only(['index', 'create', 'store', 'show', 'destroy']);

        Route::resource('medicines', MedicineController::class)->except(['create', 'edit', 'show']);
        Route::resource('actions', MedicalActionController::class)->except(['create', 'edit', 'show']);
        Route::resource('diagnoses', DiagnosisController::class)->except(['create', 'edit', 'show']);
        Route::resource('users', UserController::class)->only(['index', 'store', 'update']);

        Route::get('settings', [ClinicSettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [ClinicSettingController::class, 'update'])->name('settings.update');
    });

    Route::middleware('role:dokter')->prefix('doctor')->name('doctor.')->group(function () {
        Route::get('queue', [QueueController::class, 'index'])->name('queue.index');
        Route::post('queue/call', [QueueController::class, 'call'])->name('queue.call');

        Route::get('visits/{visit}', [ExaminationController::class, 'show'])->name('visits.show');
        Route::post('visits/{visit}/complete', [ExaminationController::class, 'complete'])->name('visits.complete');
        Route::put('visits/{visit}/examination', [ExaminationController::class, 'update'])->name('visits.update');
        Route::post('visits/{visit}/prescription', [ExaminationController::class, 'storePrescription'])->name('visits.prescription.store');
        Route::put('prescriptions/{prescription}', [ExaminationController::class, 'updatePrescription'])->name('prescriptions.update');
    });

    Route::middleware('role:kasir')->prefix('cashier')->name('cashier.')->group(function () {
        Route::get('bills', [BillController::class, 'index'])->name('bills.index');
        Route::get('visits/{visit}/bill', [BillController::class, 'show'])->name('bills.show');
        Route::post('visits/{visit}/bill', [BillController::class, 'generate'])->name('bills.generate');

        Route::post('bills/{bill}/payments/cash', [PaymentController::class, 'storeCash'])->name('payments.cash');
        Route::post('bills/{bill}/payments/insurance', [PaymentController::class, 'storeInsurance'])->name('payments.insurance');
        Route::post('bills/{bill}/close', [PaymentController::class, 'close'])->name('bills.close');

        Route::get('bills/{bill}/receipt', [BillController::class, 'receipt'])->name('bills.receipt');
        Route::get('bills/{bill}/usage', [BillController::class, 'usage'])->name('bills.usage');
    });
});

// Public demonstration of the insurance claim confirmation. Intended solely
// for testing, so no authentication is required.
Route::prefix('insurance')->name('insurance.')->group(function () {
    Route::get('confirm', [ClaimController::class, 'index'])->name('confirm');
    Route::patch('claims/{claim}', [ClaimController::class, 'update'])->name('claims.update');
});
