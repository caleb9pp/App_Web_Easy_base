<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('detail', 255);
            $table->string('route', 80)->default('inicio');
            $table->boolean('is_read')->default(false)->index();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();
        });

        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->string('school_name', 120);
            $table->string('contact_email', 160);
            $table->string('contact_phone', 40);
            $table->string('cutoff_day', 60);
            $table->string('late_fee_policy', 120);
            $table->string('receipt_prefix', 20)->default('EB-2026-');
            $table->string('plan_name', 80)->default('Escuela Consolidada');
            $table->string('migration_status', 120);
            $table->string('training_progress', 120);
            $table->unsignedInteger('next_folio_number')->default(1214);
            $table->timestamps();
        });

        Schema::create('contact_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('school_name', 140);
            $table->string('email', 160);
            $table->string('phone', 40);
            $table->string('students_range', 40);
            $table->text('message');
            $table->string('status', 20)->default('Nuevo')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_requests');
        Schema::dropIfExists('school_settings');
        Schema::dropIfExists('school_notifications');
    }
};
