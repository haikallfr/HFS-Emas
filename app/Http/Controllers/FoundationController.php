<?php

namespace App\Http\Controllers;

use App\Models\AccountingPeriod;
use App\Models\AuditLog;
use App\Models\BonusSchemeHeader;
use App\Models\Company;
use App\Models\CostCategory;
use App\Models\EquipmentHeader;
use App\Models\PositionHeader;
use App\Models\ReferencePriceHeader;
use App\Models\Site;
use App\Models\TargetParameterHeader;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class FoundationController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Foundation', [
            'summary' => [
                'companies' => Company::query()->count(),
                'sites' => Site::query()->count(),
                'open_periods' => AccountingPeriod::query()->whereIn('status', ['draft', 'in_review', 'approved'])->count(),
                'active_equipments' => EquipmentHeader::query()->where('is_active', true)->count(),
            ],
            'companies' => Company::query()
                ->withCount('sites')
                ->orderBy('name')
                ->get(),
            'sites' => Site::query()
                ->with('company:id,name')
                ->orderBy('name')
                ->get(),
            'periods' => AccountingPeriod::query()
                ->with('site:id,name')
                ->orderByDesc('period_year')
                ->orderByDesc('period_month')
                ->limit(18)
                ->get(),
            'referencePrices' => ReferencePriceHeader::query()
                ->with(['site:id,name', 'currentVersion'])
                ->orderBy('name')
                ->get(),
            'positions' => PositionHeader::query()
                ->with('currentSalaryVersion')
                ->orderBy('name')
                ->get(),
            'equipments' => EquipmentHeader::query()
                ->with(['site:id,name', 'currentProfileVersion'])
                ->orderBy('name')
                ->get(),
            'costCategories' => CostCategory::query()
                ->orderBy('group_name')
                ->orderBy('name')
                ->get(),
            'bonusSchemes' => BonusSchemeHeader::query()
                ->with('currentVersion')
                ->orderBy('name')
                ->get(),
            'targets' => TargetParameterHeader::query()
                ->with(['site:id,name', 'currentVersion'])
                ->orderBy('name')
                ->get(),
            'options' => [
                'companies' => Company::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
                'sites' => Site::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
                'period_statuses' => ['draft', 'in_review', 'approved', 'closed', 'locked', 'reopened'],
                'price_types' => ['gold_bijian', 'gold_batangan', 'fuel', 'chemical', 'sparepart_standard'],
                'labor_classes' => ['direct', 'overhead'],
                'pnl_classes' => ['cogs', 'opex', 'non_operating', 'capex'],
                'cashflow_classes' => ['operating', 'investing', 'financing'],
                'bonus_basis_types' => ['gram', 'revenue', 'profit'],
                'target_bands' => ['minimum', 'safe', 'high'],
                'target_metrics' => [
                    'production_minimum',
                    'production_safe',
                    'profit_target',
                    'cash_minimum',
                    'margin_minimum',
                    'bep_production',
                    'fuel_efficiency',
                    'downtime_maximum',
                ],
            ],
        ]);
    }

    public function storeCompany(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ]);

        $company = Company::query()->updateOrCreate(
            ['code' => $validated['code']],
            $validated,
        );

        AuditLog::record(
            action: 'foundation.company_saved',
            description: 'Master perusahaan ditambahkan atau diperbarui.',
            user: $request->user(),
            request: $request,
            subject: $company,
            metadata: $validated,
        );

        return back()->with('status', 'Master perusahaan berhasil disimpan.');
    }

    public function storeSite(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'timezone' => ['required', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
        ]);

        $site = Site::query()->updateOrCreate(
            ['code' => $validated['code']],
            $validated,
        );

        AuditLog::record(
            action: 'foundation.site_saved',
            description: 'Master site ditambahkan atau diperbarui.',
            user: $request->user(),
            request: $request,
            subject: $site,
            metadata: $validated,
        );

        return back()->with('status', 'Master site berhasil disimpan.');
    }

    public function storePeriod(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_id' => ['required', 'exists:sites,id'],
            'name' => ['required', 'string', 'max:255'],
            'period_year' => ['required', 'integer', 'min:2024', 'max:2100'],
            'period_month' => ['required', 'integer', 'between:1,12'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'status' => ['required', Rule::in(['draft', 'in_review', 'approved', 'closed', 'locked', 'reopened'])],
        ]);

        $period = AccountingPeriod::query()->updateOrCreate(
            [
                'site_id' => $validated['site_id'],
                'period_year' => $validated['period_year'],
                'period_month' => $validated['period_month'],
            ],
            $validated,
        );

        AuditLog::record(
            action: 'foundation.period_saved',
            description: 'Accounting period ditambahkan atau diperbarui.',
            user: $request->user(),
            request: $request,
            subject: $period,
            metadata: $validated,
        );

        return back()->with('status', 'Accounting period berhasil disimpan.');
    }

    public function storeReferencePrice(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_id' => ['nullable', 'exists:sites,id'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'price_type' => ['required', Rule::in(['gold_bijian', 'gold_batangan', 'fuel', 'chemical', 'sparepart_standard'])],
            'unit' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0'],
            'effective_from' => ['required', 'date'],
            'change_reason' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $header = ReferencePriceHeader::query()->updateOrCreate(
                ['code' => $validated['code']],
                [
                    'site_id' => $validated['site_id'],
                    'name' => $validated['name'],
                    'price_type' => $validated['price_type'],
                    'unit' => $validated['unit'],
                    'notes' => $validated['notes'],
                    'is_active' => true,
                ],
            );

            $version = $this->upsertVersion(
                $header->versions(),
                [
                    'price' => $validated['price'],
                    'effective_from' => $validated['effective_from'],
                    'change_reason' => $validated['change_reason'],
                    'approved_by' => $request->user()?->id,
                ],
            );

            AuditLog::record(
                action: 'foundation.reference_price_version_saved',
                description: 'Versi harga acuan ditambahkan atau diperbarui.',
                user: $request->user(),
                request: $request,
                subject: $version,
                metadata: $validated,
            );
        });

        return back()->with('status', 'Harga acuan berhasil disimpan.');
    }

    public function storePosition(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'job_type' => ['nullable', 'string', 'max:255'],
            'labor_class' => ['required', Rule::in(['direct', 'overhead'])],
            'default_headcount' => ['required', 'integer', 'min:1'],
            'basic_salary' => ['required', 'numeric', 'min:0'],
            'allowance' => ['required', 'numeric', 'min:0'],
            'effective_from' => ['required', 'date'],
            'change_reason' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $header = PositionHeader::query()->updateOrCreate(
                ['code' => $validated['code']],
                [
                    'name' => $validated['name'],
                    'job_type' => $validated['job_type'],
                    'labor_class' => $validated['labor_class'],
                    'is_active' => true,
                ],
            );

            $version = $this->upsertVersion(
                $header->salaryVersions(),
                [
                    'default_headcount' => $validated['default_headcount'],
                    'basic_salary' => $validated['basic_salary'],
                    'allowance' => $validated['allowance'],
                    'effective_from' => $validated['effective_from'],
                    'change_reason' => $validated['change_reason'],
                    'approved_by' => $request->user()?->id,
                ],
            );

            AuditLog::record(
                action: 'foundation.position_salary_version_saved',
                description: 'Versi master jabatan dan gaji ditambahkan atau diperbarui.',
                user: $request->user(),
                request: $request,
                subject: $version,
                metadata: $validated,
            );
        });

        return back()->with('status', 'Master jabatan dan gaji berhasil disimpan.');
    }

    public function storeEquipment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_id' => ['nullable', 'exists:sites,id'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'equipment_type' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'capacity' => ['nullable', 'string', 'max:255'],
            'ownership_status' => ['required', 'string', 'max:100'],
            'fuel_liters_per_hour' => ['required', 'numeric', 'min:0'],
            'standard_hours_per_day' => ['required', 'numeric', 'min:0'],
            'maintenance_standard_amount' => ['required', 'numeric', 'min:0'],
            'maintenance_standard_basis' => ['required', 'string', 'max:50'],
            'sparepart_standard_amount' => ['required', 'numeric', 'min:0'],
            'sparepart_standard_basis' => ['required', 'string', 'max:50'],
            'effective_from' => ['required', 'date'],
            'change_reason' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $header = EquipmentHeader::query()->updateOrCreate(
                ['code' => $validated['code']],
                [
                    'site_id' => $validated['site_id'],
                    'name' => $validated['name'],
                    'equipment_type' => $validated['equipment_type'],
                    'category' => $validated['category'],
                    'capacity' => $validated['capacity'],
                    'ownership_status' => $validated['ownership_status'],
                    'is_active' => true,
                ],
            );

            $version = $this->upsertVersion(
                $header->profileVersions(),
                [
                    'fuel_liters_per_hour' => $validated['fuel_liters_per_hour'],
                    'standard_hours_per_day' => $validated['standard_hours_per_day'],
                    'maintenance_standard_amount' => $validated['maintenance_standard_amount'],
                    'maintenance_standard_basis' => $validated['maintenance_standard_basis'],
                    'sparepart_standard_amount' => $validated['sparepart_standard_amount'],
                    'sparepart_standard_basis' => $validated['sparepart_standard_basis'],
                    'effective_from' => $validated['effective_from'],
                    'change_reason' => $validated['change_reason'],
                    'approved_by' => $request->user()?->id,
                ],
            );

            AuditLog::record(
                action: 'foundation.equipment_profile_version_saved',
                description: 'Versi profil alat ditambahkan atau diperbarui.',
                user: $request->user(),
                request: $request,
                subject: $version,
                metadata: $validated,
            );
        });

        return back()->with('status', 'Master alat berhasil disimpan.');
    }

    public function storeCostCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'group_name' => ['required', 'string', 'max:255'],
            'pnl_class' => ['required', Rule::in(['cogs', 'opex', 'non_operating', 'capex'])],
            'cashflow_class' => ['required', Rule::in(['operating', 'investing', 'financing'])],
            'approval_level' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'is_active' => ['required', 'boolean'],
        ]);

        $category = CostCategory::query()->updateOrCreate(
            ['code' => $validated['code']],
            $validated,
        );

        AuditLog::record(
            action: 'foundation.cost_category_saved',
            description: 'Kategori biaya ditambahkan atau diperbarui.',
            user: $request->user(),
            request: $request,
            subject: $category,
            metadata: $validated,
        );

        return back()->with('status', 'Kategori biaya berhasil disimpan.');
    }

    public function storeBonusScheme(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'basis_type' => ['required', Rule::in(['gram', 'revenue', 'profit'])],
            'default_percentage' => ['required', 'numeric', 'min:0'],
            'minimum_target' => ['required', 'numeric', 'min:0'],
            'distribution' => ['nullable', 'string', 'max:1000'],
            'effective_from' => ['required', 'date'],
            'change_reason' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $header = BonusSchemeHeader::query()->updateOrCreate(
                ['code' => $validated['code']],
                [
                    'name' => $validated['name'],
                    'basis_type' => $validated['basis_type'],
                    'is_active' => true,
                ],
            );

            $distribution = blank($validated['distribution'])
                ? null
                : collect(explode(',', $validated['distribution']))
                    ->map(fn (string $item): string => trim($item))
                    ->filter()
                    ->values()
                    ->all();

            $version = $this->upsertVersion(
                $header->versions(),
                [
                    'default_percentage' => $validated['default_percentage'],
                    'minimum_target' => $validated['minimum_target'],
                    'distribution' => $distribution,
                    'effective_from' => $validated['effective_from'],
                    'change_reason' => $validated['change_reason'],
                    'approved_by' => $request->user()?->id,
                ],
            );

            AuditLog::record(
                action: 'foundation.bonus_scheme_version_saved',
                description: 'Skema bonus ditambahkan atau diperbarui.',
                user: $request->user(),
                request: $request,
                subject: $version,
                metadata: [
                    ...$validated,
                    'distribution' => $distribution,
                ],
            );
        });

        return back()->with('status', 'Skema bonus berhasil disimpan.');
    }

    public function storeTargetParameter(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_id' => ['nullable', 'exists:sites,id'],
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'metric_key' => ['required', Rule::in([
                'production_minimum',
                'production_safe',
                'profit_target',
                'cash_minimum',
                'margin_minimum',
                'bep_production',
                'fuel_efficiency',
                'downtime_maximum',
            ])],
            'target_value' => ['required', 'numeric', 'min:0'],
            'target_band' => ['required', Rule::in(['minimum', 'safe', 'high'])],
            'effective_from' => ['required', 'date'],
            'change_reason' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $header = TargetParameterHeader::query()->updateOrCreate(
                ['code' => $validated['code']],
                [
                    'site_id' => $validated['site_id'],
                    'name' => $validated['name'],
                    'metric_key' => $validated['metric_key'],
                    'is_active' => true,
                ],
            );

            $version = $this->upsertVersion(
                $header->versions(),
                [
                    'target_value' => $validated['target_value'],
                    'target_band' => $validated['target_band'],
                    'effective_from' => $validated['effective_from'],
                    'change_reason' => $validated['change_reason'],
                    'approved_by' => $request->user()?->id,
                ],
            );

            AuditLog::record(
                action: 'foundation.target_parameter_version_saved',
                description: 'Target dan parameter ditambahkan atau diperbarui.',
                user: $request->user(),
                request: $request,
                subject: $version,
                metadata: $validated,
            );
        });

        return back()->with('status', 'Target dan parameter berhasil disimpan.');
    }

    public function destroy(Request $request, string $resource, int $record): RedirectResponse
    {
        [$label, $modelClass] = $this->resolveDestroyTarget($resource);

        /** @var \Illuminate\Database\Eloquent\Model $model */
        $model = $modelClass::query()->findOrFail($record);

        if ($message = $this->foundationDeleteBlockReason($resource, $model)) {
            return back()->with('error', $message);
        }

        try {
            DB::transaction(function () use ($request, $resource, $label, $model): void {
                $snapshot = $model->toArray();

                AuditLog::record(
                    action: "foundation.{$resource}_deleted",
                    description: "{$label} dihapus dari master data.",
                    user: $request->user(),
                    request: $request,
                    subject: $model,
                    metadata: [
                        'resource' => $resource,
                        'snapshot' => $snapshot,
                    ],
                );

                $model->delete();
            });
        } catch (QueryException) {
            return back()->with('error', "{$label} tidak bisa dihapus karena masih dipakai data lain. Nonaktifkan atau rapikan dependensinya lebih dulu.");
        }

        return back()->with('status', "{$label} berhasil dihapus.");
    }

    private function upsertVersion(HasMany $relation, array $attributes): Model
    {
        $effectiveFrom = Carbon::parse($attributes['effective_from'])->startOfDay();
        $latestVersion = $relation->getQuery()->orderByDesc('effective_from')->first();
        $existing = $relation->getQuery()
            ->whereDate('effective_from', $effectiveFrom->toDateString())
            ->first();

        if (! $existing && $latestVersion && $effectiveFrom->lt(Carbon::parse($latestVersion->effective_from)->startOfDay())) {
            throw ValidationException::withMessages([
                'effective_from' => 'Tanggal efektif baru harus sama atau lebih baru dari versi aktif terakhir.',
            ]);
        }

        if ($existing) {
            $existing->fill($attributes + ['is_current' => true]);
            $existing->save();

            return $existing;
        }

        if ($latestVersion) {
            $relation->getQuery()
                ->where('is_current', true)
                ->update([
                    'is_current' => false,
                    'effective_to' => $effectiveFrom->copy()->subDay()->toDateString(),
                    'updated_at' => now(),
                ]);
        }

        return $relation->create($attributes + ['is_current' => true]);
    }

    private function resolveDestroyTarget(string $resource): array
    {
        return match ($resource) {
            'company' => ['Perusahaan', Company::class],
            'site' => ['Site', Site::class],
            'period' => ['Accounting period', AccountingPeriod::class],
            'reference-price' => ['Harga acuan', ReferencePriceHeader::class],
            'position' => ['Jabatan', PositionHeader::class],
            'equipment' => ['Alat', EquipmentHeader::class],
            'cost-category' => ['Kategori biaya', CostCategory::class],
            'bonus-scheme' => ['Skema bonus', BonusSchemeHeader::class],
            'target' => ['Target', TargetParameterHeader::class],
            default => abort(404),
        };
    }

    private function foundationDeleteBlockReason(string $resource, Model $model): ?string
    {
        return match ($resource) {
            'company' => $this->tableHasRows('sites', 'company_id', $model->getKey())
                ? 'Perusahaan tidak bisa dihapus karena masih memiliki site aktif atau histori site. Hapus atau pindahkan site lebih dulu.'
                : null,
            'site' => $this->siteDeleteBlockReason($model),
            'period' => $this->periodDeleteBlockReason($model),
            'reference-price' => $this->referencePriceDeleteBlockReason($model),
            'position' => $this->positionDeleteBlockReason($model),
            'equipment' => $this->equipmentDeleteBlockReason($model),
            'cost-category' => $this->costCategoryDeleteBlockReason($model),
            'bonus-scheme' => $this->bonusSchemeDeleteBlockReason($model),
            'target' => $this->targetDeleteBlockReason($model),
            default => 'Master data ini tidak bisa dihapus.',
        };
    }

    private function siteDeleteBlockReason(Model $model): ?string
    {
        $siteId = $model->getKey();

        foreach ([
            'accounting_periods',
            'reference_price_headers',
            'equipment_headers',
            'target_parameter_headers',
            'daily_operation_headers',
            'monthly_payroll_runs',
            'monthly_overhead_entries',
            'monthly_tax_entries',
            'monthly_depreciation_entries',
            'monthly_interest_entries',
            'monthly_bonus_entries',
            'stock_adjustments',
            'production_adjustments',
            'report_snapshots',
            'approval_requests',
        ] as $table) {
            if ($this->tableHasRows($table, 'site_id', $siteId)) {
                return 'Site tidak bisa dihapus karena sudah dipakai transaksi, approval, atau snapshot laporan.';
            }
        }

        return null;
    }

    private function periodDeleteBlockReason(Model $model): ?string
    {
        $periodId = $model->getKey();

        foreach ([
            'daily_operation_headers',
            'monthly_payroll_runs',
            'monthly_overhead_entries',
            'monthly_tax_entries',
            'monthly_depreciation_entries',
            'monthly_interest_entries',
            'monthly_bonus_entries',
            'stock_adjustments',
            'production_adjustments',
            'report_snapshots',
            'approval_requests',
            'fuel_stock_transactions',
            'gold_sales',
        ] as $table) {
            if ($this->tableHasRows($table, 'accounting_period_id', $periodId)) {
                return 'Accounting period tidak bisa dihapus karena sudah memiliki data operasional, closing, atau laporan.';
            }
        }

        return null;
    }

    private function referencePriceDeleteBlockReason(Model $model): ?string
    {
        $versionIds = DB::table('reference_price_versions')
            ->where('reference_price_header_id', $model->getKey())
            ->pluck('id');

        if ($versionIds->isEmpty()) {
            return null;
        }

        if (
            DB::table('daily_production_entries')->whereIn('gold_price_reference_version_id', $versionIds)->exists()
            || DB::table('daily_fuel_entries')->whereIn('fuel_price_reference_version_id', $versionIds)->exists()
        ) {
            return 'Harga acuan tidak bisa dihapus karena sudah dipakai di histori operasional harian.';
        }

        return null;
    }

    private function positionDeleteBlockReason(Model $model): ?string
    {
        if ($this->tableHasRows('monthly_payroll_lines', 'position_header_id', $model->getKey())) {
            return 'Jabatan tidak bisa dihapus karena sudah dipakai di payroll bulanan.';
        }

        return null;
    }

    private function equipmentDeleteBlockReason(Model $model): ?string
    {
        $equipmentId = $model->getKey();

        foreach ([
            'daily_equipment_usage_entries',
            'daily_fuel_entries',
            'maintenance_events',
            'sparepart_events',
        ] as $table) {
            if ($this->tableHasRows($table, 'equipment_header_id', $equipmentId)) {
                return 'Alat tidak bisa dihapus karena sudah dipakai pada histori operasional harian.';
            }
        }

        return null;
    }

    private function costCategoryDeleteBlockReason(Model $model): ?string
    {
        $categoryId = $model->getKey();

        if (
            $this->tableHasRows('daily_expense_entries', 'cost_category_id', $categoryId)
            || $this->tableHasRows('monthly_overhead_entries', 'cost_category_id', $categoryId)
        ) {
            return 'Kategori biaya tidak bisa dihapus karena sudah dipakai transaksi biaya harian atau closing.';
        }

        return null;
    }

    private function bonusSchemeDeleteBlockReason(Model $model): ?string
    {
        if ($this->tableHasRows('monthly_bonus_entries', 'bonus_scheme_header_id', $model->getKey())) {
            return 'Skema bonus tidak bisa dihapus karena sudah dipakai closing bonus bulanan.';
        }

        return null;
    }

    private function targetDeleteBlockReason(Model $model): ?string
    {
        if ($this->tableHasRows('report_snapshots', 'site_id', $model->getAttribute('site_id')) && $model->getAttribute('site_id')) {
            return 'Target site ini tidak bisa dihapus karena sudah dipakai untuk snapshot laporan.';
        }

        return null;
    }

    private function tableHasRows(string $table, string $column, mixed $value): bool
    {
        if ($value === null) {
            return false;
        }

        return DB::table($table)->where($column, $value)->exists();
    }
}
