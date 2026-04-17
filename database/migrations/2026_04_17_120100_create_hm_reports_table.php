<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hm_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('hm_input', 8, 2);
            $table->string('photo_path');
            $table->string('photo_hash', 32)->index();
            $table->string('device_fingerprint')->index();
            $table->timestamp('time_opened');
            $table->timestamp('time_submitted')->index();
            $table->unsignedTinyInteger('fraud_score')->default(0);
            $table->jsonb('fraud_flags')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'time_submitted']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hm_reports');
    }
};
