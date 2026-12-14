<?php

use App\Http\Controllers\AssessmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\KpiIndicatorController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\WarningLetterController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Guest Auth Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');

    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

// Authenticated Routes
Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Wajib ganti password sementara saat login pertama
    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::post('/change-password', [AuthController::class, 'updatePassword'])->name('password.change.update');

    // Dashboard sesuai role
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Indikator KPI (Read-Only untuk semua user login)
    Route::get('/kpi-indicators', [KpiIndicatorController::class, 'index'])->name('kpi.index');

    // Rincian Penilaian (hak akses dicek di controller per role)
    Route::get('/assessments/{assessment}/detail', [AssessmentController::class, 'showDetail'])->name('assessments.detail');

    // Admin HRD Only: Kelola Karyawan, Departemen, Periode
    Route::middleware('role:admin_hrd')->group(function () {
        Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::post('/employees/{employee}/deactivate', [EmployeeController::class, 'deactivate'])->name('employees.deactivate');
        Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');

        Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])->name('departments.edit');
        Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');

        Route::get('/periods', [PeriodController::class, 'index'])->name('periods.index');
        Route::post('/periods', [PeriodController::class, 'store'])->name('periods.store');
        Route::post('/periods/{period}/open', [PeriodController::class, 'open'])->name('periods.open');
        Route::post('/periods/{period}/close', [PeriodController::class, 'close'])->name('periods.close');
    });

    // Admin HRD & Manager HRD: Lihat Karyawan, Detail Departemen, Rekap & Unduh Laporan
    Route::middleware('role:admin_hrd,manager_hrd')->group(function () {
        Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
        Route::get('/departments/{department}', [DepartmentController::class, 'show'])->name('departments.show');

        Route::get('/recap', [AssessmentController::class, 'recap'])->name('assessments.recap');
        Route::get('/recap/export-pdf', [AssessmentController::class, 'exportPdf'])->name('assessments.export.pdf');
        Route::get('/recap/export-excel', [AssessmentController::class, 'exportExcel'])->name('assessments.export.excel');
    });

    // Supervisor: Penilaian Tim
    Route::middleware('role:supervisor')->group(function () {
        Route::get('/team-assessments', [AssessmentController::class, 'team'])->name('assessments.team');
        Route::get('/team-assessments/{period}/{employee}', [AssessmentController::class, 'edit'])->name('assessments.edit');
        Route::post('/team-assessments/{period}/{employee}', [AssessmentController::class, 'save'])->name('assessments.save');
    });

    // Karyawan: Hasil & Riwayat Penilaian Pribadi
    Route::middleware('role:karyawan')->group(function () {
        Route::get('/my-results', [AssessmentController::class, 'myResults'])->name('assessments.my-results');
    });

    // Surat Peringatan (SP): Semua role terautentikasi dapat melihat sesuai hak akses masing-masing
    Route::get('/warning-letters', [WarningLetterController::class, 'index'])->name('warning-letters.index');
    Route::middleware('role:supervisor')->group(function () {
        Route::get('/warning-letters/create', [WarningLetterController::class, 'create'])->name('warning-letters.create');
        Route::post('/warning-letters', [WarningLetterController::class, 'store'])->name('warning-letters.store');
    });
});
