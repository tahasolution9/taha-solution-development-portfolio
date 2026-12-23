<?php

use App\Http\Controllers\EduCoreController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| EduCore routes (sample)
|--------------------------------------------------------------------------
| Fictional school-management sample. Access is split by role middleware:
| admin sees everything, teachers manage classes/attendance/grades,
| parents see only their own child's portal, fees and notices.
*/

Route::middleware('auth')->group(function () {
    Route::get('/', [EduCoreController::class, 'dashboard'])->name('dashboard');
    Route::get('search', [EduCoreController::class, 'search'])->name('search'); // global search
    Route::get('teachers', [EduCoreController::class, 'teachers'])->name('teachers.index');
    Route::get('timetable/{schoolClass}', [EduCoreController::class, 'timetable'])->name('timetable');
    Route::get('exams', [EduCoreController::class, 'exams'])->name('exams.index');
    Route::get('notices', [EduCoreController::class, 'notices'])->name('notices.index');
    Route::get('students/{student}/report-card', [EduCoreController::class, 'reportCard'])
        ->name('students.report-card');

    // Admin + teacher: students, classes, attendance, grades, library.
    Route::middleware('role:admin,teacher')->group(function () {
        Route::get('students', [EduCoreController::class, 'students'])->name('students.index');
        Route::post('students', [EduCoreController::class, 'storeStudent'])->name('students.store');
        Route::put('students/{student}', [EduCoreController::class, 'updateStudent'])->name('students.update');
        Route::get('classes', [EduCoreController::class, 'classes'])->name('classes.index');
        Route::get('attendance', [EduCoreController::class, 'attendance'])->name('attendance.index');
        Route::post('attendance', [EduCoreController::class, 'storeAttendance'])->name('attendance.store');
        Route::get('grades/{student}', [EduCoreController::class, 'grades'])->name('grades.edit');
        Route::post('grades/{student}', [EduCoreController::class, 'storeGrades'])->name('grades.store');
        Route::get('library', [EduCoreController::class, 'library'])->name('library.index');
        Route::post('library/{book}/issue', [EduCoreController::class, 'issueBook'])->name('library.issue');
        Route::post('library/{book}/return', [EduCoreController::class, 'returnBook'])->name('library.return');
        Route::post('notices', [EduCoreController::class, 'storeNotice'])->name('notices.store');
    });

    // Admin (+ parent read-only for own invoices): fees and payments.
    Route::get('fees', [EduCoreController::class, 'fees'])->name('fees.index');
    Route::middleware('role:admin')->group(function () {
        Route::post('fees/{invoice}/payments', [EduCoreController::class, 'recordPayment'])
            ->name('fees.payments.store');
        Route::get('reports', [EduCoreController::class, 'reports'])->name('reports');
    });

    // Parent portal + transport.
    Route::middleware('role:admin,parent')->group(function () {
        Route::get('parent-portal', [EduCoreController::class, 'parentPortal'])->name('parent.portal');
        Route::get('transport', [EduCoreController::class, 'transport'])->name('transport.index');
    });
});
