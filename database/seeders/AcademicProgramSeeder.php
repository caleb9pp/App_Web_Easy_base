<?php

namespace Database\Seeders;

use App\Models\ProgramBlock;
use App\Models\Stage;
use App\Models\Sublevel;
use Illuminate\Database\Seeder;

class AcademicProgramSeeder extends Seeder
{
    public function run(): void
    {
        $blocks = [
            [
                'code' => 'central',
                'name' => 'Bloque central',
                'duration_label' => '8 meses',
                'badge_label' => 'Meses 1 – 8',
                'goal' => 'Aquí empiezas a hablar en inglés.',
                'includes_text' => 'Bloque de fundamentos conversacionales (BFC) + Bloque Intermedio',
                'sort_order' => 1,
            ],
            [
                'code' => 'desarrollo',
                'name' => 'Bloque de desarrollo y habilidades',
                'duration_label' => '8 meses (+8)',
                'badge_label' => 'Meses 9 – 16',
                'goal' => 'Aquí desarrollas tus habilidades.',
                'includes_text' => 'Bloque Avanzado + Bloque Conversación y Perfeccionamiento',
                'sort_order' => 2,
            ],
            [
                'code' => 'certificaciones',
                'name' => 'Bloque de Certificaciones',
                'duration_label' => '8 meses (+8 = 24 meses)',
                'badge_label' => 'Meses 17 – 24 · Meta',
                'goal' => 'Esta es la meta de aprender inglés. Aquí te especializas y certificas.',
                'includes_text' => 'Bloque Conversación + Bloque TOEFL (Perfeccionamiento)',
                'sort_order' => 3,
            ],
        ];

        $blockMap = [];
        foreach ($blocks as $item) {
            $blockMap[$item['code']] = ProgramBlock::updateOrCreate(['code' => $item['code']], $item);
        }

        $stages = [
            [
                'block' => 'central',
                'code' => 'BASICO',
                'short_label' => 'Básico',
                'name' => 'Básico (B1 – B4)',
                'duration_label' => '4 meses',
                'description' => 'Bloque de fundamentos conversacionales (BFC): estructuras esenciales, vocabulario práctico y primeras conversaciones reales.',
                'monthly_fee' => 1450.00,
                'sort_order' => 1,
                'sublevels' => ['B1', 'B2', 'B3', 'B4'],
            ],
            [
                'block' => 'central',
                'code' => 'INTERMEDIO',
                'short_label' => 'Intermedio',
                'name' => 'Intermedio (I1 – I4)',
                'duration_label' => '4 meses',
                'description' => 'Consolidación de fluidez cotidiana, tiempos compuestos y comprensión auditiva activa para consolidar el Bloque central.',
                'monthly_fee' => 1550.00,
                'sort_order' => 2,
                'sublevels' => ['I1', 'I2', 'I3', 'I4'],
            ],
            [
                'block' => 'desarrollo',
                'code' => 'AVANZADO',
                'short_label' => 'Avanzado',
                'name' => 'Avanzado (A1 – A4)',
                'duration_label' => '4 meses',
                'description' => 'Argumentación sólida, lectura analítica, redacción profesional y precisión gramatical en situaciones complejas.',
                'monthly_fee' => 1700.00,
                'sort_order' => 3,
                'sublevels' => ['A1', 'A2', 'A3', 'A4'],
            ],
            [
                'block' => 'desarrollo',
                'code' => 'CONVERSACION',
                'short_label' => 'Conversación',
                'name' => 'Conversación (P1 – P4)',
                'duration_label' => '4 meses',
                'description' => 'Práctica oral intensiva, pronunciación natural, debates y dominio comunicativo antes de la etapa de certificación.',
                'monthly_fee' => 1800.00,
                'sort_order' => 4,
                'sublevels' => ['P1', 'P2', 'P3', 'P4'],
            ],
            [
                'block' => 'certificaciones',
                'code' => 'CERTIFICACION',
                'short_label' => 'TOEFL',
                'name' => 'Perfeccionamiento / TOEFL',
                'duration_label' => '8 meses · Meta 24m',
                'description' => 'Especialización final y preparación integral para certificación TOEFL, perfeccionamiento académico y dominio ejecutivo.',
                'monthly_fee' => 1950.00,
                'sort_order' => 5,
                'sublevels' => ['TOEFL'],
            ],
        ];

        $subOrder = 1;
        foreach ($stages as $item) {
            $sublevels = $item['sublevels'];
            $blockCode = $item['block'];
            unset($item['sublevels'], $item['block']);

            $stage = Stage::updateOrCreate(
                ['code' => $item['code']],
                array_merge($item, ['program_block_id' => $blockMap[$blockCode]->id])
            );

            foreach ($sublevels as $subCode) {
                Sublevel::updateOrCreate(
                    ['code' => $subCode],
                    [
                        'stage_id' => $stage->id,
                        'label' => $subCode === 'TOEFL' ? 'Perfeccionamiento / TOEFL' : "Nivel {$subCode}",
                        'sort_order' => $subOrder++,
                    ]
                );
            }
        }
    }
}
