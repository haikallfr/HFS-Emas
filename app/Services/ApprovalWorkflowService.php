<?php

namespace App\Services;

use App\Models\AccountingPeriod;
use App\Models\ApprovalRequest;
use App\Models\ApprovalStep;
use App\Models\DailyFuelEntry;
use App\Models\DailyProductionEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApprovalWorkflowService
{
    public function requestOperationOverride(
        Model $subject,
        User $requester,
        Request $request,
        string $summary,
        array $payload = [],
    ): ApprovalRequest {
        $existing = ApprovalRequest::query()
            ->where('request_type', 'operation_override')
            ->whereMorphedTo('subject', $subject)
            ->whereIn('status', ['pending', 'in_review'])
            ->first();

        if ($existing) {
            return $existing->load(['steps', 'requester', 'site', 'period']);
        }

        $header = match (true) {
            $subject instanceof DailyFuelEntry => $subject->header,
            $subject instanceof DailyProductionEntry => $subject->header,
            default => null,
        };

        $requestModel = DB::transaction(function () use ($subject, $requester, $summary, $payload, $header): ApprovalRequest {
            $approval = ApprovalRequest::query()->create([
                'request_type' => 'operation_override',
                'request_code' => 'APR-OPR-'.Str::upper(Str::random(8)),
                'site_id' => $header?->site_id,
                'accounting_period_id' => $header?->accounting_period_id,
                'subject_type' => $subject::class,
                'subject_id' => $subject->getKey(),
                'requested_by' => $requester->id,
                'status' => 'pending',
                'current_step_order' => 1,
                'summary' => $summary,
                'detail' => 'Override harian memerlukan persetujuan berjenjang supervisor lalu finance.',
                'payload' => $payload,
            ]);

            $this->seedSteps($approval, ['supervisor', 'finance']);

            return $approval;
        });

        return $this->autoApproveMatchingInitialStep($requestModel, $requester, 'Auto-approved by requester role');
    }

    public function requestPeriodStatusChange(
        AccountingPeriod $period,
        string $targetStatus,
        User $requester,
        string $summary,
    ): ApprovalRequest {
        $existing = ApprovalRequest::query()
            ->where('request_type', 'closing_period_status')
            ->whereMorphedTo('subject', $period)
            ->where('target_status', $targetStatus)
            ->whereIn('status', ['pending', 'in_review'])
            ->first();

        if ($existing) {
            return $existing->load(['steps', 'requester', 'site', 'period']);
        }

        $steps = match ($targetStatus) {
            'locked' => ['finance', 'director'],
            'reopened' => ['finance', 'owner'],
            default => ['finance', 'owner'],
        };

        $requestModel = DB::transaction(function () use ($period, $targetStatus, $requester, $summary, $steps): ApprovalRequest {
            $approval = ApprovalRequest::query()->create([
                'request_type' => 'closing_period_status',
                'request_code' => 'APR-CLS-'.Str::upper(Str::random(8)),
                'site_id' => $period->site_id,
                'accounting_period_id' => $period->id,
                'subject_type' => $period::class,
                'subject_id' => $period->getKey(),
                'requested_by' => $requester->id,
                'status' => 'pending',
                'current_step_order' => 1,
                'target_status' => $targetStatus,
                'summary' => $summary,
                'detail' => 'Perubahan status closing membutuhkan approval finance dan owner/director sesuai target status.',
                'payload' => [
                    'current_status' => $period->status,
                    'target_status' => $targetStatus,
                ],
            ]);

            $this->seedSteps($approval, $steps);

            return $approval;
        });

        return $this->autoApproveMatchingInitialStep($requestModel, $requester, 'Auto-approved by requester role');
    }

    public function approve(ApprovalRequest $approvalRequest, User $actor, ?string $note = null): ApprovalRequest
    {
        $currentStep = $approvalRequest->steps()
            ->where('step_order', $approvalRequest->current_step_order)
            ->first();

        if (! $currentStep) {
            throw ValidationException::withMessages([
                'approval' => 'Approval step tidak ditemukan.',
            ]);
        }

        if (! $actor->canApproveStep($currentStep->role)) {
            throw ValidationException::withMessages([
                'approval' => 'Role Anda tidak berhak memproses step approval ini.',
            ]);
        }

        return DB::transaction(function () use ($approvalRequest, $currentStep, $actor, $note): ApprovalRequest {
            $currentStep->forceFill([
                'status' => 'approved',
                'acted_by' => $actor->id,
                'acted_at' => now(),
                'note' => $note,
            ])->save();

            $nextStep = $approvalRequest->steps()
                ->where('step_order', '>', $currentStep->step_order)
                ->orderBy('step_order')
                ->first();

            if ($nextStep) {
                $approvalRequest->forceFill([
                    'status' => 'in_review',
                    'current_step_order' => $nextStep->step_order,
                ])->save();

                return $approvalRequest->fresh(['steps', 'requester', 'resolver', 'site', 'period']);
            }

            $approvalRequest->forceFill([
                'status' => 'approved',
                'resolved_by' => $actor->id,
                'resolved_at' => now(),
            ])->save();

            $this->applyApprovedRequest($approvalRequest, $actor);

            return $approvalRequest->fresh(['steps', 'requester', 'resolver', 'site', 'period']);
        });
    }

    public function reject(ApprovalRequest $approvalRequest, User $actor, ?string $note = null): ApprovalRequest
    {
        $currentStep = $approvalRequest->steps()
            ->where('step_order', $approvalRequest->current_step_order)
            ->first();

        if (! $currentStep) {
            throw ValidationException::withMessages([
                'approval' => 'Approval step tidak ditemukan.',
            ]);
        }

        if (! $actor->canApproveStep($currentStep->role)) {
            throw ValidationException::withMessages([
                'approval' => 'Role Anda tidak berhak memproses step approval ini.',
            ]);
        }

        return DB::transaction(function () use ($approvalRequest, $currentStep, $actor, $note): ApprovalRequest {
            $currentStep->forceFill([
                'status' => 'rejected',
                'acted_by' => $actor->id,
                'acted_at' => now(),
                'note' => $note,
            ])->save();

            $approvalRequest->forceFill([
                'status' => 'rejected',
                'resolved_by' => $actor->id,
                'resolved_at' => now(),
            ])->save();

            return $approvalRequest->fresh(['steps', 'requester', 'resolver', 'site', 'period']);
        });
    }

    protected function autoApproveMatchingInitialStep(ApprovalRequest $approvalRequest, User $requester, string $note): ApprovalRequest
    {
        $initialStep = $approvalRequest->steps()->where('step_order', 1)->first();

        if ($initialStep && $requester->canApproveStep($initialStep->role)) {
            return $this->approve($approvalRequest->fresh(['steps']), $requester, $note);
        }

        return $approvalRequest->fresh(['steps', 'requester', 'site', 'period']);
    }

    protected function seedSteps(ApprovalRequest $approvalRequest, array $roles): void
    {
        foreach (array_values($roles) as $index => $role) {
            ApprovalStep::query()->create([
                'approval_request_id' => $approvalRequest->id,
                'step_order' => $index + 1,
                'role' => $role,
                'status' => 'pending',
            ]);
        }
    }

    protected function applyApprovedRequest(ApprovalRequest $approvalRequest, User $actor): void
    {
        if ($approvalRequest->request_type === 'closing_period_status') {
            /** @var AccountingPeriod|null $period */
            $period = $approvalRequest->subject;

            if (! $period) {
                return;
            }

            $targetStatus = $approvalRequest->target_status ?? $period->status;
            $period->status = $targetStatus;
            $period->closed_at = in_array($targetStatus, ['closed', 'locked'], true)
                ? now()
                : ($targetStatus === 'reopened' ? null : $period->closed_at);
            $period->locked_at = $targetStatus === 'locked'
                ? now()
                : ($targetStatus === 'reopened' ? null : $period->locked_at);
            $period->save();
        }
    }
}
