<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ClosingHubController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExecutiveDashboardController;
use App\Http\Controllers\FinancialReportExportController;
use App\Http\Controllers\FoundationController;
use App\Http\Controllers\KpiHubController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\OperatorEquipmentController;
use App\Http\Controllers\OperationsHubController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReportingHubController;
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

Route::middleware(['auth', 'role:super_admin,owner,director,finance,site_admin,supervisor'])->group(function () {
    Route::get('/admin/dashboard', ExecutiveDashboardController::class)->name('admin.dashboard');
    Route::get('/admin/fraud-monitor', AdminDashboardController::class)->name('admin.fraud-monitor');
    Route::delete('/admin/fraud-monitor/{session}', [AdminDashboardController::class, 'destroy'])->name('admin.fraud-monitor.destroy');
    Route::get('/admin/reporting', [ReportingHubController::class, 'index'])->name('admin.reporting.index');
    Route::get('/admin/reporting/export/pdf', [FinancialReportExportController::class, 'pdf'])->name('admin.reporting.export.pdf');
    Route::get('/admin/reporting/export/excel', [FinancialReportExportController::class, 'excel'])->name('admin.reporting.export.excel');
    Route::get('/admin/kpi', [KpiHubController::class, 'index'])->name('admin.kpi.index');
    Route::get('/admin/audit-log', AuditLogController::class)->name('admin.audit-log');
    Route::get('/admin/approvals', [ApprovalController::class, 'index'])->name('admin.approvals.index');
    Route::post('/admin/approvals/{approvalRequest}/approve', [ApprovalController::class, 'approve'])->name('admin.approvals.approve');
    Route::post('/admin/approvals/{approvalRequest}/reject', [ApprovalController::class, 'reject'])->name('admin.approvals.reject');
});

Route::middleware(['auth', 'role:super_admin,finance,owner,director'])->group(function () {
    Route::get('/admin/foundation', [FoundationController::class, 'index'])->name('admin.foundation.index');
});

Route::middleware(['auth', 'role:super_admin,finance'])->group(function () {
    Route::post('/admin/foundation/companies', [FoundationController::class, 'storeCompany'])->name('admin.foundation.companies.store');
    Route::post('/admin/foundation/sites', [FoundationController::class, 'storeSite'])->name('admin.foundation.sites.store');
    Route::post('/admin/foundation/periods', [FoundationController::class, 'storePeriod'])->name('admin.foundation.periods.store');
    Route::post('/admin/foundation/reference-prices', [FoundationController::class, 'storeReferencePrice'])->name('admin.foundation.reference-prices.store');
    Route::post('/admin/foundation/positions', [FoundationController::class, 'storePosition'])->name('admin.foundation.positions.store');
    Route::post('/admin/foundation/equipments', [FoundationController::class, 'storeEquipment'])->name('admin.foundation.equipments.store');
    Route::post('/admin/foundation/cost-categories', [FoundationController::class, 'storeCostCategory'])->name('admin.foundation.cost-categories.store');
    Route::post('/admin/foundation/bonus-schemes', [FoundationController::class, 'storeBonusScheme'])->name('admin.foundation.bonus-schemes.store');
    Route::post('/admin/foundation/targets', [FoundationController::class, 'storeTargetParameter'])->name('admin.foundation.targets.store');
    Route::delete('/admin/foundation/{resource}/{record}', [FoundationController::class, 'destroy'])->name('admin.foundation.destroy');
});

Route::middleware(['auth', 'role:super_admin,owner,director,finance,site_admin,supervisor'])->group(function () {
    Route::get('/admin/operations', [OperationsHubController::class, 'index'])->name('admin.operations.index');
    Route::post('/admin/operations/production', [OperationsHubController::class, 'storeProduction'])->name('admin.operations.production.store');
    Route::post('/admin/operations/equipment', [OperationsHubController::class, 'storeEquipment'])->name('admin.operations.equipment.store');
    Route::post('/admin/operations/expenses', [OperationsHubController::class, 'storeExpense'])->name('admin.operations.expenses.store');
    Route::post('/admin/operations/maintenance', [OperationsHubController::class, 'storeMaintenance'])->name('admin.operations.maintenance.store');
    Route::post('/admin/operations/spareparts', [OperationsHubController::class, 'storeSparepart'])->name('admin.operations.spareparts.store');
    Route::delete('/admin/operations/{resource}/{record}', [OperationsHubController::class, 'destroy'])->name('admin.operations.destroy');
});

Route::middleware(['auth', 'role:super_admin,finance,owner,director'])->group(function () {
    Route::get('/admin/closing', [ClosingHubController::class, 'index'])->name('admin.closing.index');
    Route::post('/admin/closing/payroll-lines', [ClosingHubController::class, 'storePayrollLine'])->name('admin.closing.payroll-lines.store');
    Route::post('/admin/closing/overheads', [ClosingHubController::class, 'storeOverhead'])->name('admin.closing.overheads.store');
    Route::post('/admin/closing/taxes', [ClosingHubController::class, 'storeTax'])->name('admin.closing.taxes.store');
    Route::post('/admin/closing/depreciations', [ClosingHubController::class, 'storeDepreciation'])->name('admin.closing.depreciations.store');
    Route::post('/admin/closing/interests', [ClosingHubController::class, 'storeInterest'])->name('admin.closing.interests.store');
    Route::post('/admin/closing/bonuses', [ClosingHubController::class, 'storeBonus'])->name('admin.closing.bonuses.store');
    Route::post('/admin/closing/period-status', [ClosingHubController::class, 'updatePeriodStatus'])->name('admin.closing.period-status.update');
    Route::delete('/admin/closing/{resource}/{record}', [ClosingHubController::class, 'destroy'])->name('admin.closing.destroy');
});

Route::middleware(['auth', 'role:super_admin,site_admin'])->group(function () {
    Route::get('/admin/operators', [OperatorEquipmentController::class, 'index'])->name('admin.operators.index');
    Route::put('/admin/operators/{user}/equipment', [OperatorEquipmentController::class, 'update'])->name('admin.operators.update');
});

Route::middleware(['auth', 'role:super_admin,owner,director,finance,site_admin,supervisor'])->group(function () {
    Route::get('/modules/{module}', [ModuleController::class, 'show'])->name('modules.show');
});

Route::middleware(['auth', 'role:operator,super_admin'])->group(function () {
    Route::get('/operator/report', [ReportController::class, 'create'])->name('operator.reports.create');
    Route::post('/operator/report', [ReportController::class, 'store'])->name('operator.reports.store');
});

require __DIR__.'/auth.php';
