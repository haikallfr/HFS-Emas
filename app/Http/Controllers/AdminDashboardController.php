<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\HmReport;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class AdminDashboardController extends Controller
{

    public function __invoke(Request $request): Response
    {
        $filters = [
            'user_id' => $request->string('user_id')->toString(),
            'date_from' => $request->string('date_from')->toString(),
            'date_to' => $request->string('date_to')->toString(),
            'fraud_status' => $request->string('fraud_status')->toString() ?: 'all',
            'equipment_model' => $request->string('equipment_model')->toString(),
        ];

        $reports = HmReport::query()
            ->with('user:id,name,email')
            ->when($filters['user_id'] !== '', fn ($query) => $query->where('user_id', $filters['user_id']))
            ->when($filters['date_from'] !== '', fn ($query) => $query->whereDate('time_submitted', '>=', $filters['date_from']))
            ->when($filters['date_to'] !== '', fn ($query) => $query->whereDate('time_submitted', '<=', $filters['date_to']))
            ->when($filters['equipment_model'] !== '', fn ($query) => $query->where('equipment_model', $filters['equipment_model']))
            ->orderBy('time_submitted')
            ->get();

        $sessions = $reports
            ->groupBy(fn (HmReport $report) => $report->user_id.'|'.$report->time_submitted->toDateString())
            ->flatMap(fn (Collection $groupedReports) => $this->buildShiftSessions($groupedReports->values()))
            ->when(
                $filters['fraud_status'] === 'clean',
                fn (Collection $items) => $items->where('fraud_score', 0),
            )
            ->when(
                $filters['fraud_status'] === 'flagged',
                fn (Collection $items) => $items->where('fraud_score', '>', 0),
            )
            ->sortByDesc('time_submitted')
            ->values();

        return Inertia::render('Admin/Dashboard', [
            'reports' => $sessions,
            'summary' => [
                'total' => $sessions->count(),
                'flagged' => $sessions->where('fraud_score', '>', 0)->count(),
                'clean' => $sessions->where('fraud_score', 0)->count(),
                'total_fuel' => round(
                    $sessions->sum(fn (array $session): float => (float) ($session['fuel_reference']['fuel_by_hm'] ?? 0)),
                    2,
                ),
            ],
            'filters' => $filters,
            'options' => [
                'operators' => User::query()
                    ->where('role', 'operator')
                    ->orderBy('name')
                    ->get(['id', 'name', 'email'])
                    ->map(fn (User $user) => [
                        'value' => (string) $user->id,
                        'label' => $user->name.' ('.$user->email.')',
                    ])
                    ->values(),
                'equipment_models' => HmReport::query()
                    ->whereNotNull('equipment_model')
                    ->select('equipment_model')
                    ->distinct()
                    ->orderBy('equipment_model')
                    ->pluck('equipment_model')
                    ->map(fn (?string $model) => [
                        'value' => (string) $model,
                        'label' => (string) $model,
                    ])
                    ->values(),
            ],
        ]);
    }

    public function destroy(Request $request, int $session): RedirectResponse
    {
        $openReport = HmReport::query()->find($session);

        if (! $openReport) {
            return redirect()
                ->route('admin.fraud-monitor')
                ->with('status', 'Sesi shift tidak ditemukan atau sudah dihapus.');
        }

        $dayReports = HmReport::query()
            ->where('user_id', $openReport->user_id)
            ->whereDate('time_submitted', $openReport->time_submitted->toDateString())
            ->orderBy('time_submitted')
            ->get();

        $sessionRecord = $this->buildShiftSessions($dayReports)
            ->firstWhere('open_report_id', $session);

        if (! $sessionRecord) {
            return redirect()
                ->route('admin.fraud-monitor')
                ->with('status', 'Sesi shift tidak ditemukan atau sudah dihapus.');
        }

        $reportIds = collect([$sessionRecord['open_report_id'], $sessionRecord['closing_report_id']])
            ->filter()
            ->values();

        $reports = HmReport::query()->whereIn('id', $reportIds)->get();
        $closingReport = $reports->firstWhere('shift_type', 'closing_shift');

        HmReport::query()->whereIn('id', $reportIds)->delete();

        AuditLog::record(
            action: 'report.session_deleted',
            description: 'Super admin menghapus satu sesi shift HM.',
            user: $request->user(),
            request: $request,
            metadata: [
                'open_report_id' => $openReport?->id,
                'closing_report_id' => $closingReport?->id,
                'operator_id' => $openReport?->user_id,
            ],
        );

        return redirect()
            ->route('admin.fraud-monitor')
            ->with('status', 'Sesi shift berhasil dihapus.');
    }

    protected function buildShiftSessions(Collection $reports): Collection
    {
        $sessions = collect();
        $currentOpen = null;

        foreach ($reports as $report) {
            if ($report->shift_type === 'open_shift' || ! $currentOpen) {
                if ($currentOpen) {
                    $sessions->push($this->transformSession($currentOpen, null));
                }

                $currentOpen = $report;

                continue;
            }

            $sessions->push($this->transformSession($currentOpen, $report));
            $currentOpen = null;
        }

        if ($currentOpen) {
            $sessions->push($this->transformSession($currentOpen, null));
        }

        return $sessions;
    }

    protected function transformSession(HmReport $openReport, ?HmReport $closingReport): array
    {
        $subjectReport = $closingReport ?? $openReport;
        $hmDelta = $closingReport ? round((float) $closingReport->hm_input - (float) $openReport->hm_input, 2) : null;
        $elapsedMinutes = $closingReport
            ? max($openReport->time_submitted->diffInMinutes($closingReport->time_submitted), 1)
            : null;
        $hmMinutes = $hmDelta !== null ? (int) round($hmDelta * 60) : null;
        $minuteGap = $elapsedMinutes !== null && $hmMinutes !== null ? abs($hmMinutes - $elapsedMinutes) : null;
        $toleranceMinutes = (int) config('internal.fraud_rules.time_tolerance_minutes', 20);
        $historicalJumpThresholdHm = (float) config('internal.fraud_rules.historical_open_jump_threshold_hm', 1.0);
        $fuelProfile = $this->resolveFuelProfile($openReport->equipment_model);
        $fuelByHm = $hmDelta !== null && $fuelProfile
            ? round($hmDelta * $fuelProfile['liters_per_hour'], 2)
            : null;
        $fuelByTime = $elapsedMinutes !== null && $fuelProfile
            ? round(($elapsedMinutes / 60) * $fuelProfile['liters_per_hour'], 2)
            : null;
        $fuelGap = $fuelByHm !== null && $fuelByTime !== null
            ? round(abs($fuelByHm - $fuelByTime), 2)
            : null;
        $previousReport = HmReport::query()
            ->where('user_id', $openReport->user_id)
            ->where('equipment_model', $openReport->equipment_model)
            ->where('time_submitted', '<', $openReport->time_submitted)
            ->latest('time_submitted')
            ->first();
        $historicalJumpHm = $previousReport
            ? round((float) $openReport->hm_input - (float) $previousReport->hm_input, 2)
            : null;

        return [
            'id' => $openReport->id,
            'open_report_id' => $openReport->id,
            'closing_report_id' => $closingReport?->id,
            'time_submitted' => $subjectReport->time_submitted?->toIso8601String(),
            'fraud_score' => $subjectReport->fraud_score,
            'fraud_flags' => $subjectReport->fraud_flags ?? [],
            'status_label' => $closingReport ? 'Open + Closing' : 'Open Only',
            'operator' => [
                'id' => $openReport->user?->id,
                'name' => $openReport->user?->name,
                'email' => $openReport->user?->email,
            ],
            'equipment' => [
                'model' => $openReport->equipment_model,
                'rate_per_hour' => $fuelProfile['liters_per_hour'] ?? null,
                'profile_label' => $fuelProfile['label'] ?? null,
            ],
            'photos' => [
                'open' => asset('storage/'.$openReport->photo_path),
                'closing' => $closingReport ? asset('storage/'.$closingReport->photo_path) : null,
            ],
            'shift_reference' => [
                'open_hm' => round((float) $openReport->hm_input, 2),
                'closing_hm' => $closingReport ? round((float) $closingReport->hm_input, 2) : null,
                'hm_delta' => $hmDelta,
                'elapsed_minutes' => $elapsedMinutes,
                'hm_minutes' => $hmMinutes,
                'minute_gap' => $minuteGap,
                'tolerance_minutes' => $toleranceMinutes,
                'date' => $openReport->time_submitted->toDateString(),
                'open_time' => $openReport->time_submitted->toIso8601String(),
                'closing_time' => $closingReport?->time_submitted?->toIso8601String(),
                'previous_hm' => $previousReport ? round((float) $previousReport->hm_input, 2) : null,
                'previous_time' => $previousReport?->time_submitted?->toIso8601String(),
                'historical_jump_hm' => $historicalJumpHm,
                'historical_jump_threshold_hm' => $historicalJumpThresholdHm,
            ],
            'fuel_reference' => [
                'fuel_by_hm' => $fuelByHm,
                'fuel_by_time' => $fuelByTime,
                'fuel_gap' => $fuelGap,
            ],
        ];
    }

    protected function resolveFuelProfile(?string $equipmentModel): ?array
    {
        if (! $equipmentModel) {
            return null;
        }

        return collect(config('internal.fuel_profiles'))
            ->first(fn (array $profile): bool => in_array($equipmentModel, $profile['models'], true));
    }
}
