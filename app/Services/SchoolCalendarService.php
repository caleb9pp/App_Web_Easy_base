<?php

namespace App\Services;

use App\Models\Calendar;
use App\Models\CalendarEvent;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class SchoolCalendarService
{
    private const ANCHOR_CALENDAR_1_MONDAY = '2027-01-04';

    private ?Collection $events = null;

    private function loadEvents(): Collection
    {
        if ($this->events === null) {
            $this->events = CalendarEvent::orderBy('start_date')->get();
        }

        return $this->events;
    }

    public function isVacationDate(CarbonInterface $date): bool
    {
        $iso = $date->toDateString();

        return $this->loadEvents()->contains(function (CalendarEvent $event) use ($iso) {
            return $event->event_type === 'vacaciones'
                && $iso >= $event->start_date->toDateString()
                && $iso <= $event->end_date->toDateString();
        });
    }

    public function isOfficialSuspension(CarbonInterface $date): bool
    {
        $iso = $date->toDateString();

        return $this->loadEvents()->contains(function (CalendarEvent $event) use ($iso) {
            return $event->event_type === 'suspension_oficial'
                && $iso >= $event->start_date->toDateString()
                && $iso <= $event->end_date->toDateString();
        });
    }

    /**
     * Checks whether the Monday-Saturday week containing $date overlaps any vacation range.
     */
    public function isVacationWeek(CarbonInterface $date): bool
    {
        $monday = $date->copy()->startOfWeek(CarbonInterface::MONDAY)->toDateString();
        $saturday = $date->copy()->startOfWeek(CarbonInterface::MONDAY)->addDays(5)->toDateString();

        return $this->loadEvents()->contains(function (CalendarEvent $event) use ($monday, $saturday) {
            if ($event->event_type !== 'vacaciones') {
                return false;
            }

            return $event->start_date->toDateString() <= $saturday
                && $event->end_date->toDateString() >= $monday;
        });
    }

    /**
     * Moves forward past Sunday, vacation weeks, and official suspension days (CIP official holidays).
     */
    public function nextActiveSchoolDay(CarbonInterface $date): Carbon
    {
        $cursor = Carbon::parse($date->toDateString());
        $guard = 0;

        while ($guard < 90) {
            if ($cursor->isSunday()) {
                $cursor->addDay();
                $guard++;
                continue;
            }
            if ($this->isVacationDate($cursor) || $this->isVacationWeek($cursor)) {
                $cursor->addDay();
                $guard++;
                continue;
            }
            if ($this->isOfficialSuspension($cursor)) {
                $cursor->addDay();
                $guard++;
                continue;
            }

            return $cursor;
        }

        return $cursor;
    }

    /**
     * Determines Calendario 1..4 for the week of $date, skipping vacation weeks.
     */
    public function calendarNumberForDate(CarbonInterface $date): int
    {
        $targetMonday = $this->nextActiveSchoolDay($date)->startOfWeek(CarbonInterface::MONDAY);
        $anchorMonday = Carbon::parse(self::ANCHOR_CALENDAR_1_MONDAY)->startOfWeek(CarbonInterface::MONDAY);

        if ($targetMonday->equalTo($anchorMonday)) {
            return 1;
        }

        $activeOffset = 0;
        $cursor = $anchorMonday->copy();

        if ($targetMonday->greaterThan($anchorMonday)) {
            while ($cursor->lessThan($targetMonday)) {
                $cursor->addWeek();
                if (! $this->isVacationWeek($cursor)) {
                    $activeOffset++;
                }
            }
        } else {
            while ($cursor->greaterThan($targetMonday)) {
                $cursor->subWeek();
                if (! $this->isVacationWeek($cursor)) {
                    $activeOffset--;
                }
            }
        }

        return ((($activeOffset % 4) + 4) % 4) + 1;
    }

    /**
     * Advances 4 active weeks from $startDate (skipping vacation weeks),
     * then adjusts for official suspension days if the renewal/due date falls on a holiday.
     */
    public function computeCycleDates(string $entryDate, int $cycleNumber = 1, ?int $forcedCalendarNumber = null): array
    {
        $base = $this->nextActiveSchoolDay(Carbon::parse($entryDate));
        $calendarNumber = $forcedCalendarNumber ?: $this->calendarNumberForDate($base);

        // Align base week if user manually chose a different calendar number for initial entry
        if ($forcedCalendarNumber && $cycleNumber === 1) {
            $detected = $this->calendarNumberForDate($base);
            if ($detected !== $forcedCalendarNumber) {
                $diff = ($forcedCalendarNumber - $detected + 4) % 4;
                $moved = 0;
                $cursor = $base->copy()->startOfWeek(CarbonInterface::MONDAY);
                while ($moved < $diff) {
                    $cursor->addWeek();
                    if (! $this->isVacationWeek($cursor)) {
                        $moved++;
                    }
                }
                $base = $this->nextActiveSchoolDay($cursor);
            }
        }

        // Advance (cycleNumber - 1) * 4 active weeks for period_start
        $periodStart = $this->advanceActiveWeeks($base, ($cycleNumber - 1) * 4);
        $periodStart = $this->nextActiveSchoolDay($periodStart);

        // End/renewal due_date is 4 active weeks after periodStart, shifted off official holidays
        $nextDueRaw = $this->advanceActiveWeeks($periodStart, 4);
        $dueDate = $this->nextActiveSchoolDay($nextDueRaw);

        $calendar = Calendar::where('number', $calendarNumber)->first();

        return [
            'calendar_id' => $calendar?->id,
            'calendar_number' => $calendarNumber,
            'calendar_name' => $calendar?->name ?? "Calendario {$calendarNumber}",
            'period_start' => $periodStart->toDateString(),
            'due_date' => $dueDate->toDateString(),
            'skipped_vacation' => $periodStart->diffInWeeks($nextDueRaw) > 4,
            'adjusted_for_official_holiday' => ! $dueDate->equalTo($nextDueRaw),
        ];
    }

    public function advanceActiveWeeks(CarbonInterface $startDate, int $activeWeeks): Carbon
    {
        $cursor = Carbon::parse($startDate->toDateString());
        if ($activeWeeks <= 0) {
            return $cursor;
        }

        $counted = 0;
        $guard = 0;
        while ($counted < $activeWeeks && $guard < 120) {
            $cursor->addWeek();
            if (! $this->isVacationWeek($cursor)) {
                $counted++;
            }
            $guard++;
        }

        return $cursor;
    }
}
