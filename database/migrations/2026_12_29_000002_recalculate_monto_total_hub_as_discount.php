<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('
            UPDATE tuition_payments
            SET monto_total = ROUND(pago_base + pago_material + pago_inscripcion - pago_hub, 2),
                amount = ROUND(pago_base + pago_material + pago_inscripcion - pago_hub, 2)
        ');

        DB::statement('
            UPDATE students s
            SET monthly_fee = GREATEST(0, COALESCE((
                SELECT ROUND(tp.pago_base - tp.pago_hub, 2)
                FROM tuition_payments tp
                WHERE tp.student_id = s.id
                ORDER BY tp.cycle_number DESC, tp.id DESC
                LIMIT 1
            ), s.monthly_fee))
        ');
    }

    public function down(): void
    {
        DB::statement('
            UPDATE tuition_payments
            SET monto_total = ROUND(pago_base + pago_material + pago_inscripcion + pago_hub, 2),
                amount = ROUND(pago_base + pago_material + pago_inscripcion + pago_hub, 2)
        ');
    }
};
