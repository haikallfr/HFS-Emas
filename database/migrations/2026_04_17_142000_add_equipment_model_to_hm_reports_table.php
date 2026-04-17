<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hm_reports', function (Blueprint $table): void {
            $table->string('equipment_model')->nullable()->after('user_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('hm_reports', function (Blueprint $table): void {
            $table->dropColumn('equipment_model');
        });
    }
};
