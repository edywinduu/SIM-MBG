<?php

namespace App\Http\Controllers\Student;

use App\Models\Menu;
use App\Models\MenuSchedule;
use App\Models\MenuSelection;
use App\Models\SppgUnit;
use App\Services\DefaultMenuAssignmentService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MenuController extends BaseStudentController
{
    /**
     * Menampilkan daftar pilihan menu untuk siswa.
     */
    public function index(Request $request, DefaultMenuAssignmentService $assignmentService): View|JsonResponse
    {
        $user = Auth::user();
        $student = $this->resolveStudent($user);

        // 1. Ambil data sekolah dan SPPG penyedia makanan
        $school = $this->resolveSchool($student, $user);
        $sppgId = $school?->sppg_id;
        $sppgName = 'SPPG Wilayah Sekolah';
        if ($sppgId) {
            $sppgName = SppgUnit::where('id', $sppgId)->value('name') ?? $sppgName;
        }

        // 2. Tanggal target menu (default: besok / esok hari, atau sesuai tanggal yang dipilih di tab)
        $defaultDate = today()->addDay();
        $targetDate = $request->filled('date') ? Carbon::parse($request->query('date')) : $defaultDate;
        $targetDateFormatted = $targetDate->translatedFormat('l, d F Y');

        if ($sppgId) {
            $assignmentService->assignForSppgAndDate($sppgId, $targetDate);
        }

        // 3. Ambil daftar jadwal menu aktif untuk tanggal terkait (maksimal 3 menu, tanpa menambah menu lain)
        $maxMenus = MenuSchedule::MAX_ACTIVE_MENUS_PER_DAY;
        $activeSchedules = collect();
        if ($sppgId) {
            $activeSchedules = MenuSchedule::with('menu.allergens')
                ->where('sppg_id', $sppgId)
                ->whereDate('date', $targetDate)
                ->active()
                ->whereHas('menu', fn ($query) => $query->where('is_active', true))
                ->orderBy('id')
                ->limit($maxMenus)
                ->get();
        }

        $schedule = $activeSchedules->first();

        // Format waktu batas akhir pemesanan (cut-off)
        $cutoffTime = '20:00 WITA';
        if ($schedule && ! empty($schedule->cutoff_time)) {
            $cutoffTime = Carbon::parse($schedule->cutoff_time)->format('H:i').' WITA';
        }

        $menus = $activeSchedules
            ->pluck('menu')
            ->filter()
            ->unique('id')
            ->values();

        $menuScheduleIds = $activeSchedules
            ->pluck('id', 'menu_id')
            ->all();

        // 4. Ambil menu yang sudah dipilih siswa pada jadwal tanggal yang dipilih
        $selectedMenuId = null;
        if ($student && $schedule) {
            $dateScheduleIds = MenuSchedule::where('sppg_id', $schedule->sppg_id)
                ->whereDate('date', $schedule->date)
                ->pluck('id')
                ->all();

            $selection = $student->selections()
                ->whereIn('schedule_id', $dateScheduleIds)
                ->latest('id')
                ->first();

            $selectedMenuId = $selection?->menu_id;
        }

        $isCutoffPassed = $schedule
            ? $schedule->isCutoffPassed()
            : $targetDate->lte(today());

        $defaultMenuId = $activeSchedules
            ->firstWhere('is_default', true)
            ?->menu_id;

        // 5. Ambil data profil alergi siswa via relasi Model Student dan evaluasi kecocokan tiap menu
        $allergies = [];
        if ($student) {
            $student->loadMissing('allergies');
            $allergies = $student->allergies->pluck('name')->values()->all();
        }

        $menuAllergyStatuses = [];
        foreach ($menus as $menu) {
            $evaluation = $menu->evaluateAllergyForStudent($student);
            $menuAllergyStatuses[$menu->id] = array_merge(['menu_id' => $menu->id], $evaluation);
        }

        $selectedMenuAllergyStatus = $selectedMenuId !== null
            ? ($menuAllergyStatuses[$selectedMenuId] ?? null)
            : null;

        if ($selectedMenuId !== null && $selectedMenuAllergyStatus === null) {
            $selectedMenuModel = Menu::with('allergens')->find($selectedMenuId);
            if ($selectedMenuModel) {
                $selectedMenuAllergyStatus = array_merge(
                    ['menu_id' => $selectedMenuModel->id],
                    $selectedMenuModel->evaluateAllergyForStudent($student)
                );
            }
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'target_date' => $targetDate->toDateString(),
                'is_cutoff_passed' => $isCutoffPassed,
                'default_menu_id' => $defaultMenuId,
                'selected_menu_id' => $selectedMenuId,
                'allergies' => $allergies,
                'menu_allergy_statuses' => $menuAllergyStatuses,
                'selected_menu_allergy_status' => $selectedMenuAllergyStatus,
                'menus' => $menus->values()->toArray(),
            ]);
        }

        return view('student.menu', compact(
            'student',
            'menus',
            'menuScheduleIds',
            'selectedMenuId',
            'schedule',
            'cutoffTime',
            'isCutoffPassed',
            'defaultMenuId',
            'sppgName',
            'targetDate',
            'targetDateFormatted',
            'allergies',
            'menuAllergyStatuses',
            'selectedMenuAllergyStatus'
        ));
    }

    /**
     * Menyimpan atau memperbarui pilihan paket menu siswa untuk jadwal harian.
     */
    public function select(Request $request): JsonResponse
    {
        $request->validate([
            'menu_id' => 'required|integer|exists:menus,id',
            'schedule_id' => 'nullable|integer',
        ]);

        $user = Auth::user();
        $student = $this->resolveStudent($user);

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'Profil siswa tidak ditemukan. Pastikan Anda masuk sebagai akun siswa.',
            ], 404);
        }

        $menuId = (int) $request->input('menu_id');
        $scheduleId = $request->input('schedule_id');

        $schedule = $scheduleId
            ? MenuSchedule::find($scheduleId)
            : $this->resolveActiveSchedule($this->resolveSchool($student, $user)?->sppg_id);

        if (! $schedule) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal distribusi menu untuk tanggal ini belum tersedia.',
            ], 422);
        }

        if ($schedule->isCutoffPassed()) {
            $cutoffFormatted = Carbon::parse($schedule->cutoff_time ?: '20:00:00')->format('H:i').' WITA';

            return response()->json([
                'success' => false,
                'message' => "Batas waktu pemilihan menu untuk tanggal ini telah ditutup pada pukul {$cutoffFormatted}.",
            ], 422);
        }

        $scheduleId = $schedule->id;

        // Pengecekan alergen pada menu terhadap profil alergi siswa via relasi
        $student->loadMissing('allergies');
        $selectedMenu = Menu::with('allergens')->find($menuId);
        $allergyEvaluation = $selectedMenu
            ? $selectedMenu->evaluateAllergyForStudent($student)
            : [
                'has_allergy_conflict' => false,
                'conflict_allergens' => [],
                'contains_allergens' => [],
                'free_from_allergens' => [],
                'allergy_status' => 'neutral',
            ];

        $conflictAllergens = $allergyEvaluation['conflict_allergens'];
        $hasConflict = $allergyEvaluation['has_allergy_conflict'];
        $consumptionStatus = $hasConflict ? 'medical_review' : 'active';

        // Simpan atau update pilihan menu menggunakan Model MenuSelection
        $dateScheduleIds = MenuSchedule::where('sppg_id', $schedule->sppg_id)
            ->whereDate('date', $schedule->date)
            ->pluck('id')
            ->all();

        $existingSelection = MenuSelection::where('student_id', $student->id)
            ->whereIn('schedule_id', $dateScheduleIds)
            ->first();

        if ($existingSelection) {
            $existingSelection->update([
                'schedule_id' => $scheduleId,
                'menu_id' => $menuId,
                'consumption_status' => $consumptionStatus,
                'created_at' => now(),
            ]);
        } else {
            $student->selections()->create([
                'schedule_id' => $scheduleId,
                'menu_id' => $menuId,
                'consumption_status' => $consumptionStatus,
                'created_at' => now(),
            ]);
        }

        $menuName = $selectedMenu?->name ?? 'Menu';

        if ($hasConflict) {
            $allergenList = implode(', ', $conflictAllergens);
            $message = "Pilihan disimpan. Peringatan: Menu {$menuName} mengandung {$allergenList}. Status dialihkan ke tinjauan medis (medical review).";
        } else {
            $message = "Berhasil memilih {$menuName}!";
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'has_allergy_warning' => $hasConflict,
            'has_allergy_conflict' => $hasConflict,
            'conflict_allergens' => $conflictAllergens,
            'contains_allergens' => $allergyEvaluation['contains_allergens'],
            'free_from_allergens' => $allergyEvaluation['free_from_allergens'],
            'allergy_status' => $allergyEvaluation['allergy_status'],
            'consumption_status' => $consumptionStatus,
            'menu_id' => $menuId,
            'menu_name' => $menuName,
        ]);
    }

    /**
     * Membatalkan pilihan paket menu siswa untuk jadwal harian sebelum batas waktu cut-off.
     */
    public function cancel(Request $request): JsonResponse
    {
        $request->validate([
            'schedule_id' => 'nullable|integer',
        ]);

        $user = Auth::user();
        $student = $this->resolveStudent($user);

        if (! $student) {
            return response()->json([
                'success' => false,
                'message' => 'Profil siswa tidak ditemukan. Pastikan Anda masuk sebagai akun siswa.',
            ], 404);
        }

        $scheduleId = $request->input('schedule_id');
        $schedule = $scheduleId
            ? MenuSchedule::find($scheduleId)
            : $this->resolveActiveSchedule($this->resolveSchool($student, $user)?->sppg_id);

        if (! $schedule) {
            return response()->json([
                'success' => false,
                'message' => 'Jadwal distribusi menu untuk tanggal ini belum tersedia.',
            ], 422);
        }

        if ($schedule->isCutoffPassed()) {
            $cutoffFormatted = Carbon::parse($schedule->cutoff_time ?: '20:00:00')->format('H:i').' WITA';

            return response()->json([
                'success' => false,
                'message' => "Batas waktu perubahan menu untuk tanggal ini telah ditutup pada pukul {$cutoffFormatted}.",
            ], 422);
        }

        $dateScheduleIds = MenuSchedule::where('sppg_id', $schedule->sppg_id)
            ->whereDate('date', $schedule->date)
            ->pluck('id')
            ->all();

        $deleted = MenuSelection::where('student_id', $student->id)
            ->whereIn('schedule_id', $dateScheduleIds)
            ->delete();

        if ($deleted === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak ada pilihan menu yang dapat dibatalkan.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pilihan menu berhasil dibatalkan.',
        ]);
    }
}
