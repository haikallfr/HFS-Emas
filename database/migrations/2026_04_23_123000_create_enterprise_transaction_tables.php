<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_operation_headers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('accounting_period_id')->constrained()->cascadeOnDelete();
            $table->date('operation_date');
            $table->string('status')->default('draft');
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['site_id', 'operation_date']);
        });

        Schema::create('daily_production_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_operation_header_id')->constrained()->cascadeOnDelete();
            $table->decimal('production_grams', 18, 4);
            $table->foreignId('gold_price_reference_version_id')->nullable()->constrained('reference_price_versions')->nullOnDelete();
            $table->decimal('gold_price_override', 18, 2)->nullable();
            $table->string('pricing_source')->default('master_default');
            $table->decimal('production_loss_grams', 18, 4)->default(0);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('daily_equipment_usage_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_operation_header_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_header_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_profile_version_id')->nullable()->constrained('equipment_profile_versions')->nullOnDelete();
            $table->decimal('working_hours', 10, 2);
            $table->decimal('downtime_hours', 10, 2)->default(0);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['daily_operation_header_id', 'equipment_header_id'], 'daily_equipment_usage_unique');
        });

        Schema::create('daily_fuel_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_operation_header_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_header_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('fuel_price_reference_version_id')->nullable()->constrained('reference_price_versions')->nullOnDelete();
            $table->decimal('liters_actual', 10, 2)->nullable();
            $table->decimal('liters_default', 10, 2)->nullable();
            $table->decimal('final_liters_used', 10, 2);
            $table->decimal('price_override', 18, 2)->nullable();
            $table->decimal('final_price_used', 18, 2)->nullable();
            $table->string('source_type')->default('master_default');
            $table->string('override_reason')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('daily_expense_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_operation_header_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cost_category_id')->constrained()->cascadeOnDelete();
            $table->string('vendor_label')->nullable();
            $table->decimal('amount', 18, 2);
            $table->string('source_type')->default('actual_input');
            $table->string('override_reason')->nullable();
            $table->string('description');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('maintenance_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_operation_header_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_header_id')->constrained()->cascadeOnDelete();
            $table->string('vendor_label')->nullable();
            $table->decimal('amount_actual', 18, 2)->nullable();
            $table->string('source_type')->default('actual_input');
            $table->text('description');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('sparepart_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_operation_header_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_header_id')->constrained()->cascadeOnDelete();
            $table->string('part_name');
            $table->decimal('quantity', 10, 2)->nullable();
            $table->decimal('amount_actual', 18, 2)->nullable();
            $table->string('vendor_label')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('fuel_stock_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('accounting_period_id')->constrained()->cascadeOnDelete();
            $table->date('transaction_date');
            $table->string('transaction_type');
            $table->decimal('liters', 10, 2);
            $table->decimal('price_per_liter', 18, 2)->nullable();
            $table->string('vendor_label')->nullable();
            $table->string('reference_note')->nullable();
            $table->timestamps();
        });

        Schema::create('gold_sales', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('accounting_period_id')->constrained()->cascadeOnDelete();
            $table->date('sale_date');
            $table->decimal('quantity_grams', 18, 4);
            $table->decimal('price_per_gram', 18, 2);
            $table->decimal('total_amount', 18, 2);
            $table->string('buyer_name')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('production_loss_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('daily_operation_header_id')->constrained()->cascadeOnDelete();
            $table->decimal('loss_grams', 18, 4);
            $table->string('reason')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('monthly_payroll_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('accounting_period_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('draft');
            $table->decimal('total_direct_labor', 18, 2)->default(0);
            $table->decimal('total_overhead_labor', 18, 2)->default(0);
            $table->decimal('total_payroll', 18, 2)->default(0);
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['site_id', 'accounting_period_id']);
        });

        Schema::create('monthly_payroll_lines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('monthly_payroll_run_id')->constrained()->cascadeOnDelete();
            $table->foreignId('position_header_id')->constrained()->cascadeOnDelete();
            $table->foreignId('position_salary_version_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('actual_headcount')->default(1);
            $table->decimal('actual_basic_salary', 18, 2)->default(0);
            $table->decimal('actual_allowance', 18, 2)->default(0);
            $table->decimal('adjustment_amount', 18, 2)->default(0);
            $table->string('labor_class');
            $table->timestamps();
        });

        Schema::create('monthly_overhead_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('accounting_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cost_category_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 18, 2);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('monthly_tax_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('accounting_period_id')->constrained()->cascadeOnDelete();
            $table->string('tax_name');
            $table->decimal('amount', 18, 2);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('monthly_depreciation_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('accounting_period_id')->constrained()->cascadeOnDelete();
            $table->string('asset_label');
            $table->decimal('amount', 18, 2);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('monthly_interest_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('accounting_period_id')->constrained()->cascadeOnDelete();
            $table->string('facility_name');
            $table->decimal('interest_amount', 18, 2);
            $table->decimal('installment_amount', 18, 2)->default(0);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('monthly_bonus_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('accounting_period_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bonus_scheme_header_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('bonus_scheme_version_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('basis_value', 18, 4)->default(0);
            $table->decimal('calculated_bonus', 18, 2)->default(0);
            $table->decimal('adjusted_bonus', 18, 2)->default(0);
            $table->decimal('approved_bonus', 18, 2)->default(0);
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('accounting_period_id')->constrained()->cascadeOnDelete();
            $table->date('adjustment_date');
            $table->string('material_type');
            $table->decimal('quantity_delta', 18, 4)->default(0);
            $table->decimal('amount_delta', 18, 2)->default(0);
            $table->text('reason')->nullable();
            $table->timestamps();
        });

        Schema::create('production_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('accounting_period_id')->constrained()->cascadeOnDelete();
            $table->date('adjustment_date');
            $table->decimal('grams_delta', 18, 4)->default(0);
            $table->text('reason')->nullable();
            $table->timestamps();
        });

        Schema::create('report_snapshots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->foreignId('accounting_period_id')->constrained()->cascadeOnDelete();
            $table->string('report_type');
            $table->json('payload');
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_snapshots');
        Schema::dropIfExists('production_adjustments');
        Schema::dropIfExists('stock_adjustments');
        Schema::dropIfExists('monthly_bonus_entries');
        Schema::dropIfExists('monthly_interest_entries');
        Schema::dropIfExists('monthly_depreciation_entries');
        Schema::dropIfExists('monthly_tax_entries');
        Schema::dropIfExists('monthly_overhead_entries');
        Schema::dropIfExists('monthly_payroll_lines');
        Schema::dropIfExists('monthly_payroll_runs');
        Schema::dropIfExists('production_loss_events');
        Schema::dropIfExists('gold_sales');
        Schema::dropIfExists('fuel_stock_transactions');
        Schema::dropIfExists('sparepart_events');
        Schema::dropIfExists('maintenance_events');
        Schema::dropIfExists('daily_expense_entries');
        Schema::dropIfExists('daily_fuel_entries');
        Schema::dropIfExists('daily_equipment_usage_entries');
        Schema::dropIfExists('daily_production_entries');
        Schema::dropIfExists('daily_operation_headers');
    }
};
