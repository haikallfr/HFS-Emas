<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\OperatorEquipmentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'focusPoints' => [
            'Monolith modular agar pengembangan awal cepat dan rapi.',
            'Modul bisa diaktifkan atau di-hide tanpa bongkar struktur utama.',
            'Siap dipakai untuk dashboard, data master, approval, dan reporting.',
        ],
    ]);
});

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/admin/dashboard', AdminDashboardController::class)->name('admin.dashboard');
    Route::delete('/admin/dashboard/{session}', [AdminDashboardController::class, 'destroy'])->name('admin.dashboard.destroy');
    Route::get('/admin/audit-log', AuditLogController::class)->name('admin.audit-log');
    Route::get('/admin/operators', [OperatorEquipmentController::class, 'index'])->name('admin.operators.index');
    Route::put('/admin/operators/{user}/equipment', [OperatorEquipmentController::class, 'update'])->name('admin.operators.update');
    Route::get('/modules/{module}', [ModuleController::class, 'show'])->name('modules.show');
});

Route::middleware(['auth', 'role:operator,super_admin'])->group(function () {
    Route::get('/operator/report', [ReportController::class, 'create'])->name('operator.reports.create');
    Route::post('/operator/report', [ReportController::class, 'store'])->name('operator.reports.store');
});

require __DIR__.'/auth.php';
