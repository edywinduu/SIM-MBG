<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SppgUnit;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSchoolClassTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_add_and_delete_school_classes(): void
    {
        $this->withoutMiddleware();

        $admin = $this->createAdminUser();
        $sppg = $this->createSppgUnit();
        $school = School::create([
            'npsn' => '50109901',
            'name' => 'SMA Negeri Test',
            'education_level' => 'SMA',
            'district' => 'Denpasar Timur',
            'city' => 'Denpasar',
            'address' => 'Jl. Pendidikan No. 1',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);

        $storeResponse = $this->actingAs($admin)->postJson(route('admin.schools.classes.store', $school->id), [
            'name' => 'X IPA 2',
        ]);

        $storeResponse->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'X IPA 2',
                    'students_count' => 0,
                ],
                'classes_count' => 1,
            ]);

        $classId = (int) $storeResponse->json('data.id');

        $listResponse = $this->actingAs($admin)->getJson(route('admin.schools.classes.index', $school->id));
        $listResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonFragment(['name' => 'X IPA 2']);

        $deleteResponse = $this->actingAs($admin)->deleteJson(route('admin.schools.classes.destroy', [
            'id' => $school->id,
            'classId' => $classId,
        ]));

        $deleteResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'classes_count' => 0,
            ]);

        $this->assertDatabaseMissing('classes', ['id' => $classId]);
    }

    public function test_admin_cannot_delete_class_that_has_students(): void
    {
        $this->withoutMiddleware();

        $admin = $this->createAdminUser();
        $sppg = $this->createSppgUnit();
        $school = School::create([
            'npsn' => '50109902',
            'name' => 'SMP Negeri Test',
            'education_level' => 'SMP',
            'district' => 'Denpasar Barat',
            'city' => 'Denpasar',
            'address' => 'Jl. Merdeka No. 2',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);

        $schoolClass = SchoolClass::create([
            'school_id' => $school->id,
            'name' => 'VII A',
        ]);

        Student::create([
            'nisn' => '0099887766',
            'name' => 'Siswa Uji Kelas',
            'school_id' => $school->id,
            'class_id' => $schoolClass->id,
            'recipient_status' => 'active',
        ]);

        $response = $this->actingAs($admin)->deleteJson(route('admin.schools.classes.destroy', [
            'id' => $school->id,
            'classId' => $schoolClass->id,
        ]));

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertDatabaseHas('classes', ['id' => $schoolClass->id]);
    }

    public function test_creating_school_seeds_default_classes(): void
    {
        $this->withoutMiddleware();

        $admin = $this->createAdminUser();
        $sppg = $this->createSppgUnit();

        $response = $this->actingAs($admin)->postJson(route('admin.schools.store'), [
            'npsn' => '50109903',
            'name' => 'SD Negeri Baru',
            'education_level' => 'SD',
            'district' => 'Denpasar Selatan',
            'city' => 'Denpasar',
            'address' => 'Jl. Raya Sesetan',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        $school = School::where('npsn', '50109903')->firstOrFail();
        $this->assertSame(6, $school->classes()->count());
        $this->assertDatabaseHas('classes', [
            'school_id' => $school->id,
            'name' => 'Kelas 1',
        ]);
    }

    private function createAdminUser(): User
    {
        return User::create([
            'username' => 'admin_school_class_'.uniqid(),
            'email' => 'admin_'.uniqid().'@sim-mbg.test',
            'password_hash' => bcrypt('password'),
            'full_name' => 'Admin Test',
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    private function createSppgUnit(): SppgUnit
    {
        return SppgUnit::firstOrCreate(
            ['code' => 'SPPG-CLS-01'],
            [
                'name' => 'SPPG Test Kelas',
                'region' => 'Denpasar',
                'capacity' => 1000,
                'status' => 'active',
            ]
        );
    }
}
