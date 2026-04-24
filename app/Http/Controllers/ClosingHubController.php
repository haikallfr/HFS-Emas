<?php

namespace App\Http\Controllers;

use App\Models\AccountingPeriod;
use App\Models\AuditLog;
use App\Models\BonusSchemeHeader;
use App\Models\CostCategory;
use App\Models\MonthlyBonusEntry;
use App\Models\MonthlyDepreciationEntry;
use App\Models\MonthlyInterestEntry;
use App\Models\MonthlyOverheadEntry;
use App\Models\MonthlyPayrollLine;
use App\Models\MonthlyPayrollRun;
use App\Models\MonthlyTaxEntry;
use App\Models\PositionHeader;
use App\Models\Site;
use App\Services\ApprovalWorkflowService;
use App\Services\EnterpriseMetricsService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ClosingHubController extends Controller
{
    public function __construct(
        protected EnterpriseMetricsService $metrics,
        protected ApprovalWorkflowService $approvalWorkflow,
    ) {
    }

    public function index(Request $request): Response
    {
        $sites = Site::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);
        $selectedSite = $sites->firstWhere('id', (int) $request->integer('site_id'))
            ?? $sites->first();
        $periods = $selectedSite
            ? AccountingPeriod::query()
                ->where('site_id', $selectedSite->id)
                ->orderByDesc('period_year')
                ->orderByDesc('period_month')
                ->get()
            : collect();
        $selectedPeriod = $periods->firstWhere('id', (int) $request->integer('period_id'))
            ?? $periods->first();
        $historyAnchor = $selectedPeriod?->end_date?->copy() ?? now(config('app.timezone'));
        $historyFrom = $request->string('history_from')->toString()
            ?: $historyAnchor->copy()->subMonth()->toDateString();
        $historyTo = $request->string('history_to')->toString()
            ?: $historyAnchor->toDateString();
        $historySearch = $request->string('history_search')->toString();
        $historyPositionId = $request->string('history_position_id')->toString();
        $historyCostCategoryId = $request->string('history_cost_category_id')->toString();
        $payrollRun = $selectedPeriod
            ? MonthlyPayrollRun::query()
                ->with(['lines.position'])
                ->where('site_id', $selectedPeriod->site_id)
                ->where('accounting_period_id', $selectedPeriod->id)
                ->first()
            : null;
        $report = $selectedPeriod ? $this->metrics->buildPeriodReport($selectedPeriod) : $this->emptyReport();

        return Inertia::render('Admin/ClosingHub', [
            'filters' => [
                'site_id' => $selectedSite ? (string) $selectedSite->id : '',
                'period_id' => $selectedPeriod ? (string) $selectedPeriod->id : '',
                'history_from' => $historyFrom,
                'history_to' => $historyTo,
                'history_search' => $historySearch,
                'history_position_id' => $historyPositionId,
                'history_cost_category_id' => $historyCostCategoryId,
            ],
            'summary' => [
                'draft_periods' => AccountingPeriod::query()->where('status', 'draft')->count(),
                'review_periods' => AccountingPeriod::query()->where('status', 'in_review')->count(),
                'locked_periods' => AccountingPeriod::query()->where('status', 'locked')->count(),
                'selected_period_status' => $selectedPeriod?->status,
                'selected_payroll' => round((float) ($payrollRun?->total_payroll ?? 0), 2),
                'selected_overhead' => round((float) ($report['components']['monthly_opex'] ?? 0), 2),
                'selected_non_operating' => round(
                    (float) ($report['components']['monthly_non_operating'] ?? 0)
                    + (float) ($report['summary']['tax_total'] ?? 0)
                    + (float) ($report['summary']['bonus_total'] ?? 0),
                    2,
                ),
            ],
            'context' => [
                'site' => $selectedSite ? [
                    'id' => $selectedSite->id,
                    'name' => $selectedSite->name,
                    'code' => $selectedSite->code,
                ] : null,
                'period' => $selectedPeriod ? [
                    'id' => $selectedPeriod->id,
                    'name' => $selectedPeriod->name,
                    'status' => $selectedPeriod->status,
                    'start_date' => $selectedPeriod->start_date?->toDateString(),
                    'end_date' => $selectedPeriod->end_date?->toDateString(),
                    'closed_at' => $selectedPeriod->closed_at?->toIso8601String(),
                    'locked_at' => $selectedPeriod->locked_at?->toIso8601String(),
                ] : null,
            ],
            'sites' => $sites,
            'periods' => $periods->map(fn (AccountingPeriod $period): array => [
                'id' => $period->id,
                'name' => $period->name,
                'status' => $period->status,
            ])->values(),
            'positions' => PositionHeader::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(function (PositionHeader $position) use ($selectedPeriod): array {
                    $salaryVersion = $selectedPeriod
                        ? $this->metrics->resolvePositionSalary($position, $selectedPeriod->end_date)
                        : $position->currentSalaryVersion;

                    return [
                        'id' => $position->id,
                        'name' => $position->name,
                        'labor_class' => $position->labor_class,
                        'default_headcount' => $salaryVersion?->default_headcount ?? 1,
                        'basic_salary' => $salaryVersion ? (float) $salaryVersion->basic_salary : 0,
                        'allowance' => $salaryVersion ? (float) $salaryVersion->allowance : 0,
                    ];
                })
                ->values(),
            'costCategories' => CostCategory::query()
                ->where('is_active', true)
                ->orderBy('group_name')
                ->orderBy('name')
                ->get(['id', 'name', 'group_name', 'pnl_class']),
            'bonusSchemes' => BonusSchemeHeader::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(function (BonusSchemeHeader $scheme) use ($selectedPeriod): array {
                    $version = $selectedPeriod
                        ? $this->metrics->resolveBonusVersion($scheme, $selectedPeriod->end_date)
                        : $scheme->currentVersion;

                    return [
                        'id' => $scheme->id,
                        'name' => $scheme->name,
                        'basis_type' => $scheme->basis_type,
                        'default_percentage' => $version ? (float) $version->default_percentage : 0,
                        'minimum_target' => $version ? (float) $version->minimum_target : 0,
                    ];
                })
                ->values(),
            'records' => [
                'payroll_lines' => $payrollRun
                    ? $payrollRun->lines->map(fn (MonthlyPayrollLine $line): array => [
                        'id' => $line->id,
                        'position' => $line->position?->name,
                        'labor_class' => $line->labor_class,
                        'actual_headcount' => $line->actual_headcount,
                        'actual_basic_salary' => (float) $line->actual_basic_salary,
                        'actual_allowance' => (float) $line->actual_allowance,
                        'adjustment_amount' => (float) $line->adjustment_amount,
                        'line_total' => round(
                            ($line->actual_headcount * ((float) $line->actual_basic_salary + (float) $line->actual_allowance))
                            + (float) $line->adjustment_amount,
                            2,
                        ),
                    ])->values()
                    : [],
                'overheads' => $selectedPeriod
                    ? MonthlyOverheadEntry::query()
                        ->with('costCategory')
                        ->where('site_id', $selectedPeriod->site_id)
                        ->where('accounting_period_id', $selectedPeriod->id)
                        ->latest('id')
                        ->get()
                        ->map(fn (MonthlyOverheadEntry $entry): array => [
                            'id' => $entry->id,
                            'category' => $entry->costCategory?->name,
                            'pnl_class' => $entry->costCategory?->pnl_class,
                            'amount' => (float) $entry->amount,
                            'note' => $entry->note,
                        ])->values()
                    : [],
                'taxes' => $selectedPeriod
                    ? MonthlyTaxEntry::query()
                        ->where('site_id', $selectedPeriod->site_id)
                        ->where('accounting_period_id', $selectedPeriod->id)
                        ->latest('id')
                        ->get()
                        ->map(fn (MonthlyTaxEntry $entry): array => [
                            'id' => $entry->id,
                            'tax_name' => $entry->tax_name,
                            'amount' => (float) $entry->amount,
                            'note' => $entry->note,
                        ])->values()
                    : [],
                'depreciations' => $selectedPeriod
                    ? MonthlyDepreciationEntry::query()
                        ->where('site_id', $selectedPeriod->site_id)
                        ->where('accounting_period_id', $selectedPeriod->id)
                        ->latest('id')
                        ->get()
                        ->map(fn (MonthlyDepreciationEntry $entry): array => [
                            'id' => $entry->id,
                            'asset_label' => $entry->asset_label,
                            'amount' => (float) $entry->amount,
                            'note' => $entry->note,
                        ])->values()
                    : [],
                'interests' => $selectedPeriod
                    ? MonthlyInterestEntry::query()
                        ->where('site_id', $selectedPeriod->site_id)
                        ->where('accounting_period_id', $selectedPeriod->id)
                        ->latest('id')
                        ->get()
                        ->map(fn (MonthlyInterestEntry $entry): array => [
                            'id' => $entry->id,
                            'facility_name' => $entry->facility_name,
                            'interest_amount' => (float) $entry->interest_amount,
                            'installment_amount' => (float) $entry->installment_amount,
                            'note' => $entry->note,
                        ])->values()
                    : [],
                'bonuses' => $selectedPeriod
                    ? MonthlyBonusEntry::query()
                        ->with('bonusScheme')
                        ->where('site_id', $selectedPeriod->site_id)
                        ->where('accounting_period_id', $selectedPeriod->id)
                        ->latest('id')
                        ->get()
                        ->map(fn (MonthlyBonusEntry $entry): array => [
                            'id' => $entry->id,
                            'bonus_scheme' => $entry->bonusScheme?->name,
                            'basis_value' => (float) $entry->basis_value,
                            'calculated_bonus' => (float) $entry->calculated_bonus,
                            'adjusted_bonus' => (float) $entry->adjusted_bonus,
                            'approved_bonus' => (float) $entry->approved_bonus,
                            'note' => $entry->note,
                        ])->values()
                    : [],
            ],
            'history' => [
                'payroll_lines' => $selectedSite
                    ? MonthlyPayrollLine::query()
                        ->with(['position', 'payrollRun.period'])
                        ->whereHas('payrollRun', function ($query) use ($selectedSite, $historyFrom, $historyTo): void {
                            $query->where('site_id', $selectedSite->id)
                                ->whereHas('period', function ($periodQuery) use ($historyFrom, $historyTo): void {
                                    $periodQuery->whereBetween('end_date', [$historyFrom, $historyTo]);
                                });
                        })
                        ->latest('id')
                        ->get()
                        ->map(fn (MonthlyPayrollLine $line): array => [
                            'id' => $line->id,
                            'period_name' => $line->payrollRun?->period?->name,
                            'period_end_date' => $line->payrollRun?->period?->end_date?->toDateString(),
                            'position' => $line->position?->name,
                            'labor_class' => $line->labor_class,
                            'actual_headcount' => $line->actual_headcount,
                            'line_total' => round($this->payrollLineTotal($line), 2),
                        ])
                        ->values()
                    : [],
                'overheads' => $selectedSite
                    ? MonthlyOverheadEntry::query()
                        ->with(['period', 'costCategory'])
                        ->where('site_id', $selectedSite->id)
                        ->whereHas('period', fn ($query) => $query->whereBetween('end_date', [$historyFrom, $historyTo]))
                        ->latest('id')
                        ->get()
                        ->map(fn (MonthlyOverheadEntry $entry): array => [
                            'id' => $entry->id,
                            'period_name' => $entry->period?->name,
                            'period_end_date' => $entry->period?->end_date?->toDateString(),
                            'category' => $entry->costCategory?->name,
                            'pnl_class' => $entry->costCategory?->pnl_class,
                            'amount' => (float) $entry->amount,
                            'note' => $entry->note,
                        ])
                        ->values()
                    : [],
                'taxes' => $selectedSite
                    ? MonthlyTaxEntry::query()
                        ->with('period')
                        ->where('site_id', $selectedSite->id)
                        ->whereHas('period', fn ($query) => $query->whereBetween('end_date', [$historyFrom, $historyTo]))
                        ->latest('id')
                        ->get()
                        ->map(fn (MonthlyTaxEntry $entry): array => [
                            'id' => $entry->id,
                            'period_name' => $entry->period?->name,
                            'period_end_date' => $entry->period?->end_date?->toDateString(),
                            'tax_name' => $entry->tax_name,
                            'amount' => (float) $entry->amount,
                            'note' => $entry->note,
                        ])
                        ->values()
                    : [],
                'depreciations' => $selectedSite
                    ? MonthlyDepreciationEntry::query()
                        ->with('period')
                        ->where('site_id', $selectedSite->id)
                        ->whereHas('period', fn ($query) => $query->whereBetween('end_date', [$historyFrom, $historyTo]))
                        ->latest('id')
                        ->get()
                        ->map(fn (MonthlyDepreciationEntry $entry): array => [
                            'id' => $entry->id,
                            'period_name' => $entry->period?->name,
                            'period_end_date' => $entry->period?->end_date?->toDateString(),
                            'asset_label' => $entry->asset_label,
                            'amount' => (float) $entry->amount,
                            'note' => $entry->note,
                        ])
                        ->values()
                    : [],
                'interests' => $selectedSite
                    ? MonthlyInterestEntry::query()
                        ->with('period')
                        ->where('site_id', $selectedSite->id)
                        ->whereHas('period', fn ($query) => $query->whereBetween('end_date', [$historyFrom, $historyTo]))
                        ->latest('id')
                        ->get()
                        ->map(fn (MonthlyInterestEntry $entry): array => [
                            'id' => $entry->id,
                            'period_name' => $entry->period?->name,
                            'period_end_date' => $entry->period?->end_date?->toDateString(),
                            'facility_name' => $entry->facility_name,
                            'interest_amount' => (float) $entry->interest_amount,
                            'installment_amount' => (float) $entry->installment_amount,
                            'note' => $entry->note,
                        ])
                        ->values()
                    : [],
                'bonuses' => $selectedSite
                    ? MonthlyBonusEntry::query()
                        ->with(['period', 'bonusScheme'])
                        ->where('site_id', $selectedSite->id)
                        ->whereHas('period', fn ($query) => $query->whereBetween('end_date', [$historyFrom, $historyTo]))
                        ->latest('id')
                        ->get()
                        ->map(fn (MonthlyBonusEntry $entry): array => [
                            'id' => $entry->id,
                            'period_name' => $entry->period?->name,
                            'period_end_date' => $entry->period?->end_date?->toDateString(),
                            'bonus_scheme' => $entry->bonusScheme?->name,
                            'basis_value' => (float) $entry->basis_value,
                            'approved_bonus' => (float) ($entry->approved_bonus ?: $entry->adjusted_bonus ?: $entry->calculated_bonus),
                            'note' => $entry->note,
                        ])
                        ->values()
                    : [],
            ],
            'reportSummary' => $report['summary'],
            'closingItems' => [
                'Payroll final per jabatan dengan direct labor vs overhead labor.',
                'Biaya overhead bulanan untuk camp, logistik, keamanan, kantor, dan biaya lain.',
                'Pajak, depresiasi, bunga, cicilan, dan bonus final.',
                'Update status periode ke review, approved, closed, locked, atau reopened.',
            ],
        ]);
    }

    public function storePayrollLine(Request $request): RedirectResponse
    {
        $this->authorizeClosingMutation($request);

        $validated = $request->validate([
            'site_id' => ['required', 'exists:sites,id'],
            'accounting_period_id' => ['required', 'exists:accounting_periods,id'],
            'position_header_id' => ['required', 'exists:position_headers,id'],
            'actual_headcount' => ['required', 'integer', 'min:0'],
            'actual_basic_salary' => ['nullable', 'numeric', 'min:0'],
            'actual_allowance' => ['nullable', 'numeric', 'min:0'],
            'adjustment_amount' => ['nullable', 'numeric'],
        ]);

        $period = $this->resolveWritablePeriod($validated['site_id'], $validated['accounting_period_id']);
        $position = PositionHeader::query()->findOrFail($validated['position_header_id']);
        $salaryVersion = $this->metrics->resolvePositionSalary($position, $period->end_date);

        $run = MonthlyPayrollRun::query()->firstOrCreate(
            [
                'site_id' => $period->site_id,
                'accounting_period_id' => $period->id,
            ],
            [
                'status' => 'draft',
                'prepared_by' => $request->user()?->id,
            ],
        );

        $line = MonthlyPayrollLine::query()->updateOrCreate(
            [
                'monthly_payroll_run_id' => $run->id,
                'position_header_id' => $position->id,
            ],
            [
                'position_salary_version_id' => $salaryVersion?->id,
                'actual_headcount' => $validated['actual_headcount'],
                'actual_basic_salary' => $validated['actual_basic_salary'] ?? (float) ($salaryVersion?->basic_salary ?? 0),
                'actual_allowance' => $validated['actual_allowance'] ?? (float) ($salaryVersion?->allowance ?? 0),
                'adjustment_amount' => $validated['adjustment_amount'] ?? 0,
                'labor_class' => $position->labor_class,
            ],
        );

        $this->recalculatePayrollRun($run);

        AuditLog::record(
            action: 'closing.payroll_line_saved',
            description: 'Baris payroll bulanan disimpan.',
            user: $request->user(),
            request: $request,
            subject: $line,
            metadata: $validated,
        );

        return back()->with('status', 'Payroll bulanan berhasil disimpan.');
    }

    public function storeOverhead(Request $request): RedirectResponse
    {
        $this->authorizeClosingMutation($request);

        $validated = $request->validate([
            'site_id' => ['required', 'exists:sites,id'],
            'accounting_period_id' => ['required', 'exists:accounting_periods,id'],
            'cost_category_id' => ['required', 'exists:cost_categories,id'],
            'amount' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $period = $this->resolveWritablePeriod($validated['site_id'], $validated['accounting_period_id']);
        $entry = MonthlyOverheadEntry::query()->create([
            'site_id' => $period->site_id,
            'accounting_period_id' => $period->id,
            'cost_category_id' => $validated['cost_category_id'],
            'amount' => $validated['amount'],
            'note' => $validated['note'],
        ]);

        AuditLog::record(
            action: 'closing.overhead_saved',
            description: 'Biaya overhead bulanan disimpan.',
            user: $request->user(),
            request: $request,
            subject: $entry,
            metadata: $validated,
        );

        return back()->with('status', 'Biaya overhead berhasil disimpan.');
    }

    public function storeTax(Request $request): RedirectResponse
    {
        $this->authorizeClosingMutation($request);

        $validated = $request->validate([
            'site_id' => ['required', 'exists:sites,id'],
            'accounting_period_id' => ['required', 'exists:accounting_periods,id'],
            'tax_name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $period = $this->resolveWritablePeriod($validated['site_id'], $validated['accounting_period_id']);
        $entry = MonthlyTaxEntry::query()->create([
            'site_id' => $period->site_id,
            'accounting_period_id' => $period->id,
            'tax_name' => $validated['tax_name'],
            'amount' => $validated['amount'],
            'note' => $validated['note'],
        ]);

        AuditLog::record(
            action: 'closing.tax_saved',
            description: 'Pajak bulanan disimpan.',
            user: $request->user(),
            request: $request,
            subject: $entry,
            metadata: $validated,
        );

        return back()->with('status', 'Pajak bulanan berhasil disimpan.');
    }

    public function storeDepreciation(Request $request): RedirectResponse
    {
        $this->authorizeClosingMutation($request);

        $validated = $request->validate([
            'site_id' => ['required', 'exists:sites,id'],
            'accounting_period_id' => ['required', 'exists:accounting_periods,id'],
            'asset_label' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $period = $this->resolveWritablePeriod($validated['site_id'], $validated['accounting_period_id']);
        $entry = MonthlyDepreciationEntry::query()->create([
            'site_id' => $period->site_id,
            'accounting_period_id' => $period->id,
            'asset_label' => $validated['asset_label'],
            'amount' => $validated['amount'],
            'note' => $validated['note'],
        ]);

        AuditLog::record(
            action: 'closing.depreciation_saved',
            description: 'Depresiasi bulanan disimpan.',
            user: $request->user(),
            request: $request,
            subject: $entry,
            metadata: $validated,
        );

        return back()->with('status', 'Depresiasi bulanan berhasil disimpan.');
    }

    public function storeInterest(Request $request): RedirectResponse
    {
        $this->authorizeClosingMutation($request);

        $validated = $request->validate([
            'site_id' => ['required', 'exists:sites,id'],
            'accounting_period_id' => ['required', 'exists:accounting_periods,id'],
            'facility_name' => ['required', 'string', 'max:255'],
            'interest_amount' => ['required', 'numeric', 'min:0'],
            'installment_amount' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $period = $this->resolveWritablePeriod($validated['site_id'], $validated['accounting_period_id']);
        $entry = MonthlyInterestEntry::query()->create([
            'site_id' => $period->site_id,
            'accounting_period_id' => $period->id,
            'facility_name' => $validated['facility_name'],
            'interest_amount' => $validated['interest_amount'],
            'installment_amount' => $validated['installment_amount'] ?? 0,
            'note' => $validated['note'],
        ]);

        AuditLog::record(
            action: 'closing.interest_saved',
            description: 'Bunga dan cicilan bulanan disimpan.',
            user: $request->user(),
            request: $request,
            subject: $entry,
            metadata: $validated,
        );

        return back()->with('status', 'Bunga dan cicilan berhasil disimpan.');
    }

    public function storeBonus(Request $request): RedirectResponse
    {
        $this->authorizeClosingMutation($request);

        $validated = $request->validate([
            'site_id' => ['required', 'exists:sites,id'],
            'accounting_period_id' => ['required', 'exists:accounting_periods,id'],
            'bonus_scheme_header_id' => ['required', 'exists:bonus_scheme_headers,id'],
            'basis_value' => ['required', 'numeric', 'min:0'],
            'adjusted_bonus' => ['nullable', 'numeric', 'min:0'],
            'approved_bonus' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $period = $this->resolveWritablePeriod($validated['site_id'], $validated['accounting_period_id']);
        $scheme = BonusSchemeHeader::query()->findOrFail($validated['bonus_scheme_header_id']);
        $version = $this->metrics->resolveBonusVersion($scheme, $period->end_date);

        $calculatedBonus = 0;

        if ($version && (float) $validated['basis_value'] >= (float) $version->minimum_target) {
            $calculatedBonus = round((float) $validated['basis_value'] * ((float) $version->default_percentage / 100), 2);
        }

        $entry = MonthlyBonusEntry::query()->create([
            'site_id' => $period->site_id,
            'accounting_period_id' => $period->id,
            'bonus_scheme_header_id' => $scheme->id,
            'bonus_scheme_version_id' => $version?->id,
            'basis_value' => $validated['basis_value'],
            'calculated_bonus' => $calculatedBonus,
            'adjusted_bonus' => $validated['adjusted_bonus'] ?? 0,
            'approved_bonus' => $validated['approved_bonus'] ?? 0,
            'note' => $validated['note'],
        ]);

        AuditLog::record(
            action: 'closing.bonus_saved',
            description: 'Bonus bulanan disimpan.',
            user: $request->user(),
            request: $request,
            subject: $entry,
            metadata: [
                ...$validated,
                'calculated_bonus' => $calculatedBonus,
            ],
        );

        return back()->with('status', 'Bonus bulanan berhasil disimpan.');
    }

    public function updatePeriodStatus(Request $request): RedirectResponse
    {
        $this->authorizeClosingMutation($request);

        $validated = $request->validate([
            'site_id' => ['required', 'exists:sites,id'],
            'accounting_period_id' => ['required', 'exists:accounting_periods,id'],
            'status' => ['required', Rule::in(['draft', 'in_review', 'approved', 'closed', 'locked', 'reopened'])],
        ]);

        $period = $this->resolvePeriodForSite($validated['site_id'], $validated['accounting_period_id']);

        if ($period->status === 'locked' && $validated['status'] !== 'reopened') {
            throw ValidationException::withMessages([
                'status' => 'Periode terkunci hanya bisa dibuka kembali dengan status reopened.',
            ]);
        }

        if (in_array($validated['status'], ['draft', 'in_review'], true)) {
            $period->status = $validated['status'];
            $period->save();

            AuditLog::record(
                action: 'closing.period_status_updated',
                description: 'Status accounting period diperbarui.',
                user: $request->user(),
                request: $request,
                subject: $period,
                metadata: $validated,
            );

            return back()->with('status', 'Status periode berhasil diperbarui.');
        }

        $approvalRequest = $this->approvalWorkflow->requestPeriodStatusChange(
            period: $period,
            targetStatus: $validated['status'],
            requester: $request->user(),
            summary: 'Permintaan perubahan status periode '.$period->name.' menjadi '.$validated['status'],
        );

        AuditLog::record(
            action: 'approval.requested',
            description: 'Permintaan approval perubahan status periode dibuat.',
            user: $request->user(),
            request: $request,
            subject: $approvalRequest,
            metadata: [
                'request_code' => $approvalRequest->request_code,
                'request_type' => $approvalRequest->request_type,
                'target_status' => $validated['status'],
            ],
        );

        return back()->with('status', 'Permintaan perubahan status periode berhasil dikirim ke antrean approval.');
    }

    public function destroy(Request $request, string $resource, int $record): RedirectResponse
    {
        $this->authorizeClosingMutation($request);

        $mapping = [
            'payroll-line' => MonthlyPayrollLine::class,
            'overhead' => MonthlyOverheadEntry::class,
            'tax' => MonthlyTaxEntry::class,
            'depreciation' => MonthlyDepreciationEntry::class,
            'interest' => MonthlyInterestEntry::class,
            'bonus' => MonthlyBonusEntry::class,
        ];

        abort_unless(isset($mapping[$resource]), 404);

        /** @var Model $model */
        $model = $mapping[$resource]::query()->findOrFail($record);
        $period = match (true) {
            $model instanceof MonthlyPayrollLine => $model->payrollRun?->period,
            default => $model->period,
        };

        $this->ensureFinanceWritable($period);

        $snapshot = $model->toArray();
        $payrollRun = $model instanceof MonthlyPayrollLine ? $model->payrollRun : null;
        $model->delete();

        if ($payrollRun) {
            $this->recalculatePayrollRun($payrollRun);
        }

        AuditLog::record(
            action: 'closing.'.$resource.'_deleted',
            description: 'Data closing dihapus.',
            user: $request->user(),
            request: $request,
            metadata: $snapshot,
        );

        return back()->with('status', 'Data closing berhasil dihapus.');
    }

    protected function resolveWritablePeriod(int $siteId, int $periodId): AccountingPeriod
    {
        $period = $this->resolvePeriodForSite($siteId, $periodId);
        $this->ensureFinanceWritable($period);

        return $period;
    }

    protected function resolvePeriodForSite(int $siteId, int $periodId): AccountingPeriod
    {
        $period = AccountingPeriod::query()->findOrFail($periodId);

        if ($period->site_id !== $siteId) {
            throw ValidationException::withMessages([
                'accounting_period_id' => 'Period tidak sesuai dengan site yang dipilih.',
            ]);
        }

        return $period;
    }

    protected function ensureFinanceWritable(?AccountingPeriod $period): void
    {
        if (! $period) {
            throw ValidationException::withMessages([
                'period' => 'Accounting period tidak ditemukan.',
            ]);
        }

        if (in_array($period->status, ['closed', 'locked'], true)) {
            throw ValidationException::withMessages([
                'period' => 'Periode ini sudah ditutup atau dikunci sehingga data closing tidak bisa diubah.',
            ]);
        }
    }

    protected function recalculatePayrollRun(MonthlyPayrollRun $run): void
    {
        $run->refresh()->load('lines');

        $direct = $run->lines
            ->where('labor_class', 'direct')
            ->sum(fn (MonthlyPayrollLine $line): float => $this->payrollLineTotal($line));
        $overhead = $run->lines
            ->where('labor_class', 'overhead')
            ->sum(fn (MonthlyPayrollLine $line): float => $this->payrollLineTotal($line));

        $run->forceFill([
            'total_direct_labor' => round($direct, 2),
            'total_overhead_labor' => round($overhead, 2),
            'total_payroll' => round($direct + $overhead, 2),
        ])->save();
    }

    protected function payrollLineTotal(MonthlyPayrollLine $line): float
    {
        return ($line->actual_headcount * ((float) $line->actual_basic_salary + (float) $line->actual_allowance))
            + (float) $line->adjustment_amount;
    }

    protected function emptyReport(): array
    {
        return [
            'summary' => [
                'net_profit' => 0,
                'gross_profit' => 0,
                'operating_profit' => 0,
                'tax_total' => 0,
                'bonus_total' => 0,
            ],
            'components' => [
                'monthly_opex' => 0,
                'monthly_non_operating' => 0,
            ],
        ];
    }

    protected function authorizeClosingMutation(Request $request): void
    {
        abort_unless($request->user()?->canManageClosing() || $request->user()?->isSuperAdmin(), 403);
    }
}
