<?php

namespace Tests\Feature;

use App\Models\AccountingPeriod;
use App\Models\ApprovalRequest;
use App\Models\ApprovalStep;
use App\Models\EquipmentHeader;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\EnterpriseHealthyDatasetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ApprovalAndExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_can_view_executive_dashboard_and_approval_inbox(): void
    {
        $this->seed(EnterpriseHealthyDatasetSeeder::class);

        $user = User::query()->where('email', 'finance@local.test')->firstOrFail();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/ExecutiveDashboard'));

        $this->actingAs($user)
            ->get(route('admin.approvals.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Approvals'));
    }

    public function test_site_admin_override_creates_operation_approval_request(): void
    {
        $this->seed(EnterpriseHealthyDatasetSeeder::class);

        $user = User::query()->where('email', 'siteadmin@local.test')->firstOrFail();
        $site = Site::query()->firstOrFail();
        $period = AccountingPeriod::query()->where('site_id', $site->id)->firstOrFail();
        $equipment = EquipmentHeader::query()->firstOrFail();

        $this->actingAs($user)->post(route('admin.operations.equipment.store'), [
            'site_id' => $site->id,
            'operation_date' => $period->start_date->toDateString(),
            'equipment_header_id' => $equipment->id,
            'working_hours' => 8,
            'downtime_hours' => 0.5,
            'liters_actual' => 129,
            'price_override' => 15250,
            'override_reason' => 'Harga kontrak vendor site',
            'note' => 'Override untuk pengujian approval.',
        ])->assertRedirect();

        $approval = ApprovalRequest::query()
            ->where('request_type', 'operation_override')
            ->where('requested_by', $user->id)
            ->first();

        $this->assertNotNull($approval);
        $this->assertDatabaseHas(ApprovalStep::class, [
            'approval_request_id' => $approval?->id,
            'step_order' => 1,
            'role' => 'supervisor',
        ]);
        $this->assertDatabaseHas(ApprovalStep::class, [
            'approval_request_id' => $approval?->id,
            'step_order' => 2,
            'role' => 'finance',
        ]);
    }

    public function test_finance_lock_request_creates_multistep_approval(): void
    {
        $this->seed(EnterpriseHealthyDatasetSeeder::class);

        $user = User::query()->where('email', 'finance@local.test')->firstOrFail();
        $site = Site::query()->firstOrFail();
        $period = AccountingPeriod::query()->where('site_id', $site->id)->firstOrFail();

        $this->actingAs($user)->post(route('admin.closing.period-status.update'), [
            'site_id' => $site->id,
            'accounting_period_id' => $period->id,
            'status' => 'locked',
        ])->assertRedirect();

        $approval = ApprovalRequest::query()
            ->where('request_type', 'closing_period_status')
            ->where('target_status', 'locked')
            ->where('requested_by', $user->id)
            ->first();

        $this->assertNotNull($approval);
        $this->assertSame('in_review', $approval?->status);
        $this->assertSame('draft', $period->fresh()->status);
        $this->assertDatabaseHas(ApprovalStep::class, [
            'approval_request_id' => $approval?->id,
            'step_order' => 1,
            'role' => 'finance',
            'status' => 'approved',
        ]);
        $this->assertDatabaseHas(ApprovalStep::class, [
            'approval_request_id' => $approval?->id,
            'step_order' => 2,
            'role' => 'director',
            'status' => 'pending',
        ]);
    }

    public function test_reporting_exports_are_downloadable(): void
    {
        $this->seed(EnterpriseHealthyDatasetSeeder::class);

        $user = User::query()->where('email', 'haikal@local.test')->firstOrFail();
        $site = Site::query()->firstOrFail();
        $period = AccountingPeriod::query()->where('site_id', $site->id)->firstOrFail();

        $this->actingAs($user)
            ->get(route('admin.reporting.export.pdf', [
                'site_id' => $site->id,
                'period_id' => $period->id,
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)
            ->get(route('admin.reporting.export.excel', [
                'site_id' => $site->id,
                'period_id' => $period->id,
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }
}
