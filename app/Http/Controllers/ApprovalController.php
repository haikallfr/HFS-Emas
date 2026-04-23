<?php

namespace App\Http\Controllers;

use App\Models\ApprovalRequest;
use App\Models\ApprovalStep;
use App\Models\AuditLog;
use App\Models\Site;
use App\Services\ApprovalWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalController extends Controller
{
    public function __construct(
        protected ApprovalWorkflowService $approvalWorkflow,
    ) {
    }

    public function index(Request $request): Response
    {
        $filters = [
            'status' => $request->string('status')->toString() ?: 'open',
            'request_type' => $request->string('request_type')->toString(),
            'site_id' => $request->string('site_id')->toString(),
        ];

        $query = ApprovalRequest::query()
            ->with([
                'requester:id,name,email,role',
                'resolver:id,name,email,role',
                'site:id,name,code',
                'period:id,name,status',
                'steps.actor:id,name,email,role',
            ])
            ->when($filters['status'] === 'open', fn ($builder) => $builder->whereIn('status', ['pending', 'in_review']))
            ->when($filters['status'] === 'approved', fn ($builder) => $builder->where('status', 'approved'))
            ->when($filters['status'] === 'rejected', fn ($builder) => $builder->where('status', 'rejected'))
            ->when($filters['request_type'] !== '', fn ($builder) => $builder->where('request_type', $filters['request_type']))
            ->when($filters['site_id'] !== '', fn ($builder) => $builder->where('site_id', $filters['site_id']))
            ->latest('id');

        $approvals = $query->get();

        $user = $request->user();

        return Inertia::render('Admin/Approvals', [
            'filters' => $filters,
            'summary' => [
                'open' => ApprovalRequest::query()->whereIn('status', ['pending', 'in_review'])->count(),
                'actionable' => $approvals
                    ->filter(function (ApprovalRequest $approval) use ($user): bool {
                        $currentStep = $approval->steps->firstWhere('step_order', $approval->current_step_order);

                        return $currentStep instanceof ApprovalStep
                            && in_array($approval->status, ['pending', 'in_review'], true)
                            && $user?->canApproveStep($currentStep->role);
                    })
                    ->count(),
                'approved' => ApprovalRequest::query()->where('status', 'approved')->count(),
                'rejected' => ApprovalRequest::query()->where('status', 'rejected')->count(),
            ],
            'sites' => Site::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'code']),
            'approvals' => $approvals->map(function (ApprovalRequest $approval) use ($user): array {
                $currentStep = $approval->steps->firstWhere('step_order', $approval->current_step_order);

                return [
                    'id' => $approval->id,
                    'request_code' => $approval->request_code,
                    'request_type' => $approval->request_type,
                    'status' => $approval->status,
                    'summary' => $approval->summary,
                    'detail' => $approval->detail,
                    'target_status' => $approval->target_status,
                    'requested_at' => $approval->created_at?->toIso8601String(),
                    'resolved_at' => $approval->resolved_at?->toIso8601String(),
                    'site' => $approval->site ? [
                        'id' => $approval->site->id,
                        'name' => $approval->site->name,
                        'code' => $approval->site->code,
                    ] : null,
                    'period' => $approval->period ? [
                        'id' => $approval->period->id,
                        'name' => $approval->period->name,
                        'status' => $approval->period->status,
                    ] : null,
                    'requester' => $approval->requester ? [
                        'name' => $approval->requester->name,
                        'email' => $approval->requester->email,
                        'role' => $approval->requester->role,
                    ] : null,
                    'resolver' => $approval->resolver ? [
                        'name' => $approval->resolver->name,
                        'email' => $approval->resolver->email,
                        'role' => $approval->resolver->role,
                    ] : null,
                    'payload' => $approval->payload ?? [],
                    'current_step' => $currentStep ? [
                        'step_order' => $currentStep->step_order,
                        'role' => $currentStep->role,
                        'status' => $currentStep->status,
                    ] : null,
                    'can_act' => $currentStep
                        ? in_array($approval->status, ['pending', 'in_review'], true) && $user?->canApproveStep($currentStep->role)
                        : false,
                    'steps' => $approval->steps->map(fn (ApprovalStep $step): array => [
                        'step_order' => $step->step_order,
                        'role' => $step->role,
                        'status' => $step->status,
                        'acted_at' => $step->acted_at?->toIso8601String(),
                        'note' => $step->note,
                        'actor_name' => $step->actor?->name,
                    ])->values(),
                ];
            })->values(),
        ]);
    }

    public function approve(Request $request, ApprovalRequest $approvalRequest): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $approvalRequest = $this->approvalWorkflow->approve($approvalRequest->load('steps'), $request->user(), $validated['note'] ?? null);

        AuditLog::record(
            action: 'approval.approved',
            description: 'Approval request disetujui.',
            user: $request->user(),
            request: $request,
            subject: $approvalRequest,
            metadata: [
                'request_code' => $approvalRequest->request_code,
                'request_type' => $approvalRequest->request_type,
                'note' => $validated['note'] ?? null,
            ],
        );

        return back()->with('status', 'Approval berhasil disetujui.');
    }

    public function reject(Request $request, ApprovalRequest $approvalRequest): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $approvalRequest = $this->approvalWorkflow->reject($approvalRequest->load('steps'), $request->user(), $validated['note'] ?? null);

        AuditLog::record(
            action: 'approval.rejected',
            description: 'Approval request ditolak.',
            user: $request->user(),
            request: $request,
            subject: $approvalRequest,
            metadata: [
                'request_code' => $approvalRequest->request_code,
                'request_type' => $approvalRequest->request_type,
                'note' => $validated['note'] ?? null,
            ],
        );

        return back()->with('status', 'Approval berhasil ditolak.');
    }
}
