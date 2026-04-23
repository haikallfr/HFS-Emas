<?php

namespace App\Http\Controllers;

use App\Exports\EnterpriseFinancialReportExport;
use App\Models\AccountingPeriod;
use App\Models\AuditLog;
use App\Models\Site;
use App\Services\EnterpriseMetricsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class FinancialReportExportController extends Controller
{
    public function __construct(
        protected EnterpriseMetricsService $metrics,
    ) {
    }

    public function pdf(Request $request)
    {
        $payload = $this->buildPayload($request);

        $pdf = Pdf::loadView('reports.financial-statement', $payload)
            ->setPaper('a4', 'portrait');

        return $pdf->download($this->buildFilename($payload, 'pdf'));
    }

    public function excel(Request $request)
    {
        $payload = $this->buildPayload($request);

        return Excel::download(
            new EnterpriseFinancialReportExport($payload),
            $this->buildFilename($payload, 'xlsx'),
        );
    }

    protected function buildPayload(Request $request): array
    {
        $siteId = $request->integer('site_id');
        $periodId = $request->integer('period_id');

        $sites = Site::query()
            ->with('company:id,name,legal_name')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $selectedSite = $sites->firstWhere('id', $siteId) ?? $sites->first();
        abort_unless($selectedSite, 404);
        $periods = AccountingPeriod::query()
            ->where('site_id', $selectedSite->id)
            ->orderByDesc('period_year')
            ->orderByDesc('period_month')
            ->get();
        $selectedPeriod = $periods->firstWhere('id', $periodId) ?? $periods->first();
        abort_unless($selectedPeriod, 404);

        $report = $this->metrics->buildPeriodReport($selectedPeriod);
        $masterChanges = AuditLog::query()
            ->where(function ($query): void {
                $query->where('action', 'like', 'foundation.%')
                    ->orWhere('action', 'like', 'closing.period_status_%')
                    ->orWhere('action', 'like', 'approval.%');
            })
            ->with('user:id,name')
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (AuditLog $log): array => [
                'action' => $log->action,
                'description' => $log->description,
                'user_name' => $log->user?->name,
                'created_at' => $log->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return [
            'context' => [
                'company' => [
                    'name' => $selectedSite->company?->name ?? 'HFS Emas',
                    'legal_name' => $selectedSite->company?->legal_name ?? $selectedSite->company?->name ?? 'HFS Emas',
                ],
                'site' => [
                    'id' => $selectedSite->id,
                    'code' => $selectedSite->code,
                    'name' => $selectedSite->name,
                    'location' => $selectedSite->location,
                ],
                'period' => [
                    'id' => $selectedPeriod->id,
                    'name' => $selectedPeriod->name,
                    'status' => $selectedPeriod->status,
                    'start_date' => $selectedPeriod->start_date?->toDateString(),
                    'end_date' => $selectedPeriod->end_date?->toDateString(),
                ],
            ],
            'summary' => $report['summary'],
            'pnl' => $report['pnl'],
            'cashflow' => $report['cashflow'],
            'components' => $report['components'],
            'equipmentEfficiency' => $report['equipment_efficiency'],
            'payrollBreakdown' => $report['payroll_breakdown'],
            'targets' => $report['targets'],
            'masterChanges' => $masterChanges,
            'generated_at' => now(config('app.timezone'))->toIso8601String(),
            'generated_by' => $request->user()?->name ?? 'System',
        ];
    }

    protected function buildFilename(array $payload, string $extension): string
    {
        $siteCode = $payload['context']['site']['code'] ?? 'SITE';
        $periodName = Str::slug($payload['context']['period']['name'] ?? now()->format('Y-m'));

        return 'financial-report-'.$siteCode.'-'.$periodName.'.'.$extension;
    }
}
