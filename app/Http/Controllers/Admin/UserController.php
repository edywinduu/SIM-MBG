<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends BaseAdminController
{
    /**
     * Menampilkan daftar akun pengguna dengan pencarian, filter peran/status, paginasi, dan rekap KPI.
     */
    public function index(Request $request): View|JsonResponse
    {
        $search = trim((string) $request->input('search', ''));
        $roleFilter = trim((string) $request->input('role', ''));
        $statusFilter = trim((string) $request->input('status', ''));

        $query = User::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('institution', 'like', "%{$search}%");
            });
        }

        if ($roleFilter !== '') {
            $normalizedRole = $this->normalizeRole($roleFilter);
            if ($normalizedRole !== null) {
                $query->where('role', $normalizedRole);
            }
        }

        if ($statusFilter !== '') {
            $query->where('status', $this->normalizeStatus($statusFilter));
        }

        $users = $query->orderByDesc('id')->paginate(6)->withQueryString();

        $recap = [
            'total' => User::count(),
            'admin' => User::where('role', 'admin')->count(),
            'sppg' => User::where('role', 'sppg')->count(),
            'student' => User::where('role', 'student')->count(),
        ];

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'recap' => $recap,
                'users' => $users->items(),
                'current_user_id' => Auth::id(),
                'pagination' => [
                    'current_page' => $users->currentPage(),
                    'last_page' => $users->lastPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                    'from' => $users->firstItem() ?? 0,
                    'to' => $users->lastItem() ?? 0,
                ],
            ]);
        }

        return view('admin.users', compact(
            'users',
            'recap',
            'search',
            'roleFilter',
            'statusFilter'
        ));
    }

    /**
     * Menyimpan akun pengguna baru ke database dengan hashing password.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'role' => ['required', 'string', Rule::in(['admin', 'sppg', 'student', 'Admin', 'Petugas SPPG', 'Siswa', 'siswa'])],
            'institution' => ['nullable', 'string', 'max:150'],
            'status' => ['required', 'string'],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
        ]);

        $role = $this->normalizeRole($validated['role']) ?? 'student';
        $status = $this->normalizeStatus($validated['status']);
        $plainPassword = isset($validated['password']) && $validated['password'] !== ''
            ? $validated['password']
            : 'password123';

        $user = DB::transaction(function () use ($validated, $role, $status, $plainPassword): User {
            $user = User::create([
                'full_name' => trim($validated['full_name']),
                'username' => trim($validated['username']),
                'email' => trim($validated['email']),
                'role' => $role,
                'institution' => isset($validated['institution']) && trim($validated['institution']) !== '' ? trim($validated['institution']) : null,
                'status' => $status,
                'password_hash' => Hash::make($plainPassword),
            ]);

            $this->recordActivity(
                null,
                'Pengguna Baru Ditambahkan',
                "Akun baru @{$user->username} ({$user->role}) didaftarkan oleh admin.",
                'Terverifikasi'
            );

            return $user;
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Pengguna \"{$user->full_name}\" berhasil didaftarkan!",
                'data' => $user,
            ], 201);
        }

        return redirect()->route('admin.users')->with('success', "Pengguna \"{$user->full_name}\" berhasil didaftarkan!");
    }

    /**
     * Menampilkan detail akun pengguna dalam format JSON untuk form edit.
     */
    public function show(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'full_name' => $user->full_name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
                'institution' => $user->institution ?? '',
                'status' => $user->status,
            ],
        ]);
    }

    /**
     * Memperbarui data akun pengguna di database.
     */
    public function update(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'string', Rule::in(['admin', 'sppg', 'student', 'Admin', 'Petugas SPPG', 'Siswa', 'siswa'])],
            'institution' => ['nullable', 'string', 'max:150'],
            'status' => ['required', 'string'],
            'password' => ['nullable', 'string', 'min:6', 'max:100'],
        ]);

        $role = $this->normalizeRole($validated['role']) ?? $user->role;
        $status = $this->normalizeStatus($validated['status']);

        DB::transaction(function () use ($user, $validated, $role, $status): void {
            $payload = [
                'full_name' => trim($validated['full_name']),
                'username' => trim($validated['username']),
                'email' => trim($validated['email']),
                'role' => $role,
                'institution' => isset($validated['institution']) && trim($validated['institution']) !== '' ? trim($validated['institution']) : null,
                'status' => $status,
            ];

            if (! empty($validated['password'])) {
                $payload['password_hash'] = Hash::make($validated['password']);
            }

            $user->update($payload);

            $this->recordActivity(
                null,
                'Data Pengguna Diperbarui',
                "Akun @{$user->username} diperbarui oleh admin.",
                'Terverifikasi'
            );
        });

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Pengguna \"{$user->full_name}\" berhasil diperbarui!",
                'data' => $user->fresh(),
            ]);
        }

        return redirect()->route('admin.users')->with('success', "Pengguna \"{$user->full_name}\" berhasil diperbarui!");
    }

    /**
     * Menghapus akun pengguna dengan perlindungan terhadap penghapusan akun sendiri.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            $selfMsg = 'Anda tidak dapat menghapus akun Anda sendiri.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $selfMsg,
                ], 422);
            }

            return redirect()->route('admin.users')->with('error', $selfMsg);
        }

        $userName = $user->full_name;
        $username = $user->username;

        try {
            DB::transaction(function () use ($user, $username): void {
                $user->delete();
                $this->recordActivity(
                    null,
                    'Pengguna Dihapus',
                    "Akun @{$username} dihapus oleh admin.",
                    'Pemeliharaan'
                );
            });
        } catch (QueryException) {
            $blockedMsg = 'Akun pengguna tidak dapat dihapus karena masih tertaut dengan data operasional.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $blockedMsg,
                ], 422);
            }

            return redirect()->route('admin.users')->with('error', $blockedMsg);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Data pengguna \"{$userName}\" berhasil dihapus!",
            ]);
        }

        return redirect()->route('admin.users')->with('success', "Data pengguna \"{$userName}\" berhasil dihapus!");
    }

    /**
     * Menormalkan nilai role dari UI/query menjadi enum database.
     */
    private function normalizeRole(string $role): ?string
    {
        return match (strtolower(trim($role))) {
            'admin', 'administrator' => 'admin',
            'sppg', 'petugas sppg', 'petugas_sppg' => 'sppg',
            'student', 'siswa' => 'student',
            default => null,
        };
    }

    /**
     * Menormalkan nilai status akun dari UI/query menjadi enum database.
     */
    private function normalizeStatus(string $status): string
    {
        return match (strtolower(trim($status))) {
            'active', 'aktif' => 'active',
            default => 'inactive',
        };
    }
}
