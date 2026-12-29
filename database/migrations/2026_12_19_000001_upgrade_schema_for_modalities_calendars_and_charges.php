<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('modalities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('calendars', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('number')->unique();
            $table->string('name', 40);
            $table->string('color_hex', 20)->default('#0f172a');
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('event_type', 30)->index(); // vacaciones | suspension_oficial | suspension_no_oficial | regreso
            $table->date('start_date')->index();
            $table->date('end_date')->index();
            $table->timestamps();
        });

        Schema::table('students', function (Blueprint $table) {
            $table->date('birth_date')->nullable()->after('name');
            $table->foreignId('modality_id')->nullable()->after('placement_sublevel_id')->constrained('modalities')->nullOnDelete();
            $table->foreignId('calendar_id')->nullable()->after('modality_id')->constrained('calendars')->nullOnDelete();
            $table->date('start_date')->nullable()->after('enrolled_at');
        });

        Schema::table('tuition_payments', function (Blueprint $table) {
            $table->dropForeign(['student_id']);
            $table->dropForeign(['billing_period_id']);
            $table->dropUnique(['student_id', 'billing_period_id']);
            $table->foreignId('billing_period_id')->nullable()->change();
            $table->foreign('student_id')->references('id')->on('students')->cascadeOnDelete();
            $table->foreign('billing_period_id')->references('id')->on('billing_periods')->nullOnDelete();

            $table->foreignId('calendar_id')->nullable()->after('billing_period_id')->constrained('calendars')->nullOnDelete();
            $table->unsignedSmallInteger('cycle_number')->default(1)->after('calendar_id');
            $table->boolean('is_renewal')->default(false)->after('cycle_number');
            $table->decimal('pago_hub', 10, 2)->default(0)->after('is_renewal');
            $table->decimal('pago_material', 10, 2)->default(0)->after('pago_hub');
            $table->decimal('pago_base', 10, 2)->default(0)->after('pago_material');
            $table->decimal('pago_inscripcion', 10, 2)->default(0)->after('pago_base');
            $table->decimal('monto_total', 10, 2)->default(0)->after('pago_inscripcion');
            $table->date('period_start')->nullable()->after('status')->index();

            $table->index(['student_id', 'cycle_number']);
            $table->index(['calendar_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('tuition_payments', function (Blueprint $table) {
            $table->dropIndex(['student_id', 'cycle_number']);
            $table->dropIndex(['calendar_id', 'status']);
            $table->dropForeign(['calendar_id']);
            $table->dropColumn([
                'calendar_id',
                'cycle_number',
                'is_renewal',
                'pago_hub',
                'pago_material',
                'pago_base',
                'pago_inscripcion',
                'monto_total',
                'period_start',
            ]);
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['modality_id']);
            $table->dropForeign(['calendar_id']);
            $table->dropColumn(['birth_date', 'modality_id', 'calendar_id', 'start_date']);
        });

        Schema::dropIfExists('calendar_events');
        Schema::dropIfExists('calendars');
        Schema::dropIfExists('modalities');
    }
};
