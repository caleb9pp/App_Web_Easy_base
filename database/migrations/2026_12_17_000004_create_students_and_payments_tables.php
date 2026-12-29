<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('student_code', 20)->unique();
            $table->string('name', 120)->index();
            $table->string('email', 160)->unique();
            $table->string('phone', 30);
            $table->string('guardian', 120)->default('N/A (Adulto)');
            $table->foreignId('stage_id')->constrained('stages')->restrictOnDelete();
            $table->foreignId('sublevel_id')->constrained('sublevels')->restrictOnDelete();
            $table->foreignId('placement_sublevel_id')->constrained('sublevels')->restrictOnDelete();
            $table->decimal('monthly_fee', 10, 2);
            $table->date('enrolled_at');
            $table->string('status', 20)->default('Activo')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('billing_periods', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('label', 40);
            $table->string('short_label', 16);
            $table->decimal('monthly_goal', 10, 2);
            $table->string('prev_growth_label', 20)->default('+0%');
            $table->unsignedTinyInteger('due_day')->default(5);
            $table->boolean('is_selectable')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('tuition_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('billing_period_id')->constrained('billing_periods')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('status', 20)->default('Pendiente');
            $table->date('due_date');
            $table->date('paid_at')->nullable();
            $table->string('payment_method', 30)->default('Por definir');
            $table->string('receipt_folio', 40)->nullable()->unique();
            $table->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['student_id', 'billing_period_id']);
            $table->index(['billing_period_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tuition_payments');
        Schema::dropIfExists('billing_periods');
        Schema::dropIfExists('students');
    }
};
