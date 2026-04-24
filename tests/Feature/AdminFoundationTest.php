<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CostCategory;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_foundation_and_phase_hubs(): void
    {
        $user = User::factory()->create([
            'role' => 'super_admin',
        ]);

        $this->actingAs($user)->get(route('admin.foundation.index'))->assertOk();
        $this->actingAs($user)->get(route('admin.operations.index'))->assertOk();
        $this->actingAs($user)->get(route('admin.closing.index'))->assertOk();
        $this->actingAs($user)->get(route('admin.reporting.index'))->assertOk();
        $this->actingAs($user)->get(route('admin.kpi.index'))->assertOk();
    }

    public function test_operator_cannot_view_foundation_and_phase_hubs(): void
    {
        $user = User::factory()->create([
            'role' => 'operator',
        ]);

        $this->actingAs($user)->get(route('admin.foundation.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.operations.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.closing.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.reporting.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.kpi.index'))->assertForbidden();
    }

    public function test_finance_can_delete_unused_foundation_record(): void
    {
        $user = User::factory()->create([
            'role' => 'finance',
        ]);

        $category = CostCategory::query()->create([
            'code' => 'TEST-COST',
            'name' => 'Test Cost',
            'group_name' => 'Testing',
            'pnl_class' => 'opex',
            'cashflow_class' => 'operating',
            'approval_level' => null,
            'note' => null,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->delete(route('admin.foundation.destroy', [
                'resource' => 'cost-category',
                'record' => $category->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('cost_categories', [
            'id' => $category->id,
        ]);
    }

    public function test_finance_cannot_delete_company_that_still_has_site_history(): void
    {
        $user = User::factory()->create([
            'role' => 'finance',
        ]);

        $company = Company::query()->create([
            'code' => 'CMP-TEST',
            'name' => 'Company Test',
            'legal_name' => 'PT Company Test',
            'is_active' => true,
        ]);

        Site::query()->create([
            'company_id' => $company->id,
            'code' => 'SITE-TEST',
            'name' => 'Site Test',
            'location' => 'Makassar',
            'timezone' => 'Asia/Makassar',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->delete(route('admin.foundation.destroy', [
                'resource' => 'company',
                'record' => $company->id,
            ]))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('companies', [
            'id' => $company->id,
        ]);
    }
}
