<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SppgUnit;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private function seedActiveSchool(): School
    {
        $sppg = SppgUnit::create([
            'code' => 'SPPG-REG-01',
            'name' => 'SPPG Denpasar 01',
            'region' => 'Kota Denpasar',
            'address' => 'Jl. Gunung Agung No. 45',
            'capacity' => 3000,
            'status' => 'active',
        ]);

        return School::create([
            'npsn' => '50103120',
            'name' => 'SMP Negeri 1 Denpasar',
            'education_level' => 'SMP',
            'district' => 'Denpasar Barat',
            'city' => 'Kota Denpasar',
            'address' => 'Jl. Surapati No. 2',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);
    }

    private function seedUnclaimedStudent(School $school, array $overrides = []): Student
    {
        $className = $overrides['class_name'] ?? 'VIII A';
        unset($overrides['class_name']);

        $schoolClass = SchoolClass::firstOrCreate([
            'school_id' => $overrides['school_id'] ?? $school->id,
            'name' => $className,
        ]);

        return Student::create(array_merge([
            'user_id' => null,
            'nisn' => '0098765432',
            'name' => 'Alya Putri',
            'birth_date' => '2011-05-14',
            'school_id' => $school->id,
            'class_id' => $schoolClass->id,
            'recipient_status' => 'active',
        ], $overrides));
    }

    public function test_register_page_renders_only_nisn_and_birth_date_on_step_1(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk()
            ->assertSee('name="nisn"', false)
            ->assertSee('name="birth_date"', false)
            ->assertDontSee('name="school_id"', false)
            ->assertDontSee('name="full_name"', false)
            ->assertDontSee('name="class_name"', false)
            ->assertSee(route('register'), false)
            ->assertSee(route('register.verify'), false)
            ->assertSee(route('login'), false);
    }

    public function test_step_1_verify_succeeds_when_nisn_and_birth_date_match(): void
    {
        $school = $this->seedActiveSchool();
        $this->seedUnclaimedStudent($school);

        $response = $this->withSession(['_token' => 'test-token'])
            ->withHeader('X-CSRF-TOKEN', 'test-token')
            ->postJson(route('register.verify'), [
                'nisn' => '0098765432',
                'birth_date' => '2011-05-14',
            ]);

        $response->assertOk()
            ->assertJson([
                'status' => 'success',
                'data' => [
                    'name' => 'Alya Putri',
                    'school' => $school->name,
                    'class_name' => 'VIII A',
                ],
            ]);
    }

    public function test_step_1_verify_blocks_when_mismatch_or_already_claimed(): void
    {
        $school = $this->seedActiveSchool();
        $this->seedUnclaimedStudent($school);

        $mismatch = $this->withSession(['_token' => 'test-token'])
            ->withHeader('X-CSRF-TOKEN', 'test-token')
            ->postJson(route('register.verify'), [
                'nisn' => '0098765432',
                'birth_date' => '2011-05-15',
            ]);
        $mismatch->assertStatus(422)
            ->assertJsonValidationErrors(['birth_date']);

        $notFound = $this->withSession(['_token' => 'test-token'])
            ->withHeader('X-CSRF-TOKEN', 'test-token')
            ->postJson(route('register.verify'), [
                'nisn' => '0000000000',
                'birth_date' => '2011-05-14',
            ]);
        $notFound->assertStatus(422)
            ->assertJsonValidationErrors(['nisn']);

        $claimedUser = User::create([
            'username' => 'sudah_diklaim',
            'email' => 'claimed@sekolah.id',
            'password_hash' => Hash::make('Rahasia123!'),
            'full_name' => 'Siswa Klaim',
            'role' => 'student',
            'institution' => $school->name,
            'status' => 'active',
        ]);

        $this->seedUnclaimedStudent($school, [
            'user_id' => $claimedUser->id,
            'nisn' => '0098765488',
        ]);

        $alreadyClaimed = $this->withSession(['_token' => 'test-token'])
            ->withHeader('X-CSRF-TOKEN', 'test-token')
            ->postJson(route('register.verify'), [
                'nisn' => '0098765488',
                'birth_date' => '2011-05-14',
            ]);
        $alreadyClaimed->assertStatus(422)
            ->assertJsonValidationErrors(['nisn']);
    }

    public function test_student_can_claim_unclaimed_master_record_via_json(): void
    {
        $school = $this->seedActiveSchool();
        $student = $this->seedUnclaimedStudent($school);

        $response = $this->postJson(route('register'), [
            'nisn' => '0098765432',
            'birth_date' => '2011-05-14',
            'username' => 'alya_putri',
            'email' => 'alya.putri@sekolah.id',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
        ]);

        $response->assertCreated()
            ->assertJson([
                'status' => 'success',
                'role' => 'student',
                'redirect' => route('student.dashboard'),
                'redirect_url' => route('student.dashboard'),
                'data' => [
                    'student_id' => $student->id,
                    'username' => 'alya_putri',
                    'full_name' => 'Alya Putri',
                    'email' => 'alya.putri@sekolah.id',
                    'nisn' => '0098765432',
                    'school' => $school->name,
                    'class_name' => 'VIII A',
                    'role' => 'student',
                ],
            ]);

        $user = User::where('username', 'alya_putri')->first();
        $this->assertNotNull($user);
        $this->assertSame('student', $user->role);
        $this->assertSame('Alya Putri', $user->full_name);
        $this->assertSame($school->name, $user->institution);
        $this->assertTrue(Hash::check('Rahasia123!', $user->password_hash));

        $student->refresh();
        $this->assertSame($user->id, $student->user_id);
        $this->assertSame(1, Student::count());

        $this->assertDatabaseHas('activity_logs', [
            'sppg_id' => $school->sppg_id,
            'title' => 'Aktivasi Akun Siswa',
            'status' => 'Terverifikasi',
        ]);

        $this->assertAuthenticatedAs($user);
    }

    public function test_student_can_claim_account_via_standard_form_submit(): void
    {
        $school = $this->seedActiveSchool();
        $student = $this->seedUnclaimedStudent($school, [
            'nisn' => '0098765433',
            'name' => 'Made Bagus',
            'birth_date' => '2011-11-03',
            'class_name' => 'VII B',
        ]);

        $response = $this->post(route('register'), [
            'nisn' => '0098765433',
            'birth_date' => '2011-11-03',
            'username' => 'made_bagus',
            'email' => 'made.bagus@sekolah.id',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
        ]);

        $response->assertRedirect(route('student.dashboard'));

        $user = User::where('username', 'made_bagus')->first();
        $this->assertNotNull($user);
        $this->assertAuthenticatedAs($user);

        $student->refresh();
        $this->assertSame($user->id, $student->user_id);
    }

    public function test_claim_fails_when_birth_date_does_not_match(): void
    {
        $school = $this->seedActiveSchool();
        $student = $this->seedUnclaimedStudent($school);

        $response = $this->postJson(route('register'), [
            'nisn' => '0098765432',
            'birth_date' => '2011-05-15',
            'username' => 'impostor_user',
            'email' => 'impostor@sekolah.id',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['birth_date']);

        $this->assertDatabaseMissing('users', ['username' => 'impostor_user']);
        $this->assertNull($student->fresh()->user_id);
        $this->assertGuest();
    }

    public function test_claim_fails_when_student_account_is_already_claimed(): void
    {
        $school = $this->seedActiveSchool();

        $existingUser = User::create([
            'username' => 'pemilik_asli',
            'email' => 'pemilik@sekolah.id',
            'password_hash' => Hash::make('Rahasia123!'),
            'full_name' => 'Alya Putri',
            'role' => 'student',
            'institution' => $school->name,
            'status' => 'active',
        ]);

        $this->seedUnclaimedStudent($school, [
            'user_id' => $existingUser->id,
        ]);

        $response = $this->postJson(route('register'), [
            'nisn' => '0098765432',
            'birth_date' => '2011-05-14',
            'username' => 'klaim_kedua',
            'email' => 'klaim.kedua@sekolah.id',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nisn']);

        $this->assertDatabaseMissing('users', ['username' => 'klaim_kedua']);
        $this->assertGuest();
    }

    public function test_deleting_user_sets_student_user_id_to_null_and_allows_reclaim(): void
    {
        $school = $this->seedActiveSchool();

        $oldUser = User::create([
            'username' => 'akun_lama',
            'email' => 'lama@sekolah.id',
            'password_hash' => Hash::make('Rahasia123!'),
            'full_name' => 'Alya Putri',
            'role' => 'student',
            'institution' => $school->name,
            'status' => 'active',
        ]);

        $student = $this->seedUnclaimedStudent($school, [
            'user_id' => $oldUser->id,
        ]);

        $oldUser->delete();

        $student->refresh();
        $this->assertNull($student->user_id);
        $this->assertSame('0098765432', $student->nisn);
        $this->assertSame('Alya Putri', $student->name);

        $response = $this->postJson(route('register'), [
            'nisn' => '0098765432',
            'birth_date' => '2011-05-14',
            'username' => 'akun_baru',
            'email' => 'baru@sekolah.id',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
        ]);

        $response->assertCreated();
        $newUser = User::where('username', 'akun_baru')->first();
        $this->assertNotNull($newUser);
        $this->assertSame($newUser->id, $student->fresh()->user_id);
    }

    public function test_unique_constraint_prevents_one_user_claiming_two_students(): void
    {
        $school = $this->seedActiveSchool();

        $user = User::create([
            'username' => 'single_user',
            'email' => 'single@sekolah.id',
            'password_hash' => Hash::make('Rahasia123!'),
            'full_name' => 'Alya Putri',
            'role' => 'student',
            'institution' => $school->name,
            'status' => 'active',
        ]);

        $this->seedUnclaimedStudent($school, [
            'user_id' => $user->id,
            'nisn' => '0098765432',
        ]);

        $this->expectException(QueryException::class);

        $this->seedUnclaimedStudent($school, [
            'user_id' => $user->id,
            'nisn' => '0098765499',
            'name' => 'Siswa Lain',
        ]);
    }

    public function test_authenticated_user_is_redirected_from_register_page(): void
    {
        $user = User::create([
            'username' => 'logged_in_student',
            'email' => 'logged_in@sekolah.id',
            'password_hash' => Hash::make('Rahasia123!'),
            'full_name' => 'Sudah Login',
            'role' => 'student',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get(route('register'))
            ->assertRedirect(route('dashboard'));
    }
}
