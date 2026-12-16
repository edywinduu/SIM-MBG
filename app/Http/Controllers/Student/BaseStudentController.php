<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\MenuSchedule;
use App\Models\Pickup;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;

abstract class BaseStudentController extends Controller
{
    /**
     * Mengambil profil model Student dari user yang sedang login.
     */
    protected function resolveStudent(?User $user): ?Student
    {
        if (! $user) {
            return null;
        }

        return $user->student ?? Student::where('user_id', $user->id)->first();
    }

    /**
     * Mencari data sekolah siswa berdasarkan school_id atau nama institusi user.
     */
    protected function resolveSchool(?Student $student, ?User $user): ?School
    {
        if ($student?->school_id) {
            return School::find($student->school_id);
        }

        if ($user?->institution) {
            return School::where('name', $user->institution)->first();
        }

        return null;
    }

    /**
     * Mengambil jadwal menu hari ini atau fallback ke jadwal terbaru yang tersedia.
     */
    protected function resolveActiveSchedule(?int $sppgId): ?MenuSchedule
    {
        $schedule = null;

        if ($sppgId) {
            $schedule = MenuSchedule::where('sppg_id', $sppgId)
                ->whereDate('date', today())
                ->active()
                ->first();

            if (! $schedule) {
                $schedule = MenuSchedule::where('sppg_id', $sppgId)
                    ->active()
                    ->latest('date')
                    ->first();
            }
        }

        if (! $schedule) {
            $schedule = MenuSchedule::active()->latest('date')->first();
        }

        return $schedule;
    }

    /**
     * Menyelaraskan status pengambilan hari ini secara otomatis berdasarkan jam selesai distribusi.
     */
    protected function syncTodayPickupStatus(?Student $student, ?School $school): ?Pickup
    {
        if (! $student) {
            return null;
        }

        $pickup = $student->pickups()->today()->first();

        if ($pickup && $pickup->isClaimed()) {
            return $pickup;
        }

        $distribution = null;
        if ($school) {
            $distribution = $school->distributions()->today()->first()
                ?? $school->distributions()->latest('date')->first();
        }

        $etaEndTime = ($distribution && $distribution->eta_end)
            ? Carbon::parse($distribution->eta_end)->format('H:i:s')
            : '12:30:00';
        $distributionEndAt = today()->setTimeFromTimeString($etaEndTime);

        if (now()->lt($distributionEndAt)) {
            return $pickup;
        }

        $hasTodaySelection = $student->selections()
            ->whereHas('schedule', fn ($query) => $query->whereDate('date', today()))
            ->exists();

        if (! $hasTodaySelection && ! $pickup) {
            return null;
        }

        if (! $pickup) {
            return $student->pickups()->create([
                'date' => today(),
                'status' => 'picked_up',
                'pickup_time' => $distributionEndAt,
            ]);
        }

        $pickup->update([
            'status' => 'picked_up',
            'pickup_time' => $distributionEndAt,
        ]);

        return $pickup;
    }
}
