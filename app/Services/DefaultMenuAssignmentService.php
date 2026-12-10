<?php

namespace App\Services;

use App\Models\MenuSchedule;
use App\Models\MenuSelection;
use App\Models\School;
use App\Models\Student;
use Carbon\Carbon;

class DefaultMenuAssignmentService
{
    /**
     * Menetapkan menu default SPPG untuk siswa yang belum memilih setelah batas waktu cut-off.
     */
    public function assignForSppgAndDate(int $sppgId, Carbon $targetDate, ?Carbon $now = null): int
    {
        $defaultSchedule = MenuSchedule::with('menu.allergens')
            ->where('sppg_id', $sppgId)
            ->whereDate('date', $targetDate)
            ->where('is_active', true)
            ->where('is_default', true)
            ->first();

        if (! $defaultSchedule || ! $defaultSchedule->menu) {
            return 0;
        }

        if (! $defaultSchedule->isCutoffPassed($now)) {
            return 0;
        }

        $scheduleIds = MenuSchedule::where('sppg_id', $sppgId)
            ->whereDate('date', $targetDate)
            ->pluck('id')
            ->all();

        $schoolIds = School::where('sppg_id', $sppgId)
            ->pluck('id')
            ->all();

        if (empty($schoolIds) || empty($scheduleIds)) {
            return 0;
        }

        $studentsWithoutSelection = Student::with('allergies')
            ->whereIn('school_id', $schoolIds)
            ->where('recipient_status', 'active')
            ->whereDoesntHave('selections', fn ($query) => $query->whereIn('schedule_id', $scheduleIds))
            ->get();

        if ($studentsWithoutSelection->isEmpty()) {
            return 0;
        }

        $menuAllergenIds = $defaultSchedule->menu->allergens
            ->filter(fn ($allergen) => $allergen->pivot?->type === 'contains')
            ->pluck('id')
            ->all();

        $assignedCount = 0;
        $timestamp = $now ?? now();

        foreach ($studentsWithoutSelection as $student) {
            $studentAllergyIds = $student->allergies->pluck('id')->all();
            $hasConflict = ! empty($menuAllergenIds) && ! empty(array_intersect($menuAllergenIds, $studentAllergyIds));

            MenuSelection::create([
                'student_id' => $student->id,
                'schedule_id' => $defaultSchedule->id,
                'menu_id' => $defaultSchedule->menu_id,
                'consumption_status' => $hasConflict ? 'medical_review' : 'active',
                'created_at' => $timestamp,
            ]);

            $assignedCount++;
        }

        return $assignedCount;
    }

    /**
     * Menjalankan penugasan menu default untuk semua jadwal SPPG yang sudah melewati cut-off.
     */
    public function assignAllDue(?Carbon $now = null): int
    {
        $current = $now ?? now();

        $defaultSchedules = MenuSchedule::where('is_active', true)
            ->where('is_default', true)
            ->whereDate('date', '>=', today($current->getTimezone()))
            ->get();

        $processedPairs = [];
        $totalAssigned = 0;

        foreach ($defaultSchedules as $schedule) {
            if (! $schedule->date || ! $schedule->isCutoffPassed($current)) {
                continue;
            }

            $pairKey = $schedule->sppg_id.'|'.$schedule->date->toDateString();
            if (isset($processedPairs[$pairKey])) {
                continue;
            }

            $processedPairs[$pairKey] = true;
            $totalAssigned += $this->assignForSppgAndDate($schedule->sppg_id, $schedule->date->copy(), $current);
        }

        return $totalAssigned;
    }
}
