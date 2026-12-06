<?php

namespace App\Http\Controllers\Admin;

use App\Models\ActivityLog;
use App\Models\SppgUnit;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SppgController extends BaseAdminController
{
    /**
     * Menampilkan daftar unit SPPG dengan pencarian, filter wilayah/status, paginasi, dan rekap kapasitas.
     */
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        $regencyFilter = trim((string) $request->input('regency', ''));
        $statusFilter = trim((string) $request->input('status', ''));

        $query = SppgUnit::withCount('schools');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('contact_person', 'like', "%{$search}%");
            });
        }

        if ($regencyFilter !== '') {
            $query->where('region', $regencyFilter);
        }

        if ($statusFilter !== '') {
            $query->where('status', $this->normalizeStatus($statusFilter));
        }

        $sppgUnits = $query->orderByDesc('id')->paginate(6)->withQueryString();

        $recap = [
            'total' => SppgUnit::count(),
            'total_capacity' => (int) SppgUnit::sum('capacity'),
        ];

        $regencies = SppgUnit::query()
            ->select('region')
            ->distinct()
            ->orderBy('region')
            ->pluck('region')
            ->values();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'recap' => $recap,
                'sppg_units' => $sppgUnits->items(),
                'regencies' => $regencies,
                'pagination' => [
                    'current_page' => $sppgUnits->currentPage(),
                    'last_page' => $sppgUnits->lastPage(),
                    'per_page' => $sppgUnits->perPage(),
                    'total' => $sppgUnits->total(),
                    'from' => $sppgUnits->firstItem() ?? 0,
                    'to' => $sppgUnits->lastItem() ?? 0,
                ],
            ]);
        }

        return view('admin.sppg', compact(
            'sppgUnits',
            'recap',
            'regencies',
            'search',
            'regencyFilter',
            'statusFilter'
        ));
    }

    /**
     * Menyimpan unit SPPG baru ke database.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:sppg_units,code'],
            'name' => ['required', 'string', 'max:100'],
            'region' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string'],
            'capacity' => ['required', 'integer', 'min:1'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'string'],
        ]);

        $status = $this->normalizeStatus($validated['status']);

        $sppg = DB::transaction(function () use ($validated, $status): SppgUnit {
            $sppg = SppgUnit::create([
                'code' => trim($validated['code']),
                'name' => trim($validated['name']),
                'region' => trim($validated['region']),
                'address' => trim($validated['address']),
                'capacity' => (int) $validated['capacity'],
                'contact_person' => isset($validated['contact_person']) && trim($validated['contact_person']) !== '' ? trim($validated['contact_person']) : null,
                'phone' => isset($validated['phone']) && trim($validated['phone']) !== '' ? trim($validated['phone']) : null,
                'status' => $status,
            ]);

            $this->recordActivity(
                $sppg->id,
                'Unit SPPG Baru Ditambahkan',
                "Unit SPPG {$sppg->name} ({$sppg->code}) didaftarkan dengan kapasitas {$sppg->capacity} porsi/hari.",
                'Terverifikasi'
            );

            return $sppg;
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Unit SPPG \"{$sppg->name}\" berhasil didaftarkan!",
                'data' => $sppg->loadCount('schools'),
            ], 201);
        }

        return redirect()->route('admin.sppg')->with('success', "Unit SPPG \"{$sppg->name}\" berhasil didaftarkan!");
    }

    /**
     * Menampilkan detail unit SPPG dalam format JSON untuk form edit.
     */
    public function show(int $id): JsonResponse
    {
        $sppg = SppgUnit::withCount('schools')->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $sppg->id,
                'code' => $sppg->code,
                'name' => $sppg->name,
                'region' => $sppg->region,
                'address' => $sppg->address ?? '',
                'capacity' => (int) $sppg->capacity,
                'contact_person' => $sppg->contact_person ?? '',
                'phone' => $sppg->phone ?? '',
                'status' => $sppg->status,
            ],
        ]);
    }

    /**
     * Memperbarui data unit SPPG di database.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $sppg = SppgUnit::findOrFail($id);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('sppg_units', 'code')->ignore($sppg->id)],
            'name' => ['required', 'string', 'max:100'],
            'region' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string'],
            'capacity' => ['required', 'integer', 'min:1'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'string'],
        ]);

        $status = $this->normalizeStatus($validated['status']);

        DB::transaction(function () use ($sppg, $validated, $status): void {
            $sppg->update([
                'code' => trim($validated['code']),
                'name' => trim($validated['name']),
                'region' => trim($validated['region']),
                'address' => trim($validated['address']),
                'capacity' => (int) $validated['capacity'],
                'contact_person' => isset($validated['contact_person']) && trim($validated['contact_person']) !== '' ? trim($validated['contact_person']) : null,
                'phone' => isset($validated['phone']) && trim($validated['phone']) !== '' ? trim($validated['phone']) : null,
                'status' => $status,
            ]);

            $this->recordActivity(
                $sppg->id,
                'Data SPPG Diperbarui',
                "Unit SPPG {$sppg->name} diperbarui oleh admin.",
                $status === 'maintenance' ? 'Pemeliharaan' : 'Terverifikasi'
            );
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Unit SPPG \"{$sppg->name}\" berhasil diperbarui!",
                'data' => $sppg->fresh()->loadCount('schools'),
            ]);
        }

        return redirect()->route('admin.sppg')->with('success', "Unit SPPG \"{$sppg->name}\" berhasil diperbarui!");
    }

    /**
     * Menghapus unit SPPG apabila tidak memiliki sekolah mitra atau data operasional tertaut.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $sppg = SppgUnit::findOrFail($id);

        if (
            $sppg->schools()->exists()
            || $sppg->staff()->exists()
            || $sppg->distributions()->exists()
            || $sppg->schedules()->exists()
            || $sppg->kitchenAudits()->exists()
        ) {
            $blockedMsg = 'Unit SPPG tidak dapat dihapus karena masih memiliki sekolah mitra atau data operasional tertaut.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $blockedMsg,
                ], 422);
            }

            return redirect()->route('admin.sppg')->with('error', $blockedMsg);
        }

        $sppgName = $sppg->name;
        $sppgId = $sppg->id;

        try {
            DB::transaction(function () use ($sppg, $sppgId, $sppgName): void {
                ActivityLog::where('sppg_id', $sppgId)->delete();
                $sppg->delete();

                $remainingSppgId = SppgUnit::query()->value('id');
                if ($remainingSppgId) {
                    $this->recordActivity(
                        $remainingSppgId,
                        'Unit SPPG Dihapus',
                        "Unit SPPG {$sppgName} dihapus dari sistem oleh admin.",
                        'Pemeliharaan'
                    );
                }
            });
        } catch (QueryException) {
            $blockedMsg = 'Unit SPPG tidak dapat dihapus karena masih memiliki sekolah mitra atau data operasional tertaut.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $blockedMsg,
                ], 422);
            }

            return redirect()->route('admin.sppg')->with('error', $blockedMsg);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Unit SPPG \"{$sppgName}\" berhasil dihapus!",
            ]);
        }

        return redirect()->route('admin.sppg')->with('success', "Unit SPPG \"{$sppgName}\" berhasil dihapus!");
    }

    /**
     * Menormalkan nilai status unit SPPG dari UI/query menjadi enum database.
     */
    private function normalizeStatus(string $status): string
    {
        return match (strtolower(trim($status))) {
            'active', 'aktif' => 'active',
            'maintenance', 'pemeliharaan', 'pemeliharaan / audit' => 'maintenance',
            default => 'inactive',
        };
    }
}
