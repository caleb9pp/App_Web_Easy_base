<?php

namespace Database\Seeders;

use App\Models\Calendar;
use App\Models\CalendarEvent;
use Illuminate\Database\Seeder;

class CalendarSeeder extends Seeder
{
    public function run(): void
    {
        $calendars = [
            ['number' => 1, 'name' => 'Calendario 1', 'color_hex' => '#ec4899', 'description' => 'Ciclo de ingreso y renovación cada 4 semanas hábiles (Semana 1).'],
            ['number' => 2, 'name' => 'Calendario 2', 'color_hex' => '#8b5cf6', 'description' => 'Ciclo de ingreso y renovación cada 4 semanas hábiles (Semana 2).'],
            ['number' => 3, 'name' => 'Calendario 3', 'color_hex' => '#f97316', 'description' => 'Ciclo de ingreso y renovación cada 4 semanas hábiles (Semana 3).'],
            ['number' => 4, 'name' => 'Calendario 4', 'color_hex' => '#0ea5e9', 'description' => 'Ciclo de ingreso y renovación cada 4 semanas hábiles (Semana 4).'],
        ];

        foreach ($calendars as $item) {
            Calendar::updateOrCreate(['number' => $item['number']], $item);
        }

        $events = [
            ['title' => 'Periodo vacacional de invierno 2026-2027', 'event_type' => 'vacaciones', 'start_date' => '2026-12-21', 'end_date' => '2027-01-02'],
            ['title' => 'Periodo vacacional Semana Santa 2027', 'event_type' => 'vacaciones', 'start_date' => '2027-03-22', 'end_date' => '2027-03-27'],
            ['title' => 'Periodo vacacional diciembre 2027 (Semana 1)', 'event_type' => 'vacaciones', 'start_date' => '2027-12-20', 'end_date' => '2027-12-25'],
            ['title' => 'Periodo vacacional diciembre 2027 (Semana 2)', 'event_type' => 'vacaciones', 'start_date' => '2027-12-27', 'end_date' => '2027-12-31'],

            ['title' => 'Regreso a clases 2027', 'event_type' => 'regreso', 'start_date' => '2027-01-04', 'end_date' => '2027-01-09'],

            ['title' => 'Día de la Constitución (Suspensión oficial)', 'event_type' => 'suspension_oficial', 'start_date' => '2027-02-01', 'end_date' => '2027-02-01'],
            ['title' => 'Natalicio de Benito Juárez (Suspensión oficial)', 'event_type' => 'suspension_oficial', 'start_date' => '2027-03-15', 'end_date' => '2027-03-15'],
            ['title' => 'Día del Trabajo (Suspensión oficial)', 'event_type' => 'suspension_oficial', 'start_date' => '2027-05-01', 'end_date' => '2027-05-01'],
            ['title' => 'Día de la Independencia (Suspensión oficial)', 'event_type' => 'suspension_oficial', 'start_date' => '2027-09-16', 'end_date' => '2027-09-16'],
            ['title' => 'Revolución Mexicana (Suspensión oficial)', 'event_type' => 'suspension_oficial', 'start_date' => '2027-11-15', 'end_date' => '2027-11-15'],

            ['title' => 'Suspensión no oficial (Marzo)', 'event_type' => 'suspension_no_oficial', 'start_date' => '2027-03-09', 'end_date' => '2027-03-09'],
            ['title' => 'Batalla de Puebla (Suspensión no oficial)', 'event_type' => 'suspension_no_oficial', 'start_date' => '2027-05-05', 'end_date' => '2027-05-05'],
            ['title' => 'Día del Maestro (Suspensión no oficial)', 'event_type' => 'suspension_no_oficial', 'start_date' => '2027-05-15', 'end_date' => '2027-05-15'],
            ['title' => 'Día de Muertos (Suspensión no oficial)', 'event_type' => 'suspension_no_oficial', 'start_date' => '2027-11-02', 'end_date' => '2027-11-02'],
        ];

        foreach ($events as $item) {
            CalendarEvent::updateOrCreate(
                ['title' => $item['title'], 'start_date' => $item['start_date']],
                $item
            );
        }
    }
}
