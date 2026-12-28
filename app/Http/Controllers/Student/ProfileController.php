<?php

namespace App\Http\Controllers\Student;

use App\Models\Allergen;
use App\Models\SppgUnit;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class ProfileController extends BaseStudentController
{
    /**
     * Menampilkan halaman profil siswa.
     */
    public function index(): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        $student = $this->resolveStudent($user);
        $school = $this->resolveSchool($student, $user);

        $sppgUnit = $school?->sppgUnit ?? SppgUnit::first();

        $studentAllergies = [];
        $medicalNotes = '';
        if ($student) {
            $allergies = $student->allergies;
            $studentAllergies = $allergies->pluck('name')->toArray();
            $medicalNotes = $allergies->first(fn ($a) => ! empty($a->pivot?->medical_notes))?->pivot?->medical_notes ?? '';
        }

        return view('student.profile', compact(
            'user',
            'student',
            'school',
            'sppgUnit',
            'studentAllergies',
            'medicalNotes'
        ));
    }

    /**
     * Memperbarui data preferensi alergi & catatan medis siswa.
     */
    public function updateAllergies(Request $request): JsonResponse
    {
        $student = $this->resolveStudent(Auth::user());

        if (! $student) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data profil siswa tidak ditemukan.',
            ], 403);
        }

        $request->validate([
            'allergens' => 'nullable|array',
            'allergens.*' => 'string|max:50',
            'medical_notes' => 'nullable|string|max:1000',
        ], [
            'allergens.array' => 'Format daftar alergi tidak valid.',
            'allergens.*.string' => 'Setiap item alergi harus berupa teks.',
            'allergens.*.max' => 'Nama alergi maksimal 50 karakter.',
            'medical_notes.string' => 'Catatan medis harus berupa teks.',
            'medical_notes.max' => 'Catatan medis maksimal 1.000 karakter.',
        ]);

        $selectedAllergens = $request->input('allergens', []);
        $medicalNotes = $request->input('medical_notes', '');

        // Sinkronisasi alergen menggunakan sync()
        $syncData = [];
        $normalizedAllergens = [];
        if (! empty($selectedAllergens)) {
            foreach ($selectedAllergens as $allergenName) {
                $trimmedName = trim((string) $allergenName);
                if ($trimmedName === '') {
                    continue;
                }

                $allergen = Allergen::findOrCreateCaseInsensitive($trimmedName);
                $normalizedAllergens[] = $allergen->name;
                $syncData[$allergen->id] = [
                    'medical_notes' => $medicalNotes,
                    'verification_status' => 'active',
                    'verified_by' => null,
                ];
            }
        }

        $student->allergies()->sync($syncData);
        $student->unsetRelation('allergies');
        $student->load('allergies');

        // Evaluasi ulang status konsumsi pada pilihan menu aktif/mendatang milik siswa
        $upcomingSelections = $student->selections()
            ->with(['menu.allergens', 'schedule'])
            ->whereHas('schedule', fn ($query) => $query->whereDate('date', '>=', today()))
            ->get();

        foreach ($upcomingSelections as $selection) {
            if (! $selection->menu) {
                continue;
            }

            $evaluation = $selection->menu->evaluateAllergyForStudent($student);
            $newStatus = $evaluation['has_allergy_conflict'] ? 'medical_review' : 'active';
            if ($selection->consumption_status !== $newStatus) {
                $selection->update(['consumption_status' => $newStatus]);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Data preferensi alergi berhasil diperbarui!',
            'allergies' => array_values(array_unique($normalizedAllergens)),
            'medical_notes' => $medicalNotes,
        ]);
    }

    /**
     * Memperbarui nama profil siswa (full_name di users dan name di students).
     */
    public function updateName(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|min:2|max:255',
        ], [
            'name.required' => 'Nama profil wajib diisi.',
            'name.string' => 'Nama profil harus berupa teks.',
            'name.min' => 'Nama profil minimal 2 karakter.',
            'name.max' => 'Nama profil maksimal 255 karakter.',
        ]);

        $user = Auth::user();
        $newName = trim($request->input('name'));

        if ($user) {
            $user->update([
                'full_name' => $newName,
            ]);

            $student = Student::where('user_id', $user->id)->first();
            if ($student) {
                $student->update([
                    'name' => $newName,
                ]);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => "Nama profil berhasil diubah menjadi \"{$newName}\"!",
            'name' => $newName,
        ]);
    }

    /**
     * Memperbarui username akun siswa.
     */
    public function updateUsername(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sesi pengguna tidak ditemukan.',
            ], 401);
        }

        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.string' => 'Username harus berupa teks.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.max' => 'Username maksimal 50 karakter.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung (-), dan garis bawah (_).',
            'username.unique' => 'Username tersebut sudah digunakan oleh pengguna lain.',
        ]);

        $newUsername = trim($validated['username']);
        $user->update([
            'username' => $newUsername,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Username berhasil diubah menjadi \"{$newUsername}\"!",
            'username' => $newUsername,
        ]);
    }

    /**
     * Mengunggah dan memperbarui foto profil siswa.
     */
    public function updateAvatar(Request $request): JsonResponse
    {
        $uploadedFile = $request->file('avatar');
        if ($uploadedFile && ! $uploadedFile->isValid()) {
            $errorCode = $uploadedFile->getError();
            $message = in_array($errorCode, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? 'Ukuran foto terlalu besar. Maksimal ukuran foto adalah 2 MB.'
                : 'Berkas foto gagal diunggah ke server. Silakan coba lagi dengan berkas gambar lain.';

            return response()->json([
                'status' => 'error',
                'message' => $message,
                'errors' => [
                    'avatar' => [$message],
                ],
            ], 422);
        }

        $request->validate([
            'avatar' => 'required|file|image|mimes:jpeg,png,jpg,webp|max:2048',
        ], [
            'avatar.required' => 'Silakan pilih berkas foto profil terlebih dahulu.',
            'avatar.uploaded' => 'Ukuran foto terlalu besar atau proses unggah gagal. Maksimal ukuran foto adalah 2 MB.',
            'avatar.file' => 'Berkas yang diunggah tidak valid.',
            'avatar.image' => 'Berkas harus berupa gambar yang valid (JPEG, PNG, JPG, atau WEBP).',
            'avatar.mimes' => 'Format foto tidak didukung. Gunakan format JPEG, PNG, JPG, atau WEBP.',
            'avatar.max' => 'Ukuran foto terlalu besar. Maksimal ukuran foto adalah 2 MB.',
        ]);

        $student = $this->resolveStudent(Auth::user());

        if (! $student) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data profil siswa tidak ditemukan.',
            ], 403);
        }

        if ($request->hasFile('avatar')) {
            try {
                $file = $request->file('avatar');
                $filename = 'avatar_'.$student->id.'_'.time().'.'.$file->getClientOriginalExtension();
                $path = Storage::disk('public')->putFileAs('avatars', $file, $filename);

                if (! is_string($path) || $path === '') {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Gagal menyimpan foto profil ke penyimpanan server.',
                    ], 500);
                }

                $oldPicture = $student->profile_picture;
                if (is_string($oldPicture) && str_starts_with($oldPicture, 'avatars/')) {
                    Storage::disk('public')->delete($oldPicture);
                }

                $student->update([
                    'profile_picture' => $path,
                ]);

                return response()->json([
                    'status' => 'success',
                    'message' => 'Foto profil berhasil diperbarui!',
                    'avatar_url' => asset('storage/'.$path),
                ]);
            } catch (Throwable) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Terjadi kesalahan saat menyimpan foto profil. Silakan coba lagi.',
                ], 500);
            }
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Tidak ada berkas gambar yang diunggah.',
        ], 400);
    }
}
