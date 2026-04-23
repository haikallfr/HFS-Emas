<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('legal_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('sites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('location')->nullable();
            $table->string('timezone')->default('Asia/Makassar');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('accounting_periods', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('period_year');
            $table->unsignedTinyInteger('period_month');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status')->default('draft');
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();

            $table->unique(['site_id', 'period_year', 'period_month']);
        });

        Schema::create('reference_price_headers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('price_type');
            $table->string('unit')->default('IDR');
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('reference_price_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('reference_price_header_id')->constrained()->cascadeOnDelete();
            $table->decimal('price', 18, 2);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_current')->default(true);
            $table->string('change_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['reference_price_header_id', 'effective_from'], 'reference_price_versions_unique_effective_from');
        });

        Schema::create('position_headers', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('job_type')->nullable();
            $table->string('labor_class')->default('direct');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('position_salary_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('position_header_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('default_headcount')->default(1);
            $table->decimal('basic_salary', 18, 2);
            $table->decimal('allowance', 18, 2)->default(0);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_current')->default(true);
            $table->string('change_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['position_header_id', 'effective_from'], 'position_salary_versions_unique_effective_from');
        });

        Schema::create('equipment_headers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('equipment_type');
            $table->string('category');
            $table->string('capacity')->nullable();
            $table->string('ownership_status')->default('owned');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('equipment_profile_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('equipment_header_id')->constrained()->cascadeOnDelete();
            $table->decimal('fuel_liters_per_hour', 10, 2);
            $table->decimal('standard_hours_per_day', 10, 2);
            $table->decimal('maintenance_standard_amount', 18, 2)->default(0);
            $table->string('maintenance_standard_basis')->default('per_day');
            $table->decimal('sparepart_standard_amount', 18, 2)->default(0);
            $table->string('sparepart_standard_basis')->default('per_day');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_current')->default(true);
            $table->string('change_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['equipment_header_id', 'effective_from'], 'equipment_profile_versions_unique_effective_from');
        });

        Schema::create('cost_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('group_name');
            $table->string('pnl_class');
            $table->string('cashflow_class');
            $table->string('approval_level')->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bonus_scheme_headers', function (Blueprint $table): void {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('basis_type');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bonus_scheme_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('bonus_scheme_header_id')->constrained()->cascadeOnDelete();
            $table->decimal('default_percentage', 10, 2)->default(0);
            $table->decimal('minimum_target', 18, 4)->default(0);
            $table->json('distribution')->nullable();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_current')->default(true);
            $table->string('change_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['bonus_scheme_header_id', 'effective_from'], 'bonus_scheme_versions_unique_effective_from');
        });

        Schema::create('target_parameter_headers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('metric_key');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('target_parameter_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('target_parameter_header_id')->constrained()->cascadeOnDelete();
            $table->decimal('target_value', 18, 4);
            $table->string('target_band')->default('minimum');
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_current')->default(true);
            $table->string('change_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['target_parameter_header_id', 'effective_from'], 'target_parameter_versions_unique_effective_from');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('target_parameter_versions');
        Schema::dropIfExists('target_parameter_headers');
        Schema::dropIfExists('bonus_scheme_versions');
        Schema::dropIfExists('bonus_scheme_headers');
        Schema::dropIfExists('cost_categories');
        Schema::dropIfExists('equipment_profile_versions');
        Schema::dropIfExists('equipment_headers');
        Schema::dropIfExists('position_salary_versions');
        Schema::dropIfExists('position_headers');
        Schema::dropIfExists('reference_price_versions');
        Schema::dropIfExists('reference_price_headers');
        Schema::dropIfExists('accounting_periods');
        Schema::dropIfExists('sites');
        Schema::dropIfExists('companies');
    }
};
