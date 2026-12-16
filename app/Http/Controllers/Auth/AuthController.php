<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $rememberedUser = $request->cookie('remembered_username', '');

        return view('auth.login', compact('rememberedUser'));
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        $schools = School::orderBy('name')->get(['id', 'name', 'education_level']);

        return view('auth.register', compact('schools'));
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'school' => ['required', 'string', 'max:150'],
            'nis' => ['required', 'string', 'max:12'],
            'class' => ['required', 'string', 'max:20'],
            'username' => ['required', 'string', 'max:50', 'unique:users,username'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:100'],
            'confirmPassword' => ['required', 'string', 'same:password'],
        ], [
            'school.required' => 'Asal sekolah wajib dipilih.',
            'nis.required' => 'Nomor Induk Siswa (NIS) wajib diisi.',
            'nis.max' => 'Nomor Induk Siswa (NIS) maksimal 12 karakter.',
            'class.required' => 'Kelas wajib dipilih.',
            'class.max' => 'Nama kelas maksimal 20 karakter.',
            'username.required' => 'Nama Pengguna (username) wajib diisi.',
            'username.max' => 'Nama Pengguna maksimal 50 karakter.',
            'username.unique' => 'Nama Pengguna sudah digunakan. Silakan pilih yang lain.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'confirmPassword.required' => 'Konfirmasi kata sandi wajib diisi.',
            'confirmPassword.same' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $school = School::where('name', trim($validated['school']))->first();
        if (! $school) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Sekolah yang dipilih tidak ditemukan di sistem.',
                ], 422);
            }

            return back()->withErrors(['school' => 'Sekolah yang dipilih tidak ditemukan di sistem.'])->withInput();
        }

        $nisn = trim($validated['nis']);
        $existingStudent = Student::where('nisn', $nisn)->first();
        if ($existingStudent && ! empty($existingStudent->user_id)) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Nomor Induk Siswa (NIS) sudah terdaftar pada akun lain.',
                ], 422);
            }

            return back()->withErrors(['nis' => 'Nomor Induk Siswa (NIS) sudah terdaftar pada akun lain.'])->withInput();
        }

        $username = trim($validated['username']);
        $email = trim($validated['email']);
        $className = trim($validated['class']);

        [$user, $student] = DB::transaction(function () use ($username, $email, $validated, $school, $nisn, $className, $existingStudent) {
            $user = User::create([
                'username' => $username,
                'email' => $email,
                'password_hash' => Hash::make($validated['password']),
                'full_name' => $username,
                'role' => 'student',
                'institution' => $school->name,
                'status' => 'active',
            ]);

            if ($existingStudent) {
                $existingStudent->update([
                    'user_id' => $user->id,
                    'school_id' => $school->id,
                    'class_name' => $className,
                    'recipient_status' => 'active',
                ]);
                $student = $existingStudent;
            } else {
                $student = Student::create([
                    'user_id' => $user->id,
                    'nisn' => $nisn,
                    'name' => $username,
                    'school_id' => $school->id,
                    'class_name' => $className,
                    'recipient_status' => 'active',
                ]);
            }

            return [$user, $student];
        });

        Auth::login($user, false);
        $request->session()->regenerate();

        $targetUrl = $this->redirectPathForUser($user);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Pendaftaran berhasil!',
                'role' => $user->role,
                'redirect' => $targetUrl,
                'redirect_url' => $targetUrl,
                'data' => [
                    'id' => $user->id,
                    'student_id' => $student->id,
                    'username' => $user->username,
                    'full_name' => $user->full_name,
                    'school' => $school->name,
                    'nis' => $student->nisn,
                    'class' => $student->class_name,
                    'email' => $user->email,
                    'role' => $user->role,
                ],
            ], 201);
        }

        return redirect()->intended($targetUrl);
    }

    public function showDemo()
    {
        $demoAccounts = [
            'student' => $this->resolveDemoUser('student'),
            'sppg' => $this->resolveDemoUser('sppg'),
            'admin' => $this->resolveDemoUser('admin'),
        ];

        return view('auth.demo', compact('demoAccounts'));
    }

    public function demoLogin(Request $request)
    {
        $validated = $request->validate([
            'role' => ['required', 'string', 'in:student,sppg,admin'],
        ]);

        $user = $this->resolveDemoUser($validated['role']);

        if (! $user) {
            return back()->withErrors([
                'demo' => 'Akun demo untuk peran tersebut belum tersedia. Jalankan seeder database terlebih dahulu.',
            ]);
        }

        Auth::login($user, false);
        $request->session()->regenerate();

        return redirect()->intended($this->redirectPathForUser($user));
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'remember' => ['nullable'],
            'rememberMe' => ['nullable'],
            'remember_me' => ['nullable'],
        ]);

        $remember = $request->boolean('remember')
            || $request->boolean('rememberMe')
            || $request->boolean('remember_me');

        $identifier = $credentials['username'];
        $user = User::where('username', $identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (! $user) {
            $student = Student::where('nisn', $identifier)->first();
            if ($student?->user_id) {
                $user = $student->user ?? User::find($student->user_id);
            }
        }

        $passwordMatches = false;
        if ($user && ! empty($user->password_hash)) {
            if (Hash::check($credentials['password'], $user->password_hash)) {
                $passwordMatches = true;
            } elseif ($credentials['password'] === $user->password_hash) {
                $passwordMatches = true;
                $user->password_hash = Hash::make($credentials['password']);
                $user->save();
            }
        }

        if ($user && $passwordMatches) {
            if ($user->status === 'inactive') {
                if ($request->wantsJson()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Akun tidak aktif.',
                    ], 403);
                }

                return back()->withErrors(['username' => 'Akun tidak aktif.']);
            }

            if ($remember) {
                Auth::login($user, true);
                // Simpan username kredensial ke cookie 30 hari
                Cookie::queue('remembered_username', $identifier, 60 * 24 * 30);
            } else {
                Auth::login($user, false);
                // Hapus recaller cookie & kredensial tersimpan saat remember me dimatikan
                Cookie::queue(Cookie::forget(Auth::getRecallerName()));
                Cookie::queue(Cookie::forget('remembered_username'));

                if (! empty($user->remember_token)) {
                    $user->setRememberToken(null);
                    $user->save();
                }
            }

            $request->session()->regenerate();

            $targetUrl = $this->redirectPathForUser($user);

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Login berhasil.',
                    'role' => $user->role,
                    'redirect' => $targetUrl,
                    'redirect_url' => $targetUrl,
                    'remember' => $remember,
                    'data' => [
                        'id' => $user->id,
                        'username' => $user->username,
                        'full_name' => $user->full_name,
                        'role' => $user->role,
                        'institution' => $user->institution,
                    ],
                ]);
            }

            return redirect()->intended($targetUrl);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Username atau password salah.',
            ], 401);
        }

        return back()->withErrors([
            'username' => 'Username atau password salah.',
        ])->onlyInput('username');
    }

    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            $user->setRememberToken(null);
            $user->save();
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Cookie::queue(Cookie::forget(Auth::getRecallerName()));

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Logout berhasil.',
            ]);
        }

        return redirect()->route('login');
    }

    private function resolveDemoUser(string $role): ?User
    {
        $roleConfig = [
            'student' => [
                'roles' => ['student', 'siswa'],
                'preferredUsername' => 'siswa',
            ],
            'sppg' => [
                'roles' => ['sppg', 'guru', 'petugas'],
                'preferredUsername' => 'pgw.dhio',
            ],
            'admin' => [
                'roles' => ['admin'],
                'preferredUsername' => 'admin',
            ],
        ];

        $config = $roleConfig[$role] ?? null;
        if (! $config) {
            return null;
        }

        $baseQuery = User::query()
            ->where('status', 'active')
            ->whereIn('role', $config['roles']);

        return (clone $baseQuery)
            ->where('username', $config['preferredUsername'])
            ->first()
            ?? $baseQuery->orderBy('id')->first();
    }

    private function redirectPathForUser(User $user): string
    {
        return match (strtolower($user->role ?? '')) {
            'admin' => route('admin.dashboard'),
            'sppg', 'guru', 'petugas' => route('sppg.dashboard'),
            'student', 'siswa' => route('student.dashboard'),
            default => route('dashboard'),
        };
    }
}
