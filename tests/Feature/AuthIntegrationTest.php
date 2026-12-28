<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SppgUnit;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function seedSchoolContext(): School
    {
        $sppg = SppgUnit::create([
            'code' => 'SPPG-QA-01',
            'name' => 'SPPG Denpasar Barat 01',
            'region' => 'Kota Denpasar',
            'address' => 'Jl. Gunung Agung No. 45',
            'capacity' => 3000,
            'status' => 'active',
        ]);

        return School::create([
            'npsn' => '50103120',
            'name' => 'SMA Negeri 1 Denpasar',
            'education_level' => 'SMA',
            'district' => 'Denpasar Utara',
            'city' => 'Kota Denpasar',
            'address' => 'Jl. Kamboja No. 4',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);
    }

    public function test_login_happy_path_with_valid_username_and_password(): void
    {
        $user = User::create([
            'username' => 'qa_siswa',
            'email' => 'qa_siswa@sekolah.id',
            'password_hash' => Hash::make('Rahasia123!'),
            'full_name' => 'QA Siswa Uji',
            'role' => 'student',
            'institution' => 'SMA Negeri 1 Denpasar',
            'status' => 'active',
        ]);

        $response = $this->postJson('/login', [
            'username' => 'qa_siswa',
            'password' => 'Rahasia123!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'role' => 'student',
            ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_login_happy_path_with_valid_email_and_nisn(): void
    {
        $school = $this->seedSchoolContext();

        $user = User::create([
            'username' => 'qa_nisn_user',
            'email' => 'qa_nisn@sekolah.id',
            'password_hash' => Hash::make('Rahasia123!'),
            'full_name' => 'QA Siswa NISN',
            'role' => 'student',
            'institution' => $school->name,
            'status' => 'active',
        ]);

        Student::create([
            'user_id' => $user->id,
            'nisn' => '0081234567',
            'name' => 'QA Siswa NISN',
            'school_id' => $school->id,
            'class_name' => 'XI IPA 1',
            'recipient_status' => 'active',
        ]);

        $emailLogin = $this->postJson('/login', [
            'username' => 'qa_nisn@sekolah.id',
            'password' => 'Rahasia123!',
        ]);

        $emailLogin->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'role' => 'student',
            ]);
        $this->assertAuthenticatedAs($user);

        $this->post('/logout');
        $this->assertGuest();

        $nisnLogin = $this->postJson('/login', [
            'username' => '0081234567',
            'password' => 'Rahasia123!',
        ]);

        $nisnLogin->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'role' => 'student',
            ]);
        $this->assertAuthenticatedAs($user);
    }

    public function test_register_happy_path_creates_user_and_student_record(): void
    {
        $school = $this->seedSchoolContext();

        $response = $this->postJson('/register', [
            'school' => $school->name,
            'school_id' => $school->id,
            'nis' => '0098765432',
            'nisn' => '0098765432',
            'class' => 'Kelas 11 (XI IPA 1)',
            'class_name' => 'XI IPA 1',
            'full_name' => 'Alya Registrasi Baru',
            'username' => 'alya_baru',
            'email' => 'alya.baru@sekolah.id',
            'password' => 'SandiAman123',
            'password_confirmation' => 'SandiAman123',
            'confirmPassword' => 'SandiAman123',
        ]);

        $response->assertSuccessful();
        $this->assertDatabaseHas('users', [
            'email' => 'alya.baru@sekolah.id',
        ]);
    }

    public function test_register_rejects_duplicate_email(): void
    {
        $school = $this->seedSchoolContext();

        User::create([
            'username' => 'user_terdaftar',
            'email' => 'terdaftar@sekolah.id',
            'password_hash' => Hash::make('SandiAman123'),
            'full_name' => 'User Terdaftar',
            'role' => 'student',
            'institution' => $school->name,
            'status' => 'active',
        ]);

        $response = $this->postJson('/register', [
            'school' => $school->name,
            'school_id' => $school->id,
            'nis' => '0091112223',
            'nisn' => '0091112223',
            'class' => 'Kelas 11 (XI IPA 1)',
            'class_name' => 'XI IPA 1',
            'full_name' => 'User Duplikat',
            'username' => 'user_duplikat',
            'email' => 'terdaftar@sekolah.id',
            'password' => 'SandiAman123',
            'password_confirmation' => 'SandiAman123',
            'confirmPassword' => 'SandiAman123',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_register_rejects_password_shorter_than_8_characters(): void
    {
        $school = $this->seedSchoolContext();

        $response = $this->postJson('/register', [
            'school' => $school->name,
            'school_id' => $school->id,
            'nis' => '0093334445',
            'nisn' => '0093334445',
            'class' => 'Kelas 11 (XI IPA 1)',
            'class_name' => 'XI IPA 1',
            'full_name' => 'User Sandi Pendek',
            'username' => 'sandi_pendek',
            'email' => 'sandi.pendek@sekolah.id',
            'password' => '12345',
            'password_confirmation' => '12345',
            'confirmPassword' => '12345',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_login_rate_limiting_blocks_brute_force_attempts(): void
    {
        User::create([
            'username' => 'target_bruteforce',
            'email' => 'target@sekolah.id',
            'password_hash' => Hash::make('Rahasia123!'),
            'full_name' => 'Target Brute Force',
            'role' => 'student',
            'status' => 'active',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $response = $this->postJson('/login', [
                'username' => 'target_bruteforce',
                'password' => 'SalahTerus'.$attempt,
            ]);

            $response->assertStatus(401);
        }

        $blockedResponse = $this->postJson('/login', [
            'username' => 'target_bruteforce',
            'password' => 'SalahTerus6',
        ]);

        $blockedResponse->assertStatus(429);
    }
}
