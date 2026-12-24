<?php
// CareAxis (fictional concept build) — representative Laravel routes.
// Requires auth (e.g. Laravel Breeze) + a `role` middleware alias.
use App\Http\Controllers\CareAxisController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::get('/', [CareAxisController::class, 'dashboard'])->name('dashboard');
    Route::get('/search', [CareAxisController::class, 'globalSearch'])->name('search');
    Route::get('/notifications', [CareAxisController::class, 'notifications'])->name('notifications');
    Route::patch('/notifications/{id}/read', [CareAxisController::class, 'markNotificationRead']);
    Route::get('/departments', [CareAxisController::class, 'departments'])->name('departments');
    Route::get('/doctors', [CareAxisController::class, 'doctors'])->name('doctors');
    Route::get('/wards', [CareAxisController::class, 'wards'])->name('wards');
    Route::get('/staff', [CareAxisController::class, 'staff'])->name('staff');
    Route::get('/reports', [CareAxisController::class, 'reports'])->name('reports');

    // Front desk + clinical staff
    Route::middleware('role:admin,doctor,nurse,reception')->group(function () {
        Route::get('/patients', [CareAxisController::class, 'patients'])->name('patients.index');
        Route::post('/patients', [CareAxisController::class, 'storePatient'])->name('patients.store');
        Route::get('/patients/{patient}/record', [CareAxisController::class, 'medicalRecord'])->name('patients.record');
        Route::get('/appointments', [CareAxisController::class, 'appointments'])->name('appointments.index');
        Route::post('/appointments', [CareAxisController::class, 'storeAppointment'])->name('appointments.store');
        Route::patch('/appointments/{appointment}/status', [CareAxisController::class, 'appointmentStatus']);
        Route::post('/admissions', [CareAxisController::class, 'admit'])->name('admissions.store');
        Route::patch('/admissions/{admission}/discharge', [CareAxisController::class, 'discharge']);
        Route::get('/admissions/{admission}/discharge-summary', [CareAxisController::class, 'dischargeSummary'])->name('discharge.print');
        Route::get('/triage', [CareAxisController::class, 'triage'])->name('triage.index');
        Route::post('/triage', [CareAxisController::class, 'storeTriage'])->name('triage.store');
        Route::patch('/triage/{entry}/seen', [CareAxisController::class, 'triageSeen']);
    });

    // Doctors order prescriptions + lab tests; lab staff enter results
    Route::middleware('role:admin,doctor')->group(function () {
        Route::post('/prescriptions', [CareAxisController::class, 'storePrescription'])->name('prescriptions.store');
        Route::post('/lab-tests', [CareAxisController::class, 'storeLabTest'])->name('lab.store');
    });
    Route::patch('/lab-tests/{labTest}/result', [CareAxisController::class, 'labResult'])
        ->middleware('role:admin,doctor,nurse');

    // Pharmacy
    Route::middleware('role:admin,pharmacist')->group(function () {
        Route::get('/pharmacy', [CareAxisController::class, 'pharmacy'])->name('pharmacy');
        Route::post('/pharmacy/restock', [CareAxisController::class, 'restock']);
        Route::patch('/prescriptions/{prescription}/dispense', [CareAxisController::class, 'dispense']);
    });

    // Billing
    Route::middleware('role:admin,reception')->group(function () {
        Route::get('/billing', [CareAxisController::class, 'billing'])->name('billing');
        Route::post('/invoices', [CareAxisController::class, 'storeInvoice'])->name('invoices.store');
        Route::post('/invoices/{invoice}/payments', [CareAxisController::class, 'recordPayment'])->name('payments.store');
    });

    // Admin only
    Route::middleware('role:admin')->group(function () {
        Route::get('/roles', [CareAxisController::class, 'roles'])->name('roles');
        Route::get('/settings', [CareAxisController::class, 'settings'])->name('settings');
        Route::put('/settings', [CareAxisController::class, 'updateSettings']);
        Route::get('/audit-log', [CareAxisController::class, 'auditLog'])->name('audit');
    });
});
