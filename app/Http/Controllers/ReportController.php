<?php

namespace App\Http\Controllers;

use App\Jobs\AnalyzeFraudJob;
use App\Models\AuditLog;
use App\Models\HmReport;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('Operator/ReportForm', [
            'status' => session('status'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hm_input' => ['required', 'numeric', 'min:0'],
            'photo' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'],
            'device_fingerprint' => ['required', 'string', 'max:255'],
            'time_opened' => ['required', 'integer'],
        ]);

        $equipmentModel = $request->user()?->equipment_model;

        if (! $equipmentModel || ! in_array($equipmentModel, $this->equipmentModels(), true)) {
            return back()->withErrors([
                'hm_input' => 'Unit alat untuk akun ini belum diatur oleh admin.',
            ]);
        }

        $storedPath = $request->file('photo')->store('reports', 'public');
        $absolutePath = Storage::disk('public')->path($storedPath);
        $openedAt = Carbon::createFromTimestampMs($validated['time_opened'], config('app.timezone'));
        $submittedAt = now();

        $report = HmReport::create([
            'user_id' => $request->user()->id,
            'equipment_model' => $equipmentModel,
            'hm_input' => round((float) $validated['hm_input'], 2),
            'photo_path' => $storedPath,
            'photo_hash' => md5_file($absolutePath),
            'device_fingerprint' => $validated['device_fingerprint'],
            'time_opened' => $openedAt,
            'time_submitted' => $submittedAt,
            'shift_type' => $this->detectShiftType($submittedAt, $request->user()->id),
            'fraud_score' => 0,
            'fraud_flags' => [],
        ]);

        $request->user()->forceFill([
            'device_fingerprint' => $validated['device_fingerprint'],
        ])->save();

        AuditLog::record(
            action: 'report.submitted',
            description: 'Operator mengirim laporan HM baru.',
            user: $request->user(),
            request: $request,
            subject: $report,
            metadata: [
                'equipment_model' => $report->equipment_model,
                'hm_input' => $report->hm_input,
                'shift_type' => $report->shift_type,
                'fraud_score' => $report->fraud_score,
            ],
        );

        if (app()->environment('local') && config('queue.default') !== 'redis') {
            AnalyzeFraudJob::dispatchAfterResponse($report);
        } else {
            AnalyzeFraudJob::dispatch($report);
        }

        return redirect()
            ->route('operator.reports.create')
            ->with('status', 'Laporan berhasil dikirim dan sedang dianalisis.');
    }

    protected function detectShiftType(Carbon $submittedAt, int $userId): string
    {
        $latestTodayReport = HmReport::query()
            ->where('user_id', $userId)
            ->whereDate('time_submitted', $submittedAt->toDateString())
            ->latest('time_submitted')
            ->first();

        if (! $latestTodayReport) {
            return 'open_shift';
        }

        return $latestTodayReport->shift_type === 'open_shift'
            ? 'closing_shift'
            : 'open_shift';
    }

    protected function equipmentModels(): array
    {
        return collect(config('internal.fuel_profiles'))
            ->flatMap(fn (array $profile): array => $profile['models'])
            ->values()
            ->all();
    }
}
