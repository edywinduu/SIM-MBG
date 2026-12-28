<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\SppgUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSppgTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        return User::create([
            'username' => 'admin_sppg_test',
            'email' => 'admin_sppg@sim-mbg.test',
            'password_hash' => bcrypt('password123'),
            'full_name' => 'Admin SPPG Penguji',
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    public function test_admin_can_view_sppg_page_with_data_and_capacity_kpi(): void
    {
        $admin = $this->createAdminUser();

        SppgUnit::create([
            'code' => 'SPPG-DPS-01',
            'name' => 'SPPG Denpasar Barat 01',
            'region' => 'Kota Denpasar',
            'address' => 'Jl. Gunung Agung No. 45',
            'capacity' => 3500,
            'contact_person' => 'I Wayan Sudarma',
            'phone' => '081234567891',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.sppg'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.sppg');
        $response->assertViewHas('sppgUnits');
        $response->assertViewHas('recap', [
            'total' => 1,
            'total_capacity' => 3500,
        ]);
        $response->assertSee('SPPG Denpasar Barat 01');
        $response->assertSee('SPPG-DPS-01');
        $response->assertSee('3.500 Porsi/Hari');
    }

    public function test_admin_can_filter_sppg_via_json(): void
    {
        $admin = $this->createAdminUser();

        SppgUnit::create([
            'code' => 'SPPG-DPS-01',
            'name' => 'SPPG Denpasar Barat 01',
            'region' => 'Kota Denpasar',
            'address' => 'Jl. Gunung Agung No. 45',
            'capacity' => 3500,
            'status' => 'active',
        ]);

        SppgUnit::create([
            'code' => 'SPPG-BDG-04',
            'name' => 'SPPG Badung Utara 04',
            'region' => 'Kab. Badung',
            'address' => 'Jl. Raya Mengwi No. 102',
            'capacity' => 2200,
            'status' => 'maintenance',
        ]);

        $response = $this->actingAs($admin)->json('GET', route('admin.sppg'), [
            'regency' => 'Kab. Badung',
            'status' => 'maintenance',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonCount(1, 'sppg_units');
        $response->assertJsonPath('sppg_units.0.code', 'SPPG-BDG-04');
    }

    public function test_admin_can_create_sppg_via_json_and_standard_post(): void
    {
        $admin = $this->createAdminUser();

        $jsonResponse = $this->actingAs($admin)->json('POST', route('admin.sppg.store'), [
            'code' => 'SPPG-GNY-01',
            'name' => 'SPPG Gianyar 01',
            'region' => 'Kab. Gianyar',
            'address' => 'Jl. Dharma Giri No. 10',
            'capacity' => 2500,
            'contact_person' => 'I Ketut Gede',
            'phone' => '081234567893',
            'status' => 'active',
        ]);

        $jsonResponse->assertStatus(201);
        $jsonResponse->assertJsonPath('success', true);

        $this->assertDatabaseHas('sppg_units', [
            'code' => 'SPPG-GNY-01',
            'name' => 'SPPG Gianyar 01',
            'capacity' => 2500,
        ]);

        $formResponse = $this->actingAs($admin)->post(route('admin.sppg.store'), [
            'code' => 'SPPG-TBN-01',
            'name' => 'SPPG Tabanan 01',
            'region' => 'Kab. Tabanan',
            'address' => 'Jl. Pahlawan No. 8',
            'capacity' => 1800,
            'status' => 'maintenance',
        ]);

        $formResponse->assertRedirect(route('admin.sppg'));
        $formResponse->assertSessionHas('success');

        $this->assertDatabaseHas('sppg_units', [
            'code' => 'SPPG-TBN-01',
            'status' => 'maintenance',
        ]);
    }

    public function test_create_sppg_validates_required_fields_and_unique_code(): void
    {
        $admin = $this->createAdminUser();

        SppgUnit::create([
            'code' => 'SPPG-DPS-01',
            'name' => 'SPPG Eksis',
            'region' => 'Kota Denpasar',
            'address' => 'Jl. Gunung Agung',
            'capacity' => 3000,
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->json('POST', route('admin.sppg.store'), [
            'code' => 'SPPG-DPS-01',
            'name' => '',
            'capacity' => 0,
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['code', 'name', 'capacity']);
    }

    public function test_admin_can_view_single_sppg_detail_json(): void
    {
        $admin = $this->createAdminUser();

        $sppg = SppgUnit::create([
            'code' => 'SPPG-DPS-01',
            'name' => 'SPPG Denpasar Barat 01',
            'region' => 'Kota Denpasar',
            'address' => 'Jl. Gunung Agung No. 45',
            'capacity' => 3500,
            'contact_person' => 'I Wayan Sudarma',
            'phone' => '081234567891',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->json('GET', route('admin.sppg.show', $sppg->id));

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('data.code', 'SPPG-DPS-01');
        $response->assertJsonPath('data.capacity', 3500);
    }

    public function test_admin_can_update_sppg_data(): void
    {
        $admin = $this->createAdminUser();

        $sppg = SppgUnit::create([
            'code' => 'SPPG-DPS-01',
            'name' => 'SPPG Lama',
            'region' => 'Kota Denpasar',
            'address' => 'Jl. Gunung Agung No. 45',
            'capacity' => 3000,
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->json('PUT', route('admin.sppg.update', $sppg->id), [
            'code' => 'SPPG-DPS-01',
            'name' => 'SPPG Denpasar Barat Baru',
            'region' => 'Kota Denpasar',
            'address' => 'Jl. Gunung Agung No. 99',
            'capacity' => 4200,
            'contact_person' => 'Ni Made Rai',
            'phone' => '081234567899',
            'status' => 'maintenance',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);

        $this->assertDatabaseHas('sppg_units', [
            'id' => $sppg->id,
            'name' => 'SPPG Denpasar Barat Baru',
            'capacity' => 4200,
            'status' => 'maintenance',
        ]);
    }

    public function test_admin_can_delete_standalone_sppg_and_cannot_delete_sppg_with_schools(): void
    {
        $admin = $this->createAdminUser();

        $createRes = $this->actingAs($admin)->json('POST', route('admin.sppg.store'), [
            'code' => 'SPPG-DEL-01',
            'name' => 'SPPG Siap Hapus',
            'region' => 'Kota Denpasar',
            'address' => 'Jl. Mawar No. 1',
            'capacity' => 1500,
            'status' => 'active',
        ]);
        $createRes->assertStatus(201);
        $standaloneId = $createRes->json('data.id');

        $occupiedSppg = SppgUnit::create([
            'code' => 'SPPG-OCC-02',
            'name' => 'SPPG Dengan Sekolah',
            'region' => 'Kab. Badung',
            'address' => 'Jl. Bypass Ngurah Rai',
            'capacity' => 2800,
            'status' => 'active',
        ]);

        School::create([
            'npsn' => '50101850',
            'name' => 'SMP Negeri 2 Kuta',
            'education_level' => 'SMP',
            'district' => 'Kuta',
            'city' => 'Kab. Badung',
            'address' => 'Jl. Kediri No. 7',
            'sppg_id' => $occupiedSppg->id,
            'status' => 'active',
        ]);

        $blockedResponse = $this->actingAs($admin)->json('DELETE', route('admin.sppg.destroy', $occupiedSppg->id));
        $blockedResponse->assertStatus(422);
        $blockedResponse->assertJsonPath('success', false);
        $this->assertDatabaseHas('sppg_units', ['id' => $occupiedSppg->id]);

        $okResponse = $this->actingAs($admin)->json('DELETE', route('admin.sppg.destroy', $standaloneId));
        $okResponse->assertStatus(200);
        $okResponse->assertJsonPath('success', true);
        $this->assertDatabaseMissing('sppg_units', ['id' => $standaloneId]);
    }
}
