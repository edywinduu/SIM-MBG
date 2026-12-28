<?php

namespace App\Http\Controllers\SPPG;

use App\Models\ActivityLog;
use App\Models\Menu;
use App\Models\MenuSchedule;
use App\Models\SppgUnit;
use App\Models\StudentAllergy;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class MenuController extends BaseSppgController
{
    public function index(Request $request): View
    {
        $targetDate = $this->resolveTargetDate($request->query('date'));
        $targetDateFormatted = $targetDate->translatedFormat('l, d F Y');
        $sppgId = $this->getSppgId();

        $dbMenus = Menu::with(['allergens'])
            ->orderBy('id')
            ->get();

        $schedulesForDate = MenuSchedule::where('sppg_id', $sppgId)
            ->whereDate('date', $targetDate)
            ->get()
            ->keyBy('menu_id');

        $menus = $dbMenus->values()->map(function (Menu $menu, int $index) use ($schedulesForDate, $targetDate): array {
            $schedule = $schedulesForDate->get($menu->id);
            $isActiveOnDate = $schedule ? (bool) $schedule->is_active : false;
            $isDefaultOnDate = $schedule ? (bool) ($schedule->is_active && $schedule->is_default) : false;

            return $this->formatMenu($menu, $index, $isActiveOnDate, $targetDate, $isDefaultOnDate);
        })->all();

        $activeMenus = $dbMenus->filter(fn (Menu $m) => (bool) ($schedulesForDate->get($m->id)?->is_active ?? false));

        $totalMenus = $dbMenus->count();
        $activeMenusCount = $activeMenus->count();
        $avgCalories = (int) round((float) ($activeMenus->avg('calories') ?: ($dbMenus->where('is_active', true)->avg('calories') ?: 615)));
        $specialCount = $dbMenus->where('category', 'special')->count();
        $regularCount = $dbMenus->where('category', 'regular')->count();
        $backupCount = $dbMenus->where('category', 'backup')->count();
        $sensitiveStudents = StudentAllergy::distinct('student_id')->count();

        $kpis = [
            'total_active_menus' => $activeMenusCount,
            'max_active_menus' => MenuSchedule::MAX_ACTIVE_MENUS_PER_DAY,
            'total_menus' => $totalMenus,
            'avg_calories' => $avgCalories,
            'special_menus' => $specialCount,
            'sensitive_students' => $sensitiveStudents > 0 ? $sensitiveStudents : 3,
        ];

        $counts = [
            'all' => $totalMenus,
            'reguler' => $regularCount,
            'khusus' => $specialCount,
            'cadangan' => $backupCount,
        ];

        return view('sppg.menu', compact('menus', 'kpis', 'counts', 'targetDate', 'targetDateFormatted'));
    }

    /**
     * Menyimpan paket menu baru ke database.
     */
    public function store(Request $request): JsonResponse
    {
        if ($uploadError = $this->validateUploadedImageError($request)) {
            return $uploadError;
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'desc' => 'nullable|string',
            'kcal' => 'required|integer|min:100|max:2000',
            'cat' => 'required|string',
            'carb' => 'nullable|integer|min:0',
            'prot' => 'nullable|integer|min:0',
            'fat' => 'nullable|integer|min:0',
            'fiber' => 'nullable|numeric|min:0',
            'date' => 'nullable|date',
            'image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], $this->menuValidationMessages());

        $targetDate = $this->resolveTargetDate($validated['date'] ?? null);
        $sppgId = $this->getSppgId();
        $dbCategory = $this->mapToDbCategory($validated['cat']);
        $maxActiveMenus = MenuSchedule::MAX_ACTIVE_MENUS_PER_DAY;
        $activeOnDateCount = MenuSchedule::where('sppg_id', $sppgId)
            ->whereDate('date', $targetDate)
            ->active()
            ->count();
        $canActivate = $activeOnDateCount < $maxActiveMenus;

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('menus', 'public')
            : Menu::DEFAULT_IMAGE_URL;

        $menu = Menu::create([
            'name' => trim($validated['name']),
            'description' => trim((string) ($validated['desc'] ?? '-')),
            'category' => $dbCategory,
            'calories' => (int) $validated['kcal'],
            'carbs' => (int) ($validated['carb'] ?? 70),
            'protein' => (int) ($validated['prot'] ?? 26),
            'fat' => (int) ($validated['fat'] ?? 15),
            'fiber' => (float) ($validated['fiber'] ?? 7.0),
            'image' => $imagePath,
            'is_active' => $canActivate,
        ]);

        $hasSppgUnit = SppgUnit::whereKey($sppgId)->exists();
        if ($hasSppgUnit) {
            MenuSchedule::create([
                'menu_id' => $menu->id,
                'sppg_id' => $sppgId,
                'date' => $targetDate->toDateString(),
                'cycle' => 'Minggu '.$targetDate->weekOfYear,
                'cutoff_time' => '20:00:00',
                'is_active' => $canActivate,
            ]);

            ActivityLog::create([
                'sppg_id' => $sppgId,
                'title' => "Menu baru ditambahkan • {$menu->name}",
                'description' => "{$menu->calories} kkal | Protein {$menu->protein}g | Karbo {$menu->carbs}g",
                'status' => 'Delivered',
                'created_at' => now(),
            ]);
        }

        $index = max(0, Menu::count() - 1);
        $dateLabel = $targetDate->translatedFormat('d M Y');
        $message = $canActivate
            ? "Menu baru berhasil ditambahkan dan diterapkan untuk {$dateLabel}."
            : "Menu baru ditambahkan sebagai nonaktif pada {$dateLabel} karena batas maksimal {$maxActiveMenus} menu aktif sudah tercapai.";

        return response()->json([
            'status' => 'success',
            'message' => $message,
            'menu' => $this->formatMenu($menu->fresh(['allergens']), $index, $canActivate, $targetDate),
        ]);
    }

    /**
     * Memperbarui data paket menu di database.
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $menu = Menu::find($id);
        if (! $menu) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data menu tidak ditemukan.',
            ], 404);
        }

        if ($uploadError = $this->validateUploadedImageError($request)) {
            return $uploadError;
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'desc' => 'nullable|string',
            'kcal' => 'required|integer|min:100|max:2000',
            'cat' => 'required|string',
            'carb' => 'nullable|integer|min:0',
            'prot' => 'nullable|integer|min:0',
            'fat' => 'nullable|integer|min:0',
            'fiber' => 'nullable|numeric|min:0',
            'date' => 'nullable|date',
            'image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], $this->menuValidationMessages());

        $targetDate = $this->resolveTargetDate($validated['date'] ?? null);
        $sppgId = $this->getSppgId();

        $imagePath = $menu->image;
        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')->store('menus', 'public');
            if (is_string($menu->image) && str_starts_with($menu->image, 'menus/')) {
                Storage::disk('public')->delete($menu->image);
            }
            $imagePath = $newImagePath;
        }

        $menu->update([
            'name' => trim($validated['name']),
            'description' => trim((string) ($validated['desc'] ?? $menu->description)),
            'category' => $this->mapToDbCategory($validated['cat']),
            'calories' => (int) $validated['kcal'],
            'carbs' => (int) ($validated['carb'] ?? $menu->carbs),
            'protein' => (int) ($validated['prot'] ?? $menu->protein),
            'fat' => (int) ($validated['fat'] ?? $menu->fat),
            'fiber' => (float) ($validated['fiber'] ?? $menu->fiber),
            'image' => $imagePath,
        ]);

        $schedule = MenuSchedule::where('sppg_id', $sppgId)
            ->whereDate('date', $targetDate)
            ->where('menu_id', $menu->id)
            ->first();
        $isActiveOnDate = $schedule ? (bool) $schedule->is_active : false;
        $isDefaultOnDate = $schedule ? (bool) ($schedule->is_active && $schedule->is_default) : false;

        return response()->json([
            'status' => 'success',
            'message' => "Menu {$menu->name} berhasil diperbarui.",
            'menu' => $this->formatMenu($menu->fresh(['allergens']), max(0, $menu->id - 1), $isActiveOnDate, $targetDate, $isDefaultOnDate),
        ]);
    }

    /**
     * Menghapus paket menu beserta relasi jadwal/pilihan/ulasan dan file gambarnya di storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $menu = Menu::find($id);
        if (! $menu) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data menu tidak ditemukan.',
            ], 404);
        }

        $menuName = $menu->name;
        $menuImage = $menu->image;
        $sppgId = $this->getSppgId();

        DB::transaction(function () use ($menu): void {
            $menu->reviews()->delete();
            $menu->selections()->delete();
            $menu->schedules()->delete();
            $menu->allergens()->detach();
            $menu->delete();
        });

        if (is_string($menuImage) && str_starts_with($menuImage, 'menus/')) {
            Storage::disk('public')->delete($menuImage);
        }

        if (SppgUnit::whereKey($sppgId)->exists()) {
            ActivityLog::create([
                'sppg_id' => $sppgId,
                'title' => "Menu dihapus • {$menuName}",
                'description' => 'Paket menu dihapus oleh petugas SPPG.',
                'status' => 'Pemeliharaan',
                'created_at' => now(),
            ]);
        }

        return response()->json([
            'status' => 'success',
            'message' => "Menu {$menuName} berhasil dihapus.",
        ]);
    }

    /**
     * Mengubah status aktif/nonaktif paket menu pada tanggal jadwal tertentu.
     */
    public function toggle(Request $request, int $id): JsonResponse
    {
        $menu = Menu::find($id);
        if (! $menu) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data menu tidak ditemukan.',
            ], 404);
        }

        $targetDate = $this->resolveTargetDate($request->input('date'));
        $sppgId = $this->getSppgId();

        $existingSchedule = MenuSchedule::where('sppg_id', $sppgId)
            ->whereDate('date', $targetDate)
            ->where('menu_id', $menu->id)
            ->first();

        $currentActive = $existingSchedule ? (bool) $existingSchedule->is_active : false;
        $active = $request->has('active')
            ? (bool) $request->boolean('active')
            : ! $currentActive;

        $maxActiveMenus = MenuSchedule::MAX_ACTIVE_MENUS_PER_DAY;
        if ($active && ! $currentActive) {
            $activeCount = MenuSchedule::where('sppg_id', $sppgId)
                ->whereDate('date', $targetDate)
                ->where('is_active', true)
                ->where('menu_id', '!=', $menu->id)
                ->count();

            if ($activeCount >= $maxActiveMenus) {
                return response()->json([
                    'status' => 'error',
                    'message' => "Maksimal hanya {$maxActiveMenus} menu aktif yang dapat ditampilkan pada {$targetDate->translatedFormat('d M Y')}. Nonaktifkan salah satu menu terlebih dahulu.",
                    'active' => false,
                ], 422);
            }
        }

        if ($active && ! $menu->is_active) {
            $menu->update(['is_active' => true]);
        }

        $isDefault = $existingSchedule ? (bool) ($active && $existingSchedule->is_default) : false;

        if (SppgUnit::whereKey($sppgId)->exists()) {
            $scheduleData = [
                'cycle' => 'Minggu '.$targetDate->weekOfYear,
                'cutoff_time' => '20:00:00',
                'is_active' => $active,
                'is_default' => $isDefault,
            ];

            if ($existingSchedule) {
                $existingSchedule->update($scheduleData);
            } else {
                MenuSchedule::create(array_merge([
                    'sppg_id' => $sppgId,
                    'date' => $targetDate->toDateString(),
                    'menu_id' => $menu->id,
                ], $scheduleData));
            }
        } else {
            $menu->update(['is_active' => $active]);
        }

        $dateLabel = $targetDate->translatedFormat('d M Y');

        return response()->json([
            'status' => 'success',
            'message' => "{$menu->name} ".($active ? "diaktifkan untuk {$dateLabel}" : "dinonaktifkan pada {$dateLabel}").'.',
            'active' => $active,
            'isDefault' => $isDefault,
            'day' => $this->resolveDayLabel($menu, $active, $targetDate),
        ]);
    }

    /**
     * Menetapkan atau membatalkan menu default harian SPPG untuk siswa yang tidak memilih setelah cut-off.
     */
    public function setDefault(Request $request, int $id): JsonResponse
    {
        $menu = Menu::find($id);
        if (! $menu) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data menu tidak ditemukan.',
            ], 404);
        }

        $targetDate = $this->resolveTargetDate($request->input('date'));
        $sppgId = $this->getSppgId();

        if (! SppgUnit::whereKey($sppgId)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unit SPPG belum tersedia.',
            ], 422);
        }

        $existingSchedule = MenuSchedule::where('sppg_id', $sppgId)
            ->whereDate('date', $targetDate)
            ->where('menu_id', $menu->id)
            ->first();

        $currentDefault = $existingSchedule ? (bool) ($existingSchedule->is_active && $existingSchedule->is_default) : false;
        $makeDefault = $request->has('default')
            ? (bool) $request->boolean('default')
            : ! $currentDefault;

        if ($makeDefault) {
            $isActiveOnDate = $existingSchedule ? (bool) $existingSchedule->is_active : false;
            $maxActiveMenus = MenuSchedule::MAX_ACTIVE_MENUS_PER_DAY;

            if (! $isActiveOnDate) {
                $activeCount = MenuSchedule::where('sppg_id', $sppgId)
                    ->whereDate('date', $targetDate)
                    ->where('is_active', true)
                    ->where('menu_id', '!=', $menu->id)
                    ->count();

                if ($activeCount >= $maxActiveMenus) {
                    return response()->json([
                        'status' => 'error',
                        'message' => "Maksimal hanya {$maxActiveMenus} menu aktif pada {$targetDate->translatedFormat('d M Y')}. Nonaktifkan salah satu menu terlebih dahulu sebelum menjadikannya Menu Default.",
                        'isDefault' => false,
                    ], 422);
                }
            }

            if (! $menu->is_active) {
                $menu->update(['is_active' => true]);
            }

            MenuSchedule::where('sppg_id', $sppgId)
                ->whereDate('date', $targetDate)
                ->where('menu_id', '!=', $menu->id)
                ->update(['is_default' => false]);

            $scheduleData = [
                'cycle' => 'Minggu '.$targetDate->weekOfYear,
                'cutoff_time' => '20:00:00',
                'is_active' => true,
                'is_default' => true,
            ];

            if ($existingSchedule) {
                $existingSchedule->update($scheduleData);
            } else {
                MenuSchedule::create(array_merge([
                    'sppg_id' => $sppgId,
                    'date' => $targetDate->toDateString(),
                    'menu_id' => $menu->id,
                ], $scheduleData));
            }
        } elseif ($existingSchedule) {
            $existingSchedule->update(['is_default' => false]);
        }

        $isActiveResult = $makeDefault ? true : (bool) ($existingSchedule?->is_active ?? false);
        $dateLabel = $targetDate->translatedFormat('d M Y');

        return response()->json([
            'status' => 'success',
            'message' => $makeDefault
                ? "{$menu->name} ditetapkan sebagai Menu Default untuk {$dateLabel}."
                : "Status Menu Default pada {$menu->name} dinonaktifkan.",
            'isDefault' => $makeDefault,
            'active' => $isActiveResult,
            'day' => $this->resolveDayLabel($menu, $isActiveResult, $targetDate),
        ]);
    }

    private function resolveTargetDate(mixed $date): Carbon
    {
        if (is_string($date) && trim($date) !== '') {
            try {
                return Carbon::parse($date)->startOfDay();
            } catch (Throwable) {
                return today();
            }
        }

        return today();
    }

    private function resolveDayLabel(Menu $menu, bool $isActiveOnDate, Carbon $targetDate): string
    {
        if ($menu->category === 'backup') {
            return $isActiveOnDate
                ? $targetDate->translatedFormat('l, d M Y').' (Siaga)'
                : 'Cadangan Operasional';
        }

        return $isActiveOnDate
            ? $targetDate->translatedFormat('l, d M Y')
            : 'Belum Dijadwalkan';
    }

    private function validateUploadedImageError(Request $request): ?JsonResponse
    {
        $uploadedFile = $request->file('image');
        if ($uploadedFile && ! $uploadedFile->isValid()) {
            $errorCode = $uploadedFile->getError();
            $message = in_array($errorCode, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'Ukuran gambar menu terlalu besar. Maksimal ukuran gambar adalah 2 MB.'
                : 'Berkas gambar menu gagal diunggah ke server. Silakan coba lagi.';

            return response()->json([
                'status' => 'error',
                'message' => $message,
                'errors' => [
                    'image' => [$message],
                ],
            ], 422);
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private function menuValidationMessages(): array
    {
        return [
            'name.required' => 'Nama menu wajib diisi.',
            'name.max' => 'Nama menu maksimal 150 karakter.',
            'kcal.required' => 'Jumlah kalori wajib diisi.',
            'kcal.integer' => 'Kalori harus berupa angka bulat.',
            'kcal.min' => 'Kalori minimal 100 kkal.',
            'kcal.max' => 'Kalori maksimal 2000 kkal.',
            'cat.required' => 'Kategori menu wajib dipilih.',
            'image.uploaded' => 'Ukuran gambar menu terlalu besar atau gagal diunggah. Maksimal ukuran gambar adalah 2 MB.',
            'image.file' => 'Berkas gambar menu tidak valid.',
            'image.image' => 'Berkas harus berupa gambar yang valid (JPEG, PNG, JPG, atau WEBP).',
            'image.mimes' => 'Format gambar menu tidak didukung. Gunakan JPEG, PNG, JPG, atau WEBP.',
            'image.max' => 'Ukuran gambar menu terlalu besar. Maksimal ukuran gambar adalah 2 MB.',
        ];
    }

    private function mapToDbCategory(string $uiCat): string
    {
        return match (strtolower(trim($uiCat))) {
            'khusus', 'special' => 'special',
            'cadangan', 'backup' => 'backup',
            default => 'regular',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function formatMenu(Menu $menu, int $index, ?bool $isActiveOnDate = null, ?Carbon $targetDate = null, bool $isDefaultOnDate = false): array
    {
        $uiCat = match ($menu->category) {
            'special' => 'khusus',
            'backup' => 'cadangan',
            default => 'reguler',
        };

        $catLabel = match ($uiCat) {
            'khusus' => 'Alergi Khusus',
            'cadangan' => 'Ready-to-Deploy',
            default => 'Reguler SD/SMP',
        };

        $active = $isActiveOnDate ?? (bool) $menu->is_active;
        $dayLabel = $targetDate
            ? $this->resolveDayLabel($menu, $active, $targetDate)
            : ($uiCat === 'cadangan' ? 'Cadangan Operasional' : 'Siklus Mingguan');

        $tags = [];
        $containsNames = [];
        foreach ($menu->allergens as $allergen) {
            $pivotType = $allergen->pivot?->type;
            if ($pivotType === 'free_from') {
                $tags[] = ['ok', 'Bebas '.$allergen->name];
            } else {
                $tags[] = ['warn', 'Mengandung '.$allergen->name];
                $containsNames[] = $allergen->name;
            }
        }

        if (empty($tags)) {
            $tags[] = ['ok', 'Terverifikasi Gizi SPPG'];
        }

        $letter = chr(65 + ($index % 26));
        $imgUrl = $menu->image_url;

        return [
            'id' => $menu->id,
            'day' => $dayLabel,
            'cat' => $uiCat,
            'catLabel' => $catLabel,
            'name' => $menu->name,
            'desc' => $menu->description ?? '-',
            'kcal' => (int) $menu->calories,
            'carb' => (int) $menu->carbs,
            'prot' => (int) $menu->protein,
            'fat' => (int) $menu->fat,
            'tags' => $tags,
            'active' => $active,
            'isDefault' => $active && $isDefaultOnDate,
            'img' => $imgUrl,
            'code' => 'Paket '.$letter,
            'calories' => $menu->calories.' kkal',
            'protein' => $menu->protein.'g',
            'carbs' => $menu->carbs.'g',
            'fiber' => ((float) $menu->fiber).'g',
            'items' => $menu->items,
            'allergens' => $containsNames,
            'image' => $imgUrl,
            'ecoFriendly' => true,
        ];
    }
}
