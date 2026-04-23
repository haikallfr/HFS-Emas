<?php

namespace App\Http\Controllers;

use App\Models\AccountingPeriod;
use App\Models\ApprovalRequest;
use App\Models\DailyOperationHeader;
use App\Models\HmReport;
use App\Models\Site;
use App\Services\EnterpriseMetricsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ExecutiveDashboardController extends Controller
{
    public function __construct(
        protected EnterpriseMetricsService $metrics,
    ) {
    }

    public function __invoke(Request $request): Response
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
        $previousPeriod = $selectedPeriod
            ? AccountingPeriod::query()
                ->where('site_id', $selectedPeriod->site_id)
                ->where(function ($query) use ($selectedPeriod): void {
                    $query->where('period_year', '<', $selectedPeriod->period_year)
                        ->orWhere(function ($nested) use ($selectedPeriod): void {
                            $nested->where('period_year', $selectedPeriod->period_year)
                                ->where('period_month', '<', $selectedPeriod->period_month);
                        });
                })
                ->orderByDesc('period_year')
                ->orderByDesc('period_month')
                ->first()
            : null;

        $report = $selectedPeriod ? $this->metrics->buildPeriodReport($selectedPeriod) : $this->emptyReport();
        $previousReport = $previousPeriod ? $this->metrics->buildPeriodReport($previousPeriod) : $this->emptyReport();

        $dailyHeaders = $selectedPeriod
            ? DailyOperationHeader::query()
                ->with('productionEntry')
                ->where('site_id', $selectedPeriod->site_id)
                ->whereBetween('operation_date', [$selectedPeriod->start_date, $selectedPeriod->end_date])
                ->orderBy('operation_date')
                ->get()
            : collect();

        $periodDayCount = $selectedPeriod
            ? max($selectedPeriod->start_date->diffInDays($selectedPeriod->end_date) + 1, 1)
            : 1;

        $approvalSummary = $selectedPeriod
            ? [
                'pending' => ApprovalRequest::query()
                    ->where('site_id', $selectedPeriod->site_id)
                    ->where(function ($query) use ($selectedPeriod): void {
                        $query->whereNull('accounting_period_id')
                            ->orWhere('accounting_period_id', $selectedPeriod->id);
                    })
                    ->whereIn('status', ['pending', 'in_review'])
                    ->count(),
                'period_status' => ApprovalRequest::query()
                    ->where('site_id', $selectedPeriod->site_id)
                    ->where('accounting_period_id', $selectedPeriod->id)
                    ->where('request_type', 'closing_period_status')
                    ->whereIn('status', ['pending', 'in_review'])
                    ->count(),
                'operation_override' => ApprovalRequest::query()
                    ->where('site_id', $selectedPeriod->site_id)
                    ->where('accounting_period_id', $selectedPeriod->id)
                    ->where('request_type', 'operation_override')
                    ->whereIn('status', ['pending', 'in_review'])
                    ->count(),
            ]
            : ['pending' => 0, 'period_status' => 0, 'operation_override' => 0];

        $fraudSummary = $selectedPeriod
            ? [
                'total_reports' => HmReport::query()
                    ->whereBetween('time_submitted', [$selectedPeriod->start_date->startOfDay(), $selectedPeriod->end_date->endOfDay()])
                    ->count(),
                'flagged_reports' => HmReport::query()
                    ->whereBetween('time_submitted', [$selectedPeriod->start_date->startOfDay(), $selectedPeriod->end_date->endOfDay()])
                    ->where('fraud_score', '>', 0)
                    ->count(),
            ]
            : ['total_reports' => 0, 'flagged_reports' => 0];

        $cards = [
            $this->buildCard('Revenue', $report['summary']['revenue'] ?? 0, $previousReport['summary']['revenue'] ?? 0, 'currency'),
            $this->buildCard('Net Profit', $report['summary']['net_profit'] ?? 0, $previousReport['summary']['net_profit'] ?? 0, 'currency'),
            $this->buildCard('Cash Balance', $report['summary']['cash_balance'] ?? 0, $previousReport['summary']['cash_balance'] ?? 0, 'currency'),
            $this->buildCard('Cost per Gram', $report['summary']['cost_per_gram'] ?? 0, $previousReport['summary']['cost_per_gram'] ?? 0, 'currency'),
        ];

        $alerts = collect();

        if (($report['summary']['net_profit'] ?? 0) < 0) {
            $alerts->push([
                'label' => 'Net profit negatif',
                'detail' => 'Periode ini masih mencatat rugi bersih. Review komponen COGS, OPEX, dan bonus.',
                'tone' => 'critical',
            ]);
        }

        if (($report['summary']['runway_months'] ?? 0) < 1 && ($report['summary']['cash_balance'] ?? 0) > 0) {
            $alerts->push([
                'label' => 'Runway di bawah 1 bulan',
                'detail' => 'Burn rate periode ini terlalu tinggi dibanding cash balance saat ini.',
                'tone' => 'warning',
            ]);
        }

        if ($approvalSummary['pending'] > 0) {
            $alerts->push([
                'label' => 'Approval menunggu keputusan',
                'detail' => $approvalSummary['pending'].' approval masih pending atau in review.',
                'tone' => 'warning',
            ]);
        }

        if ($fraudSummary['flagged_reports'] > 0) {
            $alerts->push([
                'label' => 'Fraud monitor mendeteksi laporan janggal',
                'detail' => $fraudSummary['flagged_reports'].' laporan operator butuh review lebih lanjut.',
                'tone' => 'warning',
            ]);
        }

        return Inertia::render('Admin/ExecutiveDashboard', [
            'filters' => [
                'site_id' => $selectedSite ? (string) $selectedSite->id : '',
                'period_id' => $selectedPeriod ? (string) $selectedPeriod->id : '',
            ],
            'sites' => $sites,
            'periods' => $periods->map(fn (AccountingPeriod $period): array => [
                'id' => $period->id,
                'name' => $period->name,
                'status' => $period->status,
            ])->values(),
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
                    'start_date' => $selectedPeriod->start_date->toDateString(),
                    'end_date' => $selectedPeriod->end_date->toDateString(),
                ] : null,
            ],
            'hero' => [
                'title' => $selectedSite ? $selectedSite->name.' Performance Desk' : 'Executive Dashboard',
                'subtitle' => 'Pantau profitabilitas, efisiensi site, cash health, readiness closing, dan approval risk dalam satu layar.',
                'cards' => $cards,
            ],
            'summary' => $report['summary'],
            'pnl' => $report['pnl'],
            'cashflow' => $report['cashflow'],
            'approvalSummary' => $approvalSummary,
            'fraudSummary' => $fraudSummary,
            'alerts' => $alerts->values(),
            'periodReadiness' => [
                'days_recorded' => $dailyHeaders->count(),
                'days_expected' => $periodDayCount,
                'coverage_percent' => round(($dailyHeaders->count() / $periodDayCount) * 100, 2),
                'current_status' => $selectedPeriod?->status,
            ],
            'trend' => [
                'labels' => $dailyHeaders->map(fn (DailyOperationHeader $header): string => $header->operation_date->format('d M'))->values(),
                'production' => $dailyHeaders->map(fn (DailyOperationHeader $header): float => (float) ($header->productionEntry?->production_grams ?? 0))->values(),
                'revenue' => $dailyHeaders->map(function (DailyOperationHeader $header): float {
                    $summary = $this->metrics->buildDaySummary($header);

                    return (float) ($summary['revenue'] ?? 0);
                })->values(),
            ],
            'targets' => $report['targets'],
            'equipmentEfficiency' => collect($report['equipment_efficiency'])->take(5)->values(),
            'routes' => [
                'reporting' => route('admin.reporting.index', [
                    'site_id' => $selectedSite?->id,
                    'period_id' => $selectedPeriod?->id,
                ]),
                'closing' => route('admin.closing.index', [
                    'site_id' => $selectedSite?->id,
                    'period_id' => $selectedPeriod?->id,
                ]),
                'approvals' => route('admin.approvals.index'),
                'fraud_monitor' => route('admin.fraud-monitor'),
            ],
        ]);
    }

    protected function buildCard(string $label, float|int $current, float|int $previous, string $format = 'number'): array
    {
        $delta = (float) $current - (float) $previous;

        return [
            'label' => $label,
            'value' => $current,
            'format' => $format,
            'delta' => $delta,
            'delta_direction' => $delta >= 0 ? 'up' : 'down',
        ];
    }

    protected function emptyReport(): array
    {
        return [
            'summary' => [
                'revenue' => 0,
                'net_profit' => 0,
                'cash_balance' => 0,
                'cost_per_gram' => 0,
                'runway_months' => 0,
            ],
            'pnl' => [],
            'cashflow' => [],
            'targets' => [],
            'equipment_efficiency' => [],
        ];
    }
}
