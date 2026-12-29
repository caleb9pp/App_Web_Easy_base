<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sucursales', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('slug', 120)->unique();
            $table->string('telefono', 40)->nullable();
            $table->string('email', 160)->nullable();
            $table->string('direccion', 255)->nullable();
            $table->string('estado', 20)->default('Activa')->index();
            $table->timestamps();
        });

        // Create default sucursal to backfill existing rows cleanly
        $defaultSucursalId = DB::table('sucursales')->insertGetId([
            'nombre' => 'EasyBase Matriz',
            'slug' => 'matriz',
            'telefono' => '557415570',
            'email' => 'caleb9pp@gmail.com',
            'direccion' => 'Plantel Principal',
            'estado' => 'Activa',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Ensure super_admin role exists
        $superAdminRoleId = DB::table('roles')->where('slug', 'super_admin')->value('id');
        if (! $superAdminRoleId) {
            $superAdminRoleId = DB::table('roles')->insertGetId([
                'slug' => 'super_admin',
                'name' => 'Super Administrador',
                'description' => 'Gestiona todas las sucursales y sus cuentas administradoras.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 1. users.sucursal_id (nullable for super_admin)
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('sucursal_id')->nullable()->after('id')->constrained('sucursales')->nullOnDelete();
        });

        DB::table('users')
            ->where('role_id', '!=', $superAdminRoleId)
            ->update(['sucursal_id' => $defaultSucursalId]);

        // 2. modalities.sucursal_id + composite unique(sucursal_id, name)
        Schema::table('modalities', function (Blueprint $table) {
            $table->foreignId('sucursal_id')->nullable()->after('id')->constrained('sucursales')->cascadeOnDelete();
        });
        DB::table('modalities')->whereNull('sucursal_id')->update(['sucursal_id' => $defaultSucursalId]);
        Schema::table('modalities', function (Blueprint $table) {
            $table->dropUnique('modalities_name_unique');
            $table->unique(['sucursal_id', 'name'], 'modalities_sucursal_name_unique');
        });

        // 3. students.sucursal_id + composite uniques
        Schema::table('students', function (Blueprint $table) {
            $table->foreignId('sucursal_id')->nullable()->after('id')->constrained('sucursales')->cascadeOnDelete();
        });
        DB::table('students')->whereNull('sucursal_id')->update(['sucursal_id' => $defaultSucursalId]);
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique('students_student_code_unique');
            $table->dropUnique('students_email_unique');
            $table->unique(['sucursal_id', 'student_code'], 'students_sucursal_code_unique');
            $table->unique(['sucursal_id', 'email'], 'students_sucursal_email_unique');
        });

        // 4. tuition_payments.sucursal_id + composite unique(sucursal_id, receipt_folio)
        Schema::table('tuition_payments', function (Blueprint $table) {
            $table->foreignId('sucursal_id')->nullable()->after('id')->constrained('sucursales')->cascadeOnDelete();
        });
        DB::table('tuition_payments')->whereNull('sucursal_id')->update(['sucursal_id' => $defaultSucursalId]);
        Schema::table('tuition_payments', function (Blueprint $table) {
            $table->dropUnique('tuition_payments_receipt_folio_unique');
            $table->unique(['sucursal_id', 'receipt_folio'], 'payments_sucursal_folio_unique');
        });

        // 5. school_settings.sucursal_id (1 settings row per sucursal)
        Schema::table('school_settings', function (Blueprint $table) {
            $table->foreignId('sucursal_id')->nullable()->after('id')->constrained('sucursales')->cascadeOnDelete();
        });
        DB::table('school_settings')->whereNull('sucursal_id')->update(['sucursal_id' => $defaultSucursalId]);
        Schema::table('school_settings', function (Blueprint $table) {
            $table->unique('sucursal_id', 'school_settings_sucursal_unique');
        });

        // 6. school_notifications.sucursal_id (nullable for global/super_admin notifications)
        Schema::table('school_notifications', function (Blueprint $table) {
            $table->foreignId('sucursal_id')->nullable()->after('id')->constrained('sucursales')->cascadeOnDelete();
        });
        DB::table('school_notifications')
            ->whereNull('sucursal_id')
            ->where('title', 'not like', 'Solicitud de demo:%')
            ->update(['sucursal_id' => $defaultSucursalId]);
    }

    public function down(): void
    {
        Schema::table('school_notifications', function (Blueprint $table) {
            $table->dropForeign(['sucursal_id']);
            $table->dropColumn('sucursal_id');
        });

        Schema::table('school_settings', function (Blueprint $table) {
            $table->dropUnique('school_settings_sucursal_unique');
            $table->dropForeign(['sucursal_id']);
            $table->dropColumn('sucursal_id');
        });

        Schema::table('tuition_payments', function (Blueprint $table) {
            $table->dropUnique('payments_sucursal_folio_unique');
            $table->dropForeign(['sucursal_id']);
            $table->dropColumn('sucursal_id');
            $table->unique('receipt_folio');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique('students_sucursal_code_unique');
            $table->dropUnique('students_sucursal_email_unique');
            $table->dropForeign(['sucursal_id']);
            $table->dropColumn('sucursal_id');
            $table->unique('student_code');
            $table->unique('email');
        });

        Schema::table('modalities', function (Blueprint $table) {
            $table->dropUnique('modalities_sucursal_name_unique');
            $table->dropForeign(['sucursal_id']);
            $table->dropColumn('sucursal_id');
            $table->unique('name');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['sucursal_id']);
            $table->dropColumn('sucursal_id');
        });

        Schema::dropIfExists('sucursales');
    }
};
