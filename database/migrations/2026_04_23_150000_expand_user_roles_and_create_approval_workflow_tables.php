<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::disableForeignKeyConstraints();

            Schema::create('users_new_roles', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->string('role', 50)->default('operator');
                $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
                $table->rememberToken();
                $table->string('device_fingerprint')->nullable();
                $table->string('equipment_model')->nullable();
                $table->timestamps();
            });

            DB::statement('
                INSERT INTO users_new_roles (
                    id, name, email, email_verified_at, password, role, remember_token,
                    device_fingerprint, equipment_model, created_at, updated_at
                )
                SELECT
                    id, name, email, email_verified_at, password, role, remember_token,
                    device_fingerprint, equipment_model, created_at, updated_at
                FROM users
            ');

            Schema::drop('users');
            Schema::rename('users_new_roles', 'users');
            Schema::enableForeignKeyConstraints();
        } else {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('role', 50)->default('operator')->change();
                $table->foreignId('site_id')->nullable()->after('role')->constrained()->nullOnDelete();
            });
        }

        Schema::create('approval_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('request_type');
            $table->string('request_code')->unique();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('accounting_period_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('subject');
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('pending');
            $table->unsignedSmallInteger('current_step_order')->default(1);
            $table->string('target_status')->nullable();
            $table->string('summary');
            $table->text('detail')->nullable();
            $table->json('payload')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('approval_steps', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('approval_request_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('step_order');
            $table->string('role');
            $table->string('status')->default('pending');
            $table->foreignId('acted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acted_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['approval_request_id', 'step_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_steps');
        Schema::dropIfExists('approval_requests');

        if (DB::getDriverName() === 'sqlite') {
            Schema::disableForeignKeyConstraints();

            Schema::create('users_without_sites', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->string('role')->default('operator');
                $table->rememberToken();
                $table->string('device_fingerprint')->nullable();
                $table->string('equipment_model')->nullable();
                $table->timestamps();
            });

            DB::statement('
                INSERT INTO users_without_sites (
                    id, name, email, email_verified_at, password, role, remember_token,
                    device_fingerprint, equipment_model, created_at, updated_at
                )
                SELECT
                    id, name, email, email_verified_at, password, role, remember_token,
                    device_fingerprint, equipment_model, created_at, updated_at
                FROM users
            ');

            Schema::drop('users');
            Schema::rename('users_without_sites', 'users');
            Schema::enableForeignKeyConstraints();
        } else {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropConstrainedForeignId('site_id');
                $table->enum('role', ['super_admin', 'operator'])->default('operator')->change();
            });
        }
    }
};
