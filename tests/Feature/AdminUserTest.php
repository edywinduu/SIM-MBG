<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        return User::create([
            'username' => 'admin_user_test',
            'email' => 'admin_user@sim-mbg.test',
            'password_hash' => bcrypt('password123'),
            'full_name' => 'Admin Pengguna Penguji',
            'role' => 'admin',
            'institution' => 'Dinas Pendidikan Prov. Bali',
            'status' => 'active',
        ]);
    }

    public function test_admin_can_view_user_page_with_data_and_role_kpi(): void
    {
        $admin = $this->createAdminUser();

        User::create([
            'username' => 'petugas_sppg1',
            'email' => 'sppg1@sim-mbg.test',
            'password_hash' => bcrypt('password123'),
            'full_name' => 'Petugas SPPG Satu',
            'role' => 'sppg',
            'institution' => 'SPPG Denpasar Barat 01',
            'status' => 'active',
        ]);

        User::create([
            'username' => 'siswa_satu',
            'email' => 'siswa1@sim-mbg.test',
            'password_hash' => bcrypt('password123'),
            'full_name' => 'Siswa Satu',
            'role' => 'student',
            'institution' => 'SMA Negeri 1 Denpasar',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.users'));

        $response->assertStatus(200);
        $response->assertViewIs('admin.users');
        $response->assertViewHas('users');
        $response->assertViewHas('recap', [
            'total' => 3,
            'admin' => 1,
            'sppg' => 1,
            'student' => 1,
        ]);
        $response->assertSee('Admin Pengguna Penguji');
        $response->assertSee('Petugas SPPG Satu');
        $response->assertSee('Siswa Satu');
    }

    public function test_admin_can_filter_users_via_json(): void
    {
        $admin = $this->createAdminUser();

        User::create([
            'username' => 'petugas_sppg1',
            'email' => 'sppg1@sim-mbg.test',
            'password_hash' => bcrypt('password123'),
            'full_name' => 'I Wayan Petugas',
            'role' => 'sppg',
            'institution' => 'SPPG Denpasar Barat 01',
            'status' => 'inactive',
        ]);

        $response = $this->actingAs($admin)->json('GET', route('admin.users'), [
            'role' => 'sppg',
            'status' => 'inactive',
            'search' => 'Wayan',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonCount(1, 'users');
        $response->assertJsonPath('users.0.username', 'petugas_sppg1');
    }

    public function test_admin_can_create_user_with_hashed_password(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)->json('POST', route('admin.users.store'), [
            'full_name' => 'Ni Made Rai Operator',
            'username' => 'made_rai_sppg',
            'email' => 'made.rai@sim-mbg.test',
            'role' => 'sppg',
            'institution' => 'SPPG Badung Selatan 02',
            'status' => 'active',
            'password' => 'rahasia123',
        ]);

        $response->assertStatus(201);
        $response->assertJsonPath('success', true);

        $createdUser = User::where('username', 'made_rai_sppg')->first();
        $this->assertNotNull($createdUser);
        $this->assertSame('sppg', $createdUser->role);
        $this->assertTrue(Hash::check('rahasia123', $createdUser->password_hash));
    }

    public function test_create_user_validates_unique_username_and_email(): void
    {
        $admin = $this->createAdminUser();

        $response = $this->actingAs($admin)->json('POST', route('admin.users.store'), [
            'full_name' => 'Duplikat',
            'username' => 'admin_user_test',
            'email' => 'admin_user@sim-mbg.test',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['username', 'email']);
    }

    public function test_admin_can_view_single_user_detail_json(): void
    {
        $admin = $this->createAdminUser();

        $target = User::create([
            'username' => 'operator_bali',
            'email' => 'operator@sim-mbg.test',
            'password_hash' => bcrypt('password123'),
            'full_name' => 'Operator Bali',
            'role' => 'sppg',
            'institution' => 'SPPG Denpasar',
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->json('GET', route('admin.users.show', $target->id));

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $response->assertJsonPath('data.username', 'operator_bali');
        $response->assertJsonMissingPath('data.password_hash');
    }

    public function test_admin_can_update_user_with_and_without_password_change(): void
    {
        $admin = $this->createAdminUser();

        $target = User::create([
            'username' => 'target_user',
            'email' => 'target@sim-mbg.test',
            'password_hash' => bcrypt('sandi_lama'),
            'full_name' => 'Nama Awal',
            'role' => 'student',
            'institution' => 'SMA 1',
            'status' => 'active',
        ]);

        $noPassRes = $this->actingAs($admin)->json('PUT', route('admin.users.update', $target->id), [
            'full_name' => 'Nama Diperbarui',
            'username' => 'target_user',
            'email' => 'target@sim-mbg.test',
            'role' => 'sppg',
            'institution' => 'SPPG 1',
            'status' => 'inactive',
        ]);

        $noPassRes->assertStatus(200);
        $target->refresh();
        $this->assertSame('Nama Diperbarui', $target->full_name);
        $this->assertSame('sppg', $target->role);
        $this->assertSame('inactive', $target->status);
        $this->assertTrue(Hash::check('sandi_lama', $target->password_hash));

        $withPassRes = $this->actingAs($admin)->json('PUT', route('admin.users.update', $target->id), [
            'full_name' => 'Nama Diperbarui',
            'username' => 'target_user',
            'email' => 'target@sim-mbg.test',
            'role' => 'sppg',
            'institution' => 'SPPG 1',
            'status' => 'active',
            'password' => 'sandi_baru_99',
        ]);

        $withPassRes->assertStatus(200);
        $target->refresh();
        $this->assertTrue(Hash::check('sandi_baru_99', $target->password_hash));
    }

    public function test_admin_can_delete_other_user_and_cannot_delete_self(): void
    {
        $admin = $this->createAdminUser();

        $otherUser = User::create([
            'username' => 'user_hapus',
            'email' => 'hapus@sim-mbg.test',
            'password_hash' => bcrypt('password123'),
            'full_name' => 'User Siap Hapus',
            'role' => 'student',
            'status' => 'active',
        ]);

        $selfDeleteRes = $this->actingAs($admin)->json('DELETE', route('admin.users.destroy', $admin->id));
        $selfDeleteRes->assertStatus(422);
        $selfDeleteRes->assertJsonPath('success', false);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        $otherDeleteRes = $this->actingAs($admin)->json('DELETE', route('admin.users.destroy', $otherUser->id));
        $otherDeleteRes->assertStatus(200);
        $otherDeleteRes->assertJsonPath('success', true);
        $this->assertDatabaseMissing('users', ['id' => $otherUser->id]);
    }
}
