<?php

namespace App\Jobs;

use App\Models\HmReport;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class AnalyzeFraudJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public HmReport $report)
    {
    }

    public function handle(): void
    {
        $report = HmReport::query()->find($this->report->id);

        if (! $report) {
            return;
        }

        $fraudScore = 0;
        $fraudFlags = [];
        $toleranceMinutes = (int) config('internal.fraud_rules.time_tolerance_minutes', 20);
        $historicalJumpThresholdHm = (float) config('internal.fraud_rules.historical_open_jump_threshold_hm', 1.0);

        $hasSharedDevice = HmReport::query()
            ->where('device_fingerprint', $report->device_fingerprint)
            ->where('user_id', '!=', $report->user_id)
            ->whereDate('time_submitted', $report->time_submitted->toDateString())
            ->exists();

        if ($hasSharedDevice) {
            $fraudScore += 40;
            $fraudFlags[] = 'shared_device';
        }

        if ($report->shift_type === 'open_shift') {
            $previousReport = HmReport::query()
                ->where('user_id', $report->user_id)
                ->where('equipment_model', $report->equipment_model)
                ->where('time_submitted', '<', $report->time_submitted)
                ->latest('time_submitted')
                ->first();

            if ($previousReport) {
                $historicalJumpHm = round((float) $report->hm_input - (float) $previousReport->hm_input, 2);

                if ($historicalJumpHm < 0) {
                    $fraudScore += 70;
                    $fraudFlags[] = 'hm_history_reverse_detected';
                } elseif ($historicalJumpHm > $historicalJumpThresholdHm) {
                    $fraudScore += 55;
                    $fraudFlags[] = 'hm_history_jump_detected';
                }
            }
        }

        if ($report->shift_type === 'closing_shift') {
            $openShift = HmReport::query()
                ->where('user_id', $report->user_id)
                ->where('shift_type', 'open_shift')
                ->whereDate('time_submitted', $report->time_submitted->toDateString())
                ->where('time_submitted', '<=', $report->time_submitted)
                ->latest('time_submitted')
                ->first();

            if ($openShift) {
                $hmDelta = round((float) $report->hm_input - (float) $openShift->hm_input, 2);
                $elapsedMinutes = max($openShift->time_submitted->diffInMinutes($report->time_submitted), 1);
                $hmMinutes = (int) round($hmDelta * 60);
                $minuteGap = abs($hmMinutes - $elapsedMinutes);

                if ($hmDelta < 0) {
                    $fraudScore += 70;
                    $fraudFlags[] = 'hm_reverse_detected';
                } elseif ($minuteGap > $toleranceMinutes) {
                    $fraudScore += 45;
                    $fraudFlags[] = 'hm_time_mismatch';
                }
            } else {
                $fraudScore += 25;
                $fraudFlags[] = 'missing_open_shift_reference';
            }
        }

        $report->update([
            'fraud_score' => min($fraudScore, 100),
            'fraud_flags' => $fraudFlags,
        ]);
    }
}
