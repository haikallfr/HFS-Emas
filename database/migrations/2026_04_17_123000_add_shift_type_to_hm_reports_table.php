<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hm_reports', function (Blueprint $table): void {
            $table->enum('shift_type', ['open_shift', 'closing_shift'])
                ->default('open_shift')
                ->after('time_submitted');
        });

        DB::table('hm_reports')->whereNull('shift_type')->update(['shift_type' => 'open_shift']);
    }

    public function down(): void
    {
        Schema::table('hm_reports', function (Blueprint $table): void {
            $table->dropColumn('shift_type');
        });
    }
};
