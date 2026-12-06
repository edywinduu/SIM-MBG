<?php

namespace App\Http\Controllers\Admin;

use App\Models\School;
use App\Models\SppgUnit;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SchoolController extends BaseAdminController
{
    /**
     * Menampilkan daftar sekolah binaan dengan pencarian, filter wilayah/status, paginasi, dan rekap KPI.
     */
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        $regencyFilter = trim((string) $request->input('regency', ''));
        $statusFilter = trim((string) $request->input('status', ''));

        $query = School::with('sppgUnit')->withCount('students');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('npsn', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('district', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if ($regencyFilter !== '') {
            $query->where('city', $regencyFilter);
        }

        if ($statusFilter !== '') {
            $query->where('status', $this->normalizeStatus($statusFilter));
        }

        $schools = $query->orderByDesc('id')->paginate(6)->withQueryString();

        $recap = [
            'total' => School::count(),
            'active' => School::where('status', 'active')->count(),
        ];

        $sppgUnits = SppgUnit::orderBy('name')->get(['id', 'name', 'region']);
        $regencies = School::query()
            ->select('city')
            ->distinct()
            ->orderBy('city')
            ->pluck('city')
            ->values();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'recap' => $recap,
                'schools' => $schools->items(),
                'regencies' => $regencies,
                'pagination' => [
                    'current_page' => $schools->currentPage(),
                    'last_page' => $schools->lastPage(),
                    'per_page' => $schools->perPage(),
                    'total' => $schools->total(),
                    'from' => $schools->firstItem() ?? 0,
                    'to' => $schools->lastItem() ?? 0,
                ],
            ]);
        }

        return view('admin.schools', compact(
            'schools',
            'recap',
            'sppgUnits',
            'regencies',
            'search',
            'regencyFilter',
            'statusFilter'
        ));
    }

    /**
     * Menyimpan sekolah mitra baru ke database.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'npsn' => ['required', 'string', 'max:12', 'unique:schools,npsn'],
            'name' => ['required', 'string', 'max:120'],
            'education_level' => ['required', Rule::in(['SD', 'SMP', 'SMA'])],
            'district' => ['required', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string'],
            'pic_name' => ['nullable', 'string', 'max:100'],
            'sppg_id' => ['required', 'integer', 'exists:sppg_units,id'],
            'status' => ['required', 'string'],
        ]);

        $status = $this->normalizeStatus($validated['status']);

        $school = DB::transaction(function () use ($validated, $status): School {
            $school = School::create([
                'npsn' => trim($validated['npsn']),
                'name' => trim($validated['name']),
                'education_level' => $validated['education_level'],
                'district' => trim($validated['district']),
                'city' => trim($validated['city']),
                'address' => trim($validated['address']),
                'pic_name' => isset($validated['pic_name']) && trim($validated['pic_name']) !== '' ? trim($validated['pic_name']) : null,
                'sppg_id' => (int) $validated['sppg_id'],
                'status' => $status,
            ]);

            $school->load('sppgUnit');
            $this->recordActivity(
                $school->sppg_id,
                'Sekolah Baru Ditambahkan',
                "Sekolah {$school->name} (NPSN: {$school->npsn}) terhubung ke {$school->sppgUnit?->name}.",
                'Terverifikasi'
            );

            return $school;
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Sekolah \"{$school->name}\" berhasil didaftarkan!",
                'data' => $school->load('sppgUnit')->loadCount('students'),
            ], 201);
        }

        return redirect()->route('admin.schools')->with('success', "Sekolah \"{$school->name}\" berhasil didaftarkan!");
    }

    /**
     * Menampilkan detail sekolah dalam format JSON untuk form edit.
     */
    public function show(int $id): JsonResponse
    {
        $school = School::with('sppgUnit')->withCount('students')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $school->id,
                'npsn' => $school->npsn,
                'name' => $school->name,
                'education_level' => $school->education_level,
                'district' => $school->district,
                'city' => $school->city,
                'address' => $school->address ?? '',
                'pic_name' => $school->pic_name ?? '',
                'sppg_id' => $school->sppg_id,
                'status' => $school->status,
            ],
        ]);
    }

    /**
     * Memperbarui data sekolah mitra di database.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $school = School::findOrFail($id);

        $validated = $request->validate([
            'npsn' => ['required', 'string', 'max:12', Rule::unique('schools', 'npsn')->ignore($school->id)],
            'name' => ['required', 'string', 'max:120'],
            'education_level' => ['required', Rule::in(['SD', 'SMP', 'SMA'])],
            'district' => ['required', 'string', 'max:80'],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string'],
            'pic_name' => ['nullable', 'string', 'max:100'],
            'sppg_id' => ['required', 'integer', 'exists:sppg_units,id'],
            'status' => ['required', 'string'],
        ]);

        $status = $this->normalizeStatus($validated['status']);

        DB::transaction(function () use ($school, $validated, $status): void {
            $school->update([
                'npsn' => trim($validated['npsn']),
                'name' => trim($validated['name']),
                'education_level' => $validated['education_level'],
                'district' => trim($validated['district']),
                'city' => trim($validated['city']),
                'address' => trim($validated['address']),
                'pic_name' => isset($validated['pic_name']) && trim($validated['pic_name']) !== '' ? trim($validated['pic_name']) : null,
                'sppg_id' => (int) $validated['sppg_id'],
                'status' => $status,
            ]);

            $this->recordActivity(
                $school->sppg_id,
                'Data Sekolah Diperbarui',
                "Sekolah {$school->name} diperbarui oleh admin.",
                'Terverifikasi'
            );
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Sekolah \"{$school->name}\" berhasil diperbarui!",
                'data' => $school->fresh(['sppgUnit'])->loadCount('students'),
            ]);
        }

        return redirect()->route('admin.schools')->with('success', "Sekolah \"{$school->name}\" berhasil diperbarui!");
    }

    /**
     * Menghapus sekolah apabila tidak memiliki siswa atau data operasional yang mengikat.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $school = School::findOrFail($id);

        if ($school->students()->exists() || $school->distributions()->exists() || $school->feedbacks()->exists()) {
            $blockedMsg = 'Sekolah tidak dapat dihapus karena masih memiliki siswa atau data operasional tertaut.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $blockedMsg,
                ], 422);
            }

            return redirect()->route('admin.schools')->with('error', $blockedMsg);
        }

        $schoolName = $school->name;
        $sppgId = $school->sppg_id;

        try {
            DB::transaction(function () use ($school, $schoolName, $sppgId): void {
                $school->delete();
                $this->recordActivity(
                    $sppgId,
                    'Sekolah Dihapus',
                    "Sekolah {$schoolName} dihapus dari data sistem.",
                    'Pemeliharaan'
                );
            });
        } catch (QueryException) {
            $blockedMsg = 'Sekolah tidak dapat dihapus karena masih memiliki siswa atau data operasional tertaut.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $blockedMsg,
                ], 422);
            }

            return redirect()->route('admin.schools')->with('error', $blockedMsg);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Data sekolah \"{$schoolName}\" berhasil dihapus!",
            ]);
        }

        return redirect()->route('admin.schools')->with('success', "Data sekolah \"{$schoolName}\" berhasil dihapus!");
    }

    /**
     * Menormalkan nilai status sekolah dari UI/query menjadi enum database.
     */
    private function normalizeStatus(string $status): string
    {
        return match (strtolower(trim($status))) {
            'active', 'aktif' => 'active',
            'pending', 'proses', 'proses verifikasi' => 'pending',
            default => 'inactive',
        };
    }
}
