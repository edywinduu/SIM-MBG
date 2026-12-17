<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\School;
use App\Models\SppgUnit;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Display the Admin Dashboard with summary KPI, recent schools, and activity logs.
     */
    public function index(): View
    {
        $currentUser = Auth::user();

        // 1. KPI Statistics
        $totalStudents = Student::count();
        $totalSchools = School::count();
        $totalSppg = SppgUnit::count();
        $staffRoles = ['admin', 'sppg', 'guru', 'petugas', 'petugas_sppg'];
        $totalStaff = User::whereIn('role', $staffRoles)->count();

        $kpi = [
            'total_students' => $totalStudents,
            'active_students' => Student::where('recipient_status', 'active')->count(),
            'total_schools' => $totalSchools,
            'active_schools' => School::where('status', 'active')->count(),
            'total_sppg' => $totalSppg,
            'active_sppg' => SppgUnit::where('status', 'active')->count(),
            'total_staff' => $totalStaff,
            'active_staff' => User::whereIn('role', $staffRoles)->where('status', 'active')->count(),
        ];

        $academicPeriod = $this->resolveAcademicPeriod();

        // 2. Data Ringkas Sekolah Binaan (Eager loaded with SPPG and student counts)
        $schools = School::with('sppgUnit')
            ->withCount('students')
            ->orderBy('id', 'asc')
            ->take(6)
            ->get();

        // 3. Aktivitas Sistem Terbaru (Live Feed)
        $activityLogs = ActivityLog::with(['sppgUnit', 'user'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->take(6)
            ->get();

        return view('admin.dashboard', [
            'currentUser' => $currentUser,
            'kpi' => $kpi,
            'academicPeriod' => $academicPeriod,
            'schools' => $schools,
            'activityLogs' => $activityLogs,
        ]);
    }

    /**
     * Menentukan periode tahun ajaran dan semester berdasarkan tanggal berjalan.
     *
     * @return array{academic_year: string, semester_label: string}
     */
    private function resolveAcademicPeriod(): array
    {
        $now = now();
        $year = $now->year;

        if ($now->month >= 7) {
            $academicYear = $year.'/'.($year + 1);
            $semesterLabel = 'Semester Ganjil '.$academicYear;
        } else {
            $academicYear = ($year - 1).'/'.$year;
            $semesterLabel = 'Semester Genap '.$academicYear;
        }

        return [
            'academic_year' => $academicYear,
            'semester_label' => $semesterLabel,
        ];
    }
}
