<?php

namespace App\Http\Controllers;

use App\Models\AccountingPeriod;
use App\Models\ReferencePriceHeader;
use App\Models\Site;
use App\Models\TargetParameterHeader;
use App\Services\EnterpriseMetricsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KpiHubController extends Controller
{
    public function __construct(
        protected EnterpriseMetricsService $metrics,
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
        $report = $selectedPeriod ? $this->metrics->buildPeriodReport($selectedPeriod) : $this->emptyReport();

        return Inertia::render('Admin/KpiHub', [
            'filters' => [
                'site_id' => $selectedSite ? (string) $selectedSite->id : '',
                'period_id' => $selectedPeriod ? (string) $selectedPeriod->id : '',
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
                ] : null,
            ],
            'sites' => $sites,
            'periods' => $periods->map(fn (AccountingPeriod $period): array => [
                'id' => $period->id,
                'name' => $period->name,
                'status' => $period->status,
            ])->values(),
            'summary' => [
                'active_targets' => TargetParameterHeader::query()->where('is_active', true)->count(),
                'reference_prices' => ReferencePriceHeader::query()->where('is_active', true)->count(),
                'analytic_groups' => 6,
                'production_grams' => $report['summary']['production_grams'] ?? 0,
                'cost_per_gram' => $report['summary']['cost_per_gram'] ?? 0,
                'fuel_liters_per_gram' => $report['summary']['fuel_liters_per_gram'] ?? 0,
                'burn_rate' => $report['summary']['burn_rate'] ?? 0,
            ],
            'analyticGroups' => [
                'Profitability: gross margin, operating margin, net margin.',
                'Cost efficiency: cost per gram, COGS per gram, OPEX per gram.',
                'Fuel efficiency: liters per gram dan biaya BBM per gram.',
                'Equipment efficiency: utilization, downtime rate, dan cost alat per gram.',
                'Cash health: burn rate, runway, dan cash balance.',
                'Target analysis: pencapaian target produksi, cash minimum, dan efisiensi.',
            ],
            'kpis' => [
                'profitability' => [
                    'gross_margin' => $report['summary']['gross_margin'] ?? 0,
                    'operating_margin' => $report['summary']['operating_margin'] ?? 0,
                    'net_margin' => $report['summary']['net_margin'] ?? 0,
                ],
                'efficiency' => [
                    'cost_per_gram' => $report['summary']['cost_per_gram'] ?? 0,
                    'cogs_per_gram' => $report['summary']['cogs_per_gram'] ?? 0,
                    'opex_per_gram' => $report['summary']['opex_per_gram'] ?? 0,
                    'fuel_liters_per_gram' => $report['summary']['fuel_liters_per_gram'] ?? 0,
                    'fuel_cost_per_gram' => $report['summary']['fuel_cost_per_gram'] ?? 0,
                ],
                'cash' => [
                    'cash_balance' => $report['summary']['cash_balance'] ?? 0,
                    'burn_rate' => $report['summary']['burn_rate'] ?? 0,
                    'runway_months' => $report['summary']['runway_months'] ?? 0,
                ],
                'targets' => $report['targets'],
                'equipment_efficiency' => $report['equipment_efficiency'],
            ],
        ]);
    }

    protected function emptyReport(): array
    {
        return [
            'summary' => [
                'production_grams' => 0,
                'cost_per_gram' => 0,
                'fuel_liters_per_gram' => 0,
                'fuel_cost_per_gram' => 0,
                'cogs_per_gram' => 0,
                'opex_per_gram' => 0,
                'gross_margin' => 0,
                'operating_margin' => 0,
                'net_margin' => 0,
                'cash_balance' => 0,
                'burn_rate' => 0,
                'runway_months' => 0,
            ],
            'targets' => [],
            'equipment_efficiency' => [],
        ];
    }
}
