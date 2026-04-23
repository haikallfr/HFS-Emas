<?php

namespace App\Http\Controllers;

use App\Models\AccountingPeriod;
use App\Models\AuditLog;
use App\Models\Site;
use App\Services\EnterpriseMetricsService;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\Request;

class ReportingHubController extends Controller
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

        return Inertia::render('Admin/ReportingHub', [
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
                    'start_date' => $selectedPeriod->start_date?->toDateString(),
                    'end_date' => $selectedPeriod->end_date?->toDateString(),
                ] : null,
            ],
            'sites' => $sites,
            'periods' => $periods->map(fn (AccountingPeriod $period): array => [
                'id' => $period->id,
                'name' => $period->name,
                'status' => $period->status,
            ])->values(),
            'summary' => $report['summary'],
            'pnl' => $report['pnl'],
            'cashflow' => $report['cashflow'],
            'components' => $report['components'],
            'equipmentEfficiency' => $report['equipment_efficiency'],
            'payrollBreakdown' => $report['payroll_breakdown'],
            'targets' => $report['targets'],
            'masterChanges' => AuditLog::query()
                ->where(function ($query): void {
                    $query->where('action', 'like', 'foundation.%')
                        ->orWhere('action', 'like', 'closing.period_status_%');
                })
                ->with('user:id,name')
                ->latest('id')
                ->limit(8)
                ->get()
                ->map(fn (AuditLog $log): array => [
                    'id' => $log->id,
                    'action' => $log->action,
                    'description' => $log->description,
                    'user_name' => $log->user?->name,
                    'created_at' => $log->created_at?->toIso8601String(),
                ])
                ->values(),
            'exportTargets' => [
                'PDF Management Pack untuk owner dan director.',
                'Excel detail operasional per site dan accounting period.',
                'Snapshot closing final yang bisa dijadikan arsip laporan bulan berjalan.',
            ],
        ]);
    }

    protected function emptyReport(): array
    {
        return [
            'summary' => [
                'revenue' => 0,
                'gross_profit' => 0,
                'operating_profit' => 0,
                'net_profit' => 0,
                'cash_in' => 0,
                'cash_out' => 0,
                'cash_balance' => 0,
                'burn_rate' => 0,
                'runway_months' => 0,
                'production_grams' => 0,
                'cost_per_gram' => 0,
                'cogs_per_gram' => 0,
                'opex_per_gram' => 0,
                'gross_margin' => 0,
                'operating_margin' => 0,
                'net_margin' => 0,
            ],
            'pnl' => [],
            'cashflow' => [],
            'components' => [],
            'equipment_efficiency' => [],
            'payroll_breakdown' => [],
            'targets' => [],
        ];
    }
}
