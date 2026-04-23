<?php

namespace App\Services;

use App\Models\AccountingPeriod;
use App\Models\BonusSchemeHeader;
use App\Models\BonusSchemeVersion;
use App\Models\CostCategory;
use App\Models\DailyEquipmentUsageEntry;
use App\Models\DailyOperationHeader;
use App\Models\DailyProductionEntry;
use App\Models\EquipmentHeader;
use App\Models\EquipmentProfileVersion;
use App\Models\MonthlyBonusEntry;
use App\Models\MonthlyDepreciationEntry;
use App\Models\MonthlyInterestEntry;
use App\Models\MonthlyOverheadEntry;
use App\Models\MonthlyPayrollRun;
use App\Models\MonthlyTaxEntry;
use App\Models\PositionHeader;
use App\Models\PositionSalaryVersion;
use App\Models\ReferencePriceVersion;
use App\Models\Site;
use App\Models\TargetParameterHeader;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class EnterpriseMetricsService
{
    public function buildDaySummary(?DailyOperationHeader $header): array
    {
        if (! $header) {
            return [
                'production_grams' => 0,
                'revenue' => 0,
                'fuel_liters' => 0,
                'fuel_cost' => 0,
                'daily_cost' => 0,
                'equipment_count' => 0,
                'downtime_hours' => 0,
            ];
        }

        $production = $header->productionEntry;
        $revenue = $production
            ? (float) $production->production_grams * $this->resolveDailyGoldPrice($production, $header)
            : 0;
        $fuelCost = $header->fuelEntries->sum(
            fn ($entry): float => (float) $entry->final_liters_used * (float) ($entry->final_price_used ?? 0),
        );

        return [
            'production_grams' => round((float) ($production?->production_grams ?? 0), 4),
            'revenue' => round($revenue, 2),
            'fuel_liters' => round((float) $header->fuelEntries->sum('final_liters_used'), 2),
            'fuel_cost' => round($fuelCost, 2),
            'daily_cost' => round(
                $fuelCost
                + (float) $header->expenseEntries->sum('amount')
                + (float) $header->maintenanceEvents->sum('amount_actual')
                + (float) $header->sparepartEvents->sum('amount_actual'),
                2,
            ),
            'equipment_count' => $header->equipmentUsages->count(),
            'downtime_hours' => round((float) $header->equipmentUsages->sum('downtime_hours'), 2),
        ];
    }

    public function buildPeriodReport(AccountingPeriod $period): array
    {
        $headers = DailyOperationHeader::query()
            ->with([
                'productionEntry.goldPriceReferenceVersion',
                'equipmentUsages.equipment',
                'equipmentUsages.profileVersion',
                'fuelEntries.fuelPriceReferenceVersion',
                'expenseEntries.costCategory',
                'maintenanceEvents.equipment.currentProfileVersion',
                'sparepartEvents.equipment.currentProfileVersion',
            ])
            ->where('site_id', $period->site_id)
            ->whereBetween('operation_date', [$period->start_date, $period->end_date])
            ->orderBy('operation_date')
            ->get();

        $productionGrams = 0.0;
        $productionLoss = 0.0;
        $revenue = 0.0;
        $fuelLiters = 0.0;
        $fuelCost = 0.0;
        $maintenanceCost = 0.0;
        $sparepartCost = 0.0;
        $directDailyExpenses = 0.0;
        $opexDailyExpenses = 0.0;
        $nonOperatingDailyExpenses = 0.0;
        $capexExpenses = 0.0;
        $equipmentStats = [];

        foreach ($headers as $header) {
            $production = $header->productionEntry;
            $dayProductionGrams = (float) ($production?->production_grams ?? 0);
            $productionGrams += $dayProductionGrams;
            $productionLoss += (float) ($production?->production_loss_grams ?? 0);

            if ($production) {
                $revenue += $dayProductionGrams * $this->resolveDailyGoldPrice($production, $header);
            }

            foreach ($header->fuelEntries as $fuelEntry) {
                $fuelLiters += (float) $fuelEntry->final_liters_used;
                $fuelCost += (float) $fuelEntry->final_liters_used * (float) ($fuelEntry->final_price_used ?? 0);
            }

            foreach ($header->expenseEntries as $expense) {
                $amount = (float) $expense->amount;
                $class = $expense->costCategory?->pnl_class;

                if ($class === 'cogs') {
                    $directDailyExpenses += $amount;
                } elseif ($class === 'opex') {
                    $opexDailyExpenses += $amount;
                } elseif ($class === 'capex') {
                    $capexExpenses += $amount;
                } else {
                    $nonOperatingDailyExpenses += $amount;
                }
            }

            $maintenanceCost += $this->sumDailyMaintenanceCost($header, $dayProductionGrams);
            $sparepartCost += $this->sumDailySparepartCost($header, $dayProductionGrams);

            foreach ($header->equipmentUsages as $usage) {
                $equipmentId = $usage->equipment_header_id;
                $equipmentStats[$equipmentId] ??= [
                    'equipment_id' => $usage->equipment_header_id,
                    'code' => $usage->equipment?->code,
                    'name' => $usage->equipment?->name,
                    'category' => $usage->equipment?->category,
                    'working_hours' => 0.0,
                    'downtime_hours' => 0.0,
                    'fuel_liters' => 0.0,
                    'fuel_cost' => 0.0,
                    'maintenance_cost' => 0.0,
                    'sparepart_cost' => 0.0,
                ];

                $equipmentStats[$equipmentId]['working_hours'] += (float) $usage->working_hours;
                $equipmentStats[$equipmentId]['downtime_hours'] += (float) $usage->downtime_hours;

                $fuelEntry = $header->fuelEntries
                    ->firstWhere('equipment_header_id', $usage->equipment_header_id);

                if ($fuelEntry) {
                    $equipmentStats[$equipmentId]['fuel_liters'] += (float) $fuelEntry->final_liters_used;
                    $equipmentStats[$equipmentId]['fuel_cost'] += (float) $fuelEntry->final_liters_used * (float) ($fuelEntry->final_price_used ?? 0);
                }

                $equipmentStats[$equipmentId]['maintenance_cost'] += $this->resolveEquipmentMaintenanceCost(
                    $header,
                    $usage,
                    $dayProductionGrams,
                );
                $equipmentStats[$equipmentId]['sparepart_cost'] += $this->resolveEquipmentSparepartCost(
                    $header,
                    $usage,
                    $dayProductionGrams,
                );
            }
        }

        $payrollRun = MonthlyPayrollRun::query()
            ->with(['lines.position'])
            ->where('site_id', $period->site_id)
            ->where('accounting_period_id', $period->id)
            ->first();

        $monthlyOverheads = MonthlyOverheadEntry::query()
            ->with('costCategory')
            ->where('site_id', $period->site_id)
            ->where('accounting_period_id', $period->id)
            ->get();
        $monthlyTaxes = MonthlyTaxEntry::query()
            ->where('site_id', $period->site_id)
            ->where('accounting_period_id', $period->id)
            ->get();
        $monthlyDepreciation = MonthlyDepreciationEntry::query()
            ->where('site_id', $period->site_id)
            ->where('accounting_period_id', $period->id)
            ->get();
        $monthlyInterest = MonthlyInterestEntry::query()
            ->where('site_id', $period->site_id)
            ->where('accounting_period_id', $period->id)
            ->get();
        $monthlyBonus = MonthlyBonusEntry::query()
            ->with('bonusScheme')
            ->where('site_id', $period->site_id)
            ->where('accounting_period_id', $period->id)
            ->get();

        $monthlyOpex = $monthlyOverheads->sum(
            fn (MonthlyOverheadEntry $entry): float => $entry->costCategory?->pnl_class === 'opex' ? (float) $entry->amount : 0,
        );
        $monthlyCapex = $monthlyOverheads->sum(
            fn (MonthlyOverheadEntry $entry): float => $entry->costCategory?->pnl_class === 'capex' ? (float) $entry->amount : 0,
        );
        $monthlyNonOperating = $monthlyOverheads->sum(
            fn (MonthlyOverheadEntry $entry): float => $entry->costCategory?->pnl_class === 'non_operating' ? (float) $entry->amount : 0,
        );
        $monthlyExtraCogs = $monthlyOverheads->sum(
            fn (MonthlyOverheadEntry $entry): float => $entry->costCategory?->pnl_class === 'cogs' ? (float) $entry->amount : 0,
        );

        $directLabor = (float) ($payrollRun?->total_direct_labor ?? 0);
        $overheadLabor = (float) ($payrollRun?->total_overhead_labor ?? 0);
        $totalPayroll = (float) ($payrollRun?->total_payroll ?? 0);
        $bonusTotal = $monthlyBonus->sum(
            fn (MonthlyBonusEntry $entry): float => (float) ($entry->approved_bonus ?: $entry->adjusted_bonus ?: $entry->calculated_bonus),
        );
        $taxTotal = (float) $monthlyTaxes->sum('amount');
        $depreciationTotal = (float) $monthlyDepreciation->sum('amount');
        $interestTotal = $monthlyInterest->sum(
            fn (MonthlyInterestEntry $entry): float => (float) $entry->interest_amount + (float) $entry->installment_amount,
        );

        $cogs = $fuelCost + $maintenanceCost + $sparepartCost + $directLabor + $directDailyExpenses + $monthlyExtraCogs;
        $grossProfit = $revenue - $cogs;
        $opex = $opexDailyExpenses + $monthlyOpex + $overheadLabor;
        $operatingProfit = $grossProfit - $opex;
        $nonOperating = $nonOperatingDailyExpenses + $monthlyNonOperating + $depreciationTotal + $interestTotal;
        $netProfit = $operatingProfit - $nonOperating - $taxTotal - $bonusTotal;
        $totalCost = $cogs + $opex + $nonOperating + $taxTotal + $bonusTotal;
        $avgGoldPrice = $productionGrams > 0 ? $revenue / $productionGrams : 0;
        $cashIn = (float) \App\Models\GoldSale::query()
            ->where('site_id', $period->site_id)
            ->where('accounting_period_id', $period->id)
            ->sum('total_amount');
        $cashOut = $fuelCost + $maintenanceCost + $sparepartCost + $totalPayroll + $monthlyOpex + $monthlyExtraCogs + $taxTotal + $interestTotal + $bonusTotal + $monthlyCapex + $nonOperatingDailyExpenses;
        $cashBalance = $cashIn - $cashOut;

        $equipmentEfficiency = collect($equipmentStats)
            ->map(function (array $row) use ($productionGrams): array {
                $availableHours = $row['working_hours'] + $row['downtime_hours'];
                $totalCost = $row['fuel_cost'] + $row['maintenance_cost'] + $row['sparepart_cost'];

                return [
                    ...$row,
                    'working_hours' => round($row['working_hours'], 2),
                    'downtime_hours' => round($row['downtime_hours'], 2),
                    'fuel_liters' => round($row['fuel_liters'], 2),
                    'fuel_cost' => round($row['fuel_cost'], 2),
                    'maintenance_cost' => round($row['maintenance_cost'], 2),
                    'sparepart_cost' => round($row['sparepart_cost'], 2),
                    'total_cost' => round($totalCost, 2),
                    'utilization_rate' => $availableHours > 0 ? round(($row['working_hours'] / $availableHours) * 100, 2) : 0,
                    'downtime_rate' => $availableHours > 0 ? round(($row['downtime_hours'] / $availableHours) * 100, 2) : 0,
                    'cost_per_gram' => $productionGrams > 0 ? round($totalCost / $productionGrams, 2) : 0,
                ];
            })
            ->sortByDesc('total_cost')
            ->values();

        $targets = TargetParameterHeader::query()
            ->with('currentVersion')
            ->where('is_active', true)
            ->where(function (Builder $query) use ($period): void {
                $query->whereNull('site_id')
                    ->orWhere('site_id', $period->site_id);
            })
            ->orderBy('name')
            ->get()
            ->map(function (TargetParameterHeader $target) use ($productionGrams, $netProfit, $cashBalance, $fuelLiters, $headers): array {
                $targetValue = (float) ($target->currentVersion?->target_value ?? 0);
                $actual = match ($target->metric_key) {
                    'production_minimum', 'production_safe', 'bep_production' => $productionGrams,
                    'profit_target' => $netProfit,
                    'cash_minimum' => $cashBalance,
                    'fuel_efficiency' => $productionGrams > 0 ? $fuelLiters / $productionGrams : 0,
                    'downtime_maximum' => (float) $headers->sum(fn (DailyOperationHeader $header): float => (float) $header->equipmentUsages->sum('downtime_hours')),
                    default => 0,
                };

                return [
                    'name' => $target->name,
                    'metric_key' => $target->metric_key,
                    'target_band' => $target->currentVersion?->target_band,
                    'target_value' => round($targetValue, 4),
                    'actual_value' => round($actual, 4),
                    'variance' => round($actual - $targetValue, 4),
                ];
            })
            ->values();

        $payrollBreakdown = $payrollRun?->lines
            ->map(fn ($line): array => [
                'position' => $line->position?->name,
                'labor_class' => $line->labor_class,
                'actual_headcount' => $line->actual_headcount,
                'line_total' => round(
                    ($line->actual_headcount * ((float) $line->actual_basic_salary + (float) $line->actual_allowance))
                    + (float) $line->adjustment_amount,
                    2,
                ),
            ])
            ->values() ?? collect();

        return [
            'summary' => [
                'production_grams' => round($productionGrams, 4),
                'production_loss_grams' => round($productionLoss, 4),
                'revenue' => round($revenue, 2),
                'fuel_liters' => round($fuelLiters, 2),
                'fuel_cost' => round($fuelCost, 2),
                'maintenance_cost' => round($maintenanceCost, 2),
                'sparepart_cost' => round($sparepartCost, 2),
                'direct_labor' => round($directLabor, 2),
                'overhead_labor' => round($overheadLabor, 2),
                'bonus_total' => round($bonusTotal, 2),
                'tax_total' => round($taxTotal, 2),
                'gross_profit' => round($grossProfit, 2),
                'operating_profit' => round($operatingProfit, 2),
                'net_profit' => round($netProfit, 2),
                'cash_in' => round($cashIn, 2),
                'cash_out' => round($cashOut, 2),
                'cash_balance' => round($cashBalance, 2),
                'burn_rate' => round($cashOut, 2),
                'runway_months' => $cashOut > 0 ? round(max($cashBalance, 0) / $cashOut, 2) : 0,
                'bep_grams' => $avgGoldPrice > 0 ? round($totalCost / $avgGoldPrice, 4) : 0,
                'cost_per_gram' => $productionGrams > 0 ? round($totalCost / $productionGrams, 2) : 0,
                'cogs_per_gram' => $productionGrams > 0 ? round($cogs / $productionGrams, 2) : 0,
                'opex_per_gram' => $productionGrams > 0 ? round($opex / $productionGrams, 2) : 0,
                'fuel_liters_per_gram' => $productionGrams > 0 ? round($fuelLiters / $productionGrams, 4) : 0,
                'fuel_cost_per_gram' => $productionGrams > 0 ? round($fuelCost / $productionGrams, 2) : 0,
                'gross_margin' => $this->percentage($grossProfit, $revenue),
                'operating_margin' => $this->percentage($operatingProfit, $revenue),
                'net_margin' => $this->percentage($netProfit, $revenue),
                'operating_ratio' => $this->percentage($opex, $revenue),
                'bonus_ratio' => $this->percentage($bonusTotal, $revenue),
                'roi' => $monthlyCapex > 0 ? round(($netProfit / $monthlyCapex) * 100, 2) : 0,
            ],
            'pnl' => [
                ['label' => 'Revenue', 'amount' => round($revenue, 2)],
                ['label' => 'COGS', 'amount' => round($cogs, 2)],
                ['label' => 'Gross Profit', 'amount' => round($grossProfit, 2)],
                ['label' => 'OPEX', 'amount' => round($opex, 2)],
                ['label' => 'Operating Profit', 'amount' => round($operatingProfit, 2)],
                ['label' => 'Non-operating Expense', 'amount' => round($nonOperating, 2)],
                ['label' => 'Tax', 'amount' => round($taxTotal, 2)],
                ['label' => 'Bonus', 'amount' => round($bonusTotal, 2)],
                ['label' => 'Net Profit', 'amount' => round($netProfit, 2)],
            ],
            'cashflow' => [
                ['label' => 'Cash In', 'amount' => round($cashIn, 2)],
                ['label' => 'Cash Out', 'amount' => round($cashOut, 2)],
                ['label' => 'Saldo Akhir', 'amount' => round($cashBalance, 2)],
                ['label' => 'Burn Rate', 'amount' => round($cashOut, 2)],
            ],
            'components' => [
                'fuel' => round($fuelCost, 2),
                'maintenance' => round($maintenanceCost, 2),
                'sparepart' => round($sparepartCost, 2),
                'direct_daily_cost' => round($directDailyExpenses, 2),
                'opex_daily' => round($opexDailyExpenses, 2),
                'non_operating_daily' => round($nonOperatingDailyExpenses, 2),
                'monthly_opex' => round($monthlyOpex, 2),
                'monthly_capex' => round($monthlyCapex, 2),
                'monthly_non_operating' => round($monthlyNonOperating, 2),
                'monthly_extra_cogs' => round($monthlyExtraCogs, 2),
            ],
            'equipment_efficiency' => $equipmentEfficiency,
            'payroll_breakdown' => $payrollBreakdown,
            'targets' => $targets,
        ];
    }

    public function resolveReferencePrice(string $priceType, ?int $siteId, CarbonInterface|string $effectiveDate): ?ReferencePriceVersion
    {
        $date = $effectiveDate instanceof CarbonInterface ? $effectiveDate->toDateString() : Carbon::parse($effectiveDate)->toDateString();

        $siteVersion = ReferencePriceVersion::query()
            ->whereHas('header', function (Builder $query) use ($priceType, $siteId): void {
                $query->where('price_type', $priceType)
                    ->where('is_active', true)
                    ->where('site_id', $siteId);
            })
            ->whereDate('effective_from', '<=', $date)
            ->where(function (Builder $query) use ($date): void {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $date);
            })
            ->latest('effective_from')
            ->first();

        if ($siteVersion) {
            return $siteVersion;
        }

        return ReferencePriceVersion::query()
            ->whereHas('header', function (Builder $query) use ($priceType): void {
                $query->where('price_type', $priceType)
                    ->where('is_active', true)
                    ->whereNull('site_id');
            })
            ->whereDate('effective_from', '<=', $date)
            ->where(function (Builder $query) use ($date): void {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $date);
            })
            ->latest('effective_from')
            ->first();
    }

    public function resolveEquipmentProfile(EquipmentHeader $equipment, CarbonInterface|string $effectiveDate): ?EquipmentProfileVersion
    {
        $date = $effectiveDate instanceof CarbonInterface ? $effectiveDate->toDateString() : Carbon::parse($effectiveDate)->toDateString();

        return EquipmentProfileVersion::query()
            ->where('equipment_header_id', $equipment->id)
            ->whereDate('effective_from', '<=', $date)
            ->where(function (Builder $query) use ($date): void {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $date);
            })
            ->latest('effective_from')
            ->first();
    }

    public function resolvePositionSalary(PositionHeader $position, CarbonInterface|string $effectiveDate): ?PositionSalaryVersion
    {
        $date = $effectiveDate instanceof CarbonInterface ? $effectiveDate->toDateString() : Carbon::parse($effectiveDate)->toDateString();

        return PositionSalaryVersion::query()
            ->where('position_header_id', $position->id)
            ->whereDate('effective_from', '<=', $date)
            ->where(function (Builder $query) use ($date): void {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $date);
            })
            ->latest('effective_from')
            ->first();
    }

    public function resolveBonusVersion(BonusSchemeHeader $scheme, CarbonInterface|string $effectiveDate): ?BonusSchemeVersion
    {
        $date = $effectiveDate instanceof CarbonInterface ? $effectiveDate->toDateString() : Carbon::parse($effectiveDate)->toDateString();

        return BonusSchemeVersion::query()
            ->where('bonus_scheme_header_id', $scheme->id)
            ->whereDate('effective_from', '<=', $date)
            ->where(function (Builder $query) use ($date): void {
                $query->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $date);
            })
            ->latest('effective_from')
            ->first();
    }

    public function resolveOpenPeriodForDate(Site $site, CarbonInterface|string $date): ?AccountingPeriod
    {
        $resolvedDate = $date instanceof CarbonInterface ? $date->toDateString() : Carbon::parse($date)->toDateString();

        return AccountingPeriod::query()
            ->where('site_id', $site->id)
            ->whereDate('start_date', '<=', $resolvedDate)
            ->whereDate('end_date', '>=', $resolvedDate)
            ->latest('start_date')
            ->first();
    }

    protected function resolveDailyGoldPrice(DailyProductionEntry $production, DailyOperationHeader $header): float
    {
        if ($production->gold_price_override !== null) {
            return (float) $production->gold_price_override;
        }

        if ($production->goldPriceReferenceVersion) {
            return (float) $production->goldPriceReferenceVersion->price;
        }

        return (float) ($this->resolveReferencePrice('gold_bijian', $header->site_id, $header->operation_date)?->price ?? 0);
    }

    protected function sumDailyMaintenanceCost(DailyOperationHeader $header, float $dayProductionGrams): float
    {
        return $header->equipmentUsages->sum(
            fn (DailyEquipmentUsageEntry $usage): float => $this->resolveEquipmentMaintenanceCost($header, $usage, $dayProductionGrams),
        );
    }

    protected function sumDailySparepartCost(DailyOperationHeader $header, float $dayProductionGrams): float
    {
        return $header->equipmentUsages->sum(
            fn (DailyEquipmentUsageEntry $usage): float => $this->resolveEquipmentSparepartCost($header, $usage, $dayProductionGrams),
        );
    }

    protected function resolveEquipmentMaintenanceCost(DailyOperationHeader $header, DailyEquipmentUsageEntry $usage, float $dayProductionGrams): float
    {
        $actual = $header->maintenanceEvents
            ->where('equipment_header_id', $usage->equipment_header_id)
            ->sum('amount_actual');

        if ($actual > 0) {
            return (float) $actual;
        }

        $profile = $usage->profileVersion ?: $usage->equipment?->currentProfileVersion;

        if (! $profile) {
            return 0.0;
        }

        return $this->resolveStandardAmount(
            (float) $profile->maintenance_standard_amount,
            $profile->maintenance_standard_basis,
            (float) $usage->working_hours,
            $dayProductionGrams,
        );
    }

    protected function resolveEquipmentSparepartCost(DailyOperationHeader $header, DailyEquipmentUsageEntry $usage, float $dayProductionGrams): float
    {
        $actual = $header->sparepartEvents
            ->where('equipment_header_id', $usage->equipment_header_id)
            ->sum('amount_actual');

        if ($actual > 0) {
            return (float) $actual;
        }

        $profile = $usage->profileVersion ?: $usage->equipment?->currentProfileVersion;

        if (! $profile) {
            return 0.0;
        }

        return $this->resolveStandardAmount(
            (float) $profile->sparepart_standard_amount,
            $profile->sparepart_standard_basis,
            (float) $usage->working_hours,
            $dayProductionGrams,
        );
    }

    protected function resolveStandardAmount(float $amount, ?string $basis, float $workingHours, float $productionGrams): float
    {
        return match ($basis) {
            'per_hour' => $amount * $workingHours,
            'per_gram' => $amount * $productionGrams,
            default => $amount,
        };
    }

    protected function percentage(float $numerator, float $denominator): float
    {
        if ($denominator <= 0) {
            return 0.0;
        }

        return round(($numerator / $denominator) * 100, 2);
    }
}
