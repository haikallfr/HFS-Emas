<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['super_admin', 'operator'])->default('operator')->after('email');
            $table->string('device_fingerprint')->nullable()->after('remember_token');
        });

        DB::table('users')->whereNull('role')->update(['role' => 'operator']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['role', 'device_fingerprint']);
        });
    }
};
