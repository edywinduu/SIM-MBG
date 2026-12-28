<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SppgUnit;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSchoolTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        return User::create([
            'username' => 'admin_school_test',
            'email' => 'admin_school@sim-mbg.test',
            'password_hash' => bcrypt('password123'),
            'full_name' => 'Admin Sekolah Penguji',
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    private function createSppg(): SppgUnit
    {
        return SppgUnit::create([
            'code' => 'SPPG-DPS-01',
            'name' => 'SPPG Denpasar Barat 01',
            'region' => 'Kota Denpasar',
            'address' => 'Jl. Gunung Agung No. 45',
            'capacity' => 3500,
            'contact_person' => 'I Wayan Sudarma',
            'phone' => '081234567891',
            'status' => 'active',
        ]);
    }

    public function test_admin_can_view_school_page_with_data_and_kpi(): void
    {
        $admin = $this->createAdminUser();
        $sppg = $this->createSppg();

        School::create([
            'npsn' => '50103120',
            'name' => 'SMA Negeri 1 Denpasar',
            'education_level' => 'SMA',
            'district' => 'Denpasar Utara',
            'city' => 'Kota Denpasar',
            'address' => 'Jl. Kamboja No. 4',
            'pic_name' => 'I Made Sukra',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.schools'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.schools');
        $response->assertViewHas('schools');
        $response->assertViewHas('recap');
        $response->assertViewHas('sppgUnits');
        $response->assertViewHas('regencies');
        $response->assertSee('SMA Negeri 1 Denpasar');
        $response->assertSee('50103120');
        $response->assertSee('SPPG Denpasar Barat 01');
    }

    public function test_admin_can_filter_schools_via_json(): void
    {
        $admin = $this->createAdminUser();
        $sppg = $this->createSppg();

        School::create([
            'npsn' => '50103120',
            'name' => 'SMA Negeri 1 Denpasar',
            'education_level' => 'SMA',
            'district' => 'Denpasar Utara',
            'city' => 'Kota Denpasar',
            'address' => 'Jl. Kamboja No. 4',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);

        School::create([
            'npsn' => '50101850',
            'name' => 'SMP Negeri 2 Kuta',
            'education_level' => 'SMP',
            'district' => 'Kuta',
            'city' => 'Kab. Badung',
            'address' => 'Jl. Kediri No. 7',
            'sppg_id' => $sppg->id,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->json('GET', route('admin.schools'), [
            'regency' => 'Kab. Badung',
            'status' => 'pending',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonCount(1, 'schools');
        $response->assertJsonPath('schools.0.name', 'SMP Negeri 2 Kuta');
    }

    public function test_admin_can_create_school_via_json_and_standard_post(): void
    {
        $admin = $this->createAdminUser();
        $sppg = $this->createSppg();

        $jsonResponse = $this->actingAs($admin)->json('POST', route('admin.schools.store'), [
            'npsn' => '50109901',
            'name' => 'SMA Negeri 3 Denpasar',
            'education_level' => 'SMA',
            'district' => 'Denpasar Timur',
            'city' => 'Kota Denpasar',
            'address' => 'Jl. Nusa Indah No. 20',
            'pic_name' => 'Ni Luh Sari',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);

        $jsonResponse->assertStatus(201);
        $jsonResponse->assertJsonPath('success', true);

        $this->assertDatabaseHas('schools', [
            'npsn' => '50109901',
            'name' => 'SMA Negeri 3 Denpasar',
            'education_level' => 'SMA',
            'status' => 'active',
        ]);

        $formResponse = $this->actingAs($admin)->post(route('admin.schools.store'), [
            'npsn' => '50109902',
            'name' => 'SD Negeri 1 Renon',
            'education_level' => 'SD',
            'district' => 'Denpasar Selatan',
            'city' => 'Kota Denpasar',
            'address' => 'Jl. Tukad Balian No. 15',
            'sppg_id' => $sppg->id,
            'status' => 'pending',
        ]);

        $formResponse->assertRedirect(route('admin.schools'));
        $formResponse->assertSessionHas('success');

        $this->assertDatabaseHas('schools', [
            'npsn' => '50109902',
            'name' => 'SD Negeri 1 Renon',
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'title' => 'Sekolah Baru Ditambahkan',
        ]);
    }

    public function test_create_school_validates_required_fields_and_unique_npsn(): void
    {
        $admin = $this->createAdminUser();
        $sppg = $this->createSppg();

        School::create([
            'npsn' => '50103120',
            'name' => 'SMA Eksis',
            'education_level' => 'SMA',
            'district' => 'Denpasar Utara',
            'city' => 'Kota Denpasar',
            'address' => 'Jl. Kamboja No. 4',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->json('POST', route('admin.schools.store'), [
            'npsn' => '50103120',
            'name' => '',
            'sppg_id' => 9999,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['npsn', 'name', 'education_level', 'sppg_id']);
    }

    public function test_admin_can_view_single_school_detail_json(): void
    {
        $admin = $this->createAdminUser();
        $sppg = $this->createSppg();

        $school = School::create([
            'npsn' => '50103120',
            'name' => 'SMA Negeri 1 Denpasar',
            'education_level' => 'SMA',
            'district' => 'Denpasar Utara',
            'city' => 'Kota Denpasar',
            'address' => 'Jl. Kamboja No. 4',
            'pic_name' => 'I Nyoman Sukra',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->json('GET', route('admin.schools.show', $school->id));

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('data.npsn', '50103120');
        $response->assertJsonPath('data.education_level', 'SMA');
        $response->assertJsonPath('data.district', 'Denpasar Utara');
    }

    public function test_admin_can_update_school_data(): void
    {
        $admin = $this->createAdminUser();
        $sppg = $this->createSppg();

        $school = School::create([
            'npsn' => '50103120',
            'name' => 'SMA Lama',
            'education_level' => 'SMA',
            'district' => 'Denpasar Utara',
            'city' => 'Kota Denpasar',
            'address' => 'Jl. Kamboja No. 4',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->json('PUT', route('admin.schools.update', $school->id), [
            'npsn' => '50103120',
            'name' => 'SMA Baru Diperbarui',
            'education_level' => 'SMA',
            'district' => 'Denpasar Timur',
            'city' => 'Kota Denpasar',
            'address' => 'Jl. Melati No. 10',
            'pic_name' => 'Ni Made Ayu',
            'sppg_id' => $sppg->id,
            'status' => 'inactive',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        $this->assertDatabaseHas('schools', [
            'id' => $school->id,
            'name' => 'SMA Baru Diperbarui',
            'district' => 'Denpasar Timur',
            'status' => 'inactive',
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'title' => 'Data Sekolah Diperbarui',
        ]);
    }

    public function test_admin_can_delete_empty_school_and_cannot_delete_school_with_students(): void
    {
        $admin = $this->createAdminUser();
        $sppg = $this->createSppg();

        $emptySchool = School::create([
            'npsn' => '50108801',
            'name' => 'SD Tanpa Siswa',
            'education_level' => 'SD',
            'district' => 'Denpasar Barat',
            'city' => 'Kota Denpasar',
            'address' => 'Jl. Diponegoro',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);

        $occupiedSchool = School::create([
            'npsn' => '50108802',
            'name' => 'SMP Dengan Siswa',
            'education_level' => 'SMP',
            'district' => 'Kuta',
            'city' => 'Kab. Badung',
            'address' => 'Jl. Raya Kuta',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);

        Student::create([
            'nisn' => '0089999999',
            'name' => 'Siswa Terdaftar',
            'school_id' => $occupiedSchool->id,
            'class_name' => 'VII-A',
            'recipient_status' => 'active',
        ]);

        $blockedResponse = $this->actingAs($admin)->json('DELETE', route('admin.schools.destroy', $occupiedSchool->id));
        $blockedResponse->assertStatus(422);
        $blockedResponse->assertJsonPath('success', false);
        $this->assertDatabaseHas('schools', ['id' => $occupiedSchool->id]);

        $okResponse = $this->actingAs($admin)->json('DELETE', route('admin.schools.destroy', $emptySchool->id));
        $okResponse->assertStatus(200);
        $okResponse->assertJsonPath('success', true);
        $this->assertDatabaseMissing('schools', ['id' => $emptySchool->id]);
    }
}
