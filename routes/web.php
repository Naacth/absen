<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DivisionController;
use App\Http\Controllers\Admin\GeofenceSettingController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\PayrollController;
use App\Http\Controllers\Admin\PjAccountController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\AttendancePhotoController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Pj\PjDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (! auth()->check()) {
        return redirect()->route('login');
    }

    return auth()->user()->isAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('pj.dashboard');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/attendance-photos/{attendance}', [AttendancePhotoController::class, 'show'])
        ->name('attendance.photo');

    // PJ Divisi Routes (Mobile-First Delegated Attendance)
    Route::prefix('pj')
        ->name('pj.')
        ->middleware('role:pj_divisi')
        ->group(function () {
            Route::get('/dashboard', [PjDashboardController::class, 'index'])->name('dashboard');
            Route::post('/verify-session', [PjDashboardController::class, 'verifyLocationAndLiveness'])->name('verify-session');
            Route::post('/enroll-face', [PjDashboardController::class, 'enrollFace'])->name('enroll-face');
            Route::post('/attendances', [PjDashboardController::class, 'recordMemberAttendance'])->name('attendances.store');
            Route::post('/attendances/{attendance}/checkout', [PjDashboardController::class, 'checkoutMember'])->name('attendances.checkout');
            Route::get('/history', [PjDashboardController::class, 'history'])->name('history');
        });

    // Super Admin / Koordinator SPPG Routes
    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin')
        ->group(function () {
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

            Route::get('/divisions', [DivisionController::class, 'index'])->name('divisions.index');
            Route::post('/divisions', [DivisionController::class, 'store'])->name('divisions.store');
            Route::put('/divisions/{division}', [DivisionController::class, 'update'])->name('divisions.update');
            Route::delete('/divisions/{division}', [DivisionController::class, 'destroy'])->name('divisions.destroy');

            Route::get('/members', [MemberController::class, 'index'])->name('members.index');
            Route::post('/members', [MemberController::class, 'store'])->name('members.store');
            Route::put('/members/{member}', [MemberController::class, 'update'])->name('members.update');
            Route::delete('/members/{member}', [MemberController::class, 'destroy'])->name('members.destroy');

            Route::get('/pj-accounts', [PjAccountController::class, 'index'])->name('pj-accounts.index');
            Route::post('/pj-accounts', [PjAccountController::class, 'store'])->name('pj-accounts.store');
            Route::put('/pj-accounts/{user}', [PjAccountController::class, 'update'])->name('pj-accounts.update');
            Route::post('/pj-accounts/{user}/toggle-backup', [PjAccountController::class, 'toggleBackup'])->name('pj-accounts.toggle-backup');
            Route::post('/pj-accounts/{user}/unlock-liveness', [PjAccountController::class, 'unlockLiveness'])->name('pj-accounts.unlock-liveness');

            Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');
            Route::post('/shifts', [ShiftController::class, 'store'])->name('shifts.store');
            Route::put('/shifts/{shift}', [ShiftController::class, 'update'])->name('shifts.update');

            Route::get('/geofence', [GeofenceSettingController::class, 'edit'])->name('geofence.edit');
            Route::put('/geofence', [GeofenceSettingController::class, 'update'])->name('geofence.update');
            Route::post('/geofence/test-fonnte', [GeofenceSettingController::class, 'testFonnte'])->name('geofence.test-fonnte');

            Route::get('/attendances', [AdminAttendanceController::class, 'index'])->name('attendances.index');
            Route::post('/attendances/override', [AdminAttendanceController::class, 'adminOverride'])->name('attendances.override');
            Route::put('/attendances/{attendance}', [AdminAttendanceController::class, 'updateStatus'])->name('attendances.update');
            Route::post('/attendances/run-auto-alpha', [AdminAttendanceController::class, 'runAutoAlpha'])->name('attendances.auto-alpha');

            Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
            Route::post('/payroll/periods', [PayrollController::class, 'storePeriod'])->name('payroll.periods.store');
            Route::post('/payroll/periods/{period}/approve', [PayrollController::class, 'approvePeriod'])->name('payroll.periods.approve');
            Route::get('/payroll/export-excel', [PayrollController::class, 'exportExcel'])->name('payroll.export-excel');
            Route::get('/payroll/export-pdf', [PayrollController::class, 'exportPdf'])->name('payroll.export-pdf');

            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
        });
});
