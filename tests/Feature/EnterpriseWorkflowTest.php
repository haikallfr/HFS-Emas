<?php

namespace Tests\Feature;

use App\Models\AccountingPeriod;
use App\Models\BonusSchemeHeader;
use App\Models\CostCategory;
use App\Models\DailyExpenseEntry;
use App\Models\DailyFuelEntry;
use App\Models\DailyOperationHeader;
use App\Models\DailyProductionEntry;
use App\Models\EquipmentHeader;
use App\Models\MonthlyOverheadEntry;
use App\Models\MonthlyPayrollLine;
use App\Models\MonthlyTaxEntry;
use App\Models\PositionHeader;
use App\Models\Site;
use App\Models\User;
use Database\Seeders\EnterpriseHealthyDatasetSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EnterpriseWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_store_daily_operation_flow(): void
    {
        $this->seed(EnterpriseHealthyDatasetSeeder::class);

        $user = User::query()->where('email', 'haikal@local.test')->firstOrFail();
        $site = Site::query()->firstOrFail();
        $period = AccountingPeriod::query()->where('site_id', $site->id)->firstOrFail();
        $equipment = EquipmentHeader::query()->firstOrFail();
        $expenseCategory = CostCategory::query()->where('code', 'LOGISTIK')->firstOrFail();

        $this->actingAs($user)->post(route('admin.operations.production.store'), [
            'site_id' => $site->id,
            'operation_date' => $period->start_date->toDateString(),
            'production_grams' => 12.5,
            'production_loss_grams' => 0.2,
            'gold_price_override' => null,
            'note' => 'Produksi shift pagi.',
        ])->assertRedirect();

        $this->actingAs($user)->post(route('admin.operations.equipment.store'), [
            'site_id' => $site->id,
            'operation_date' => $period->start_date->toDateString(),
            'equipment_header_id' => $equipment->id,
            'working_hours' => 8,
            'downtime_hours' => 1,
            'liters_actual' => null,
            'price_override' => null,
            'override_reason' => null,
            'note' => 'Operasional normal.',
        ])->assertRedirect();

        $this->actingAs($user)->post(route('admin.operations.expenses.store'), [
            'site_id' => $site->id,
            'operation_date' => $period->start_date->toDateString(),
            'cost_category_id' => $expenseCategory->id,
            'amount' => 1250000,
            'vendor_label' => 'Vendor Logistik',
            'description' => 'Biaya logistik harian',
            'note' => null,
        ])->assertRedirect();

        $header = DailyOperationHeader::query()->where('site_id', $site->id)->first();

        $this->assertNotNull($header);
        $this->assertDatabaseHas(DailyProductionEntry::class, [
            'daily_operation_header_id' => $header?->id,
        ]);
        $this->assertDatabaseHas(DailyFuelEntry::class, [
            'daily_operation_header_id' => $header?->id,
            'equipment_header_id' => $equipment->id,
        ]);
        $this->assertDatabaseHas(DailyExpenseEntry::class, [
            'daily_operation_header_id' => $header?->id,
            'cost_category_id' => $expenseCategory->id,
        ]);
    }

    public function test_reporting_reads_daily_and_closing_data(): void
    {
        $this->seed(EnterpriseHealthyDatasetSeeder::class);

        $user = User::query()->where('email', 'haikal@local.test')->firstOrFail();
        $site = Site::query()->firstOrFail();
        $period = AccountingPeriod::query()->where('site_id', $site->id)->firstOrFail();
        $equipment = EquipmentHeader::query()->firstOrFail();
        $position = PositionHeader::query()->where('code', 'OPERATOR')->firstOrFail();
        $overheadCategory = CostCategory::query()->where('code', 'CAMP')->firstOrFail();
        $bonusScheme = BonusSchemeHeader::query()->firstOrFail();

        $this->actingAs($user)->post(route('admin.operations.production.store'), [
            'site_id' => $site->id,
            'operation_date' => $period->start_date->toDateString(),
            'production_grams' => 20,
            'production_loss_grams' => 0,
            'gold_price_override' => 1550000,
            'note' => null,
        ]);

        $this->actingAs($user)->post(route('admin.operations.equipment.store'), [
            'site_id' => $site->id,
            'operation_date' => $period->start_date->toDateString(),
            'equipment_header_id' => $equipment->id,
            'working_hours' => 8,
            'downtime_hours' => 0.5,
            'liters_actual' => 130,
            'price_override' => 15000,
            'override_reason' => 'Harga kontrak vendor BBM',
            'note' => null,
        ]);

        $this->actingAs($user)->post(route('admin.closing.payroll-lines.store'), [
            'site_id' => $site->id,
            'accounting_period_id' => $period->id,
            'position_header_id' => $position->id,
            'actual_headcount' => 2,
            'actual_basic_salary' => 5500000,
            'actual_allowance' => 500000,
            'adjustment_amount' => 0,
        ]);

        $this->actingAs($user)->post(route('admin.closing.overheads.store'), [
            'site_id' => $site->id,
            'accounting_period_id' => $period->id,
            'cost_category_id' => $overheadCategory->id,
            'amount' => 7500000,
            'note' => 'Biaya camp bulanan',
        ]);

        $this->actingAs($user)->post(route('admin.closing.taxes.store'), [
            'site_id' => $site->id,
            'accounting_period_id' => $period->id,
            'tax_name' => 'PPh Badan',
            'amount' => 1000000,
            'note' => null,
        ]);

        $this->actingAs($user)->post(route('admin.closing.bonuses.store'), [
            'site_id' => $site->id,
            'accounting_period_id' => $period->id,
            'bonus_scheme_header_id' => $bonusScheme->id,
            'basis_value' => 600,
            'adjusted_bonus' => 0,
            'approved_bonus' => 250000,
            'note' => null,
        ]);

        $this->assertDatabaseHas(MonthlyPayrollLine::class, [
            'position_header_id' => $position->id,
        ]);
        $this->assertDatabaseHas(MonthlyOverheadEntry::class, [
            'cost_category_id' => $overheadCategory->id,
        ]);
        $this->assertDatabaseHas(MonthlyTaxEntry::class, [
            'tax_name' => 'PPh Badan',
        ]);

        $this->actingAs($user)
            ->get(route('admin.reporting.index', [
                'site_id' => $site->id,
                'period_id' => $period->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ReportingHub')
                ->where('summary.production_grams', 20)
                ->where('summary.revenue', 31000000)
            );
    }
}
