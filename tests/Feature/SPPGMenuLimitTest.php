<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\SppgUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SPPGMenuLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_sppg_menu_page_shows_max_three_active_limit(): void
    {
        $user = $this->createSppgUser();

        $response = $this->actingAs($user)->get(route('sppg.menu'));

        $response->assertStatus(200);
        $response->assertSee('/ 3 Menu Siswa');
        $response->assertSee('Maksimal 3 menu aktif untuk siswa');
    }

    public function test_sppg_cannot_activate_more_than_three_menus_via_toggle(): void
    {
        $user = $this->createSppgUser();
        $menus = $this->createMenus(4, activeCount: 3);

        $response = $this->actingAs($user)->postJson(route('sppg.menu.toggle', $menus[3]->id), [
            'active' => true,
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'active' => false,
            ]);

        $this->assertFalse((bool) $menus[3]->fresh()->is_active);
    }

    public function test_sppg_can_swap_active_menu_when_one_is_deactivated(): void
    {
        $user = $this->createSppgUser();
        $menus = $this->createMenus(4, activeCount: 3);

        $this->actingAs($user)
            ->postJson(route('sppg.menu.toggle', $menus[0]->id), ['active' => false])
            ->assertStatus(200)
            ->assertJson(['status' => 'success', 'active' => false]);

        $this->actingAs($user)
            ->postJson(route('sppg.menu.toggle', $menus[3]->id), ['active' => true])
            ->assertStatus(200)
            ->assertJson(['status' => 'success', 'active' => true]);

        $this->assertSame(3, Menu::where('is_active', true)->count());
    }

    public function test_sppg_store_creates_inactive_menu_when_three_active_menus_already_exist(): void
    {
        $user = $this->createSppgUser();
        SppgUnit::create([
            'code' => 'SPPG-TEST-01',
            'name' => 'SPPG Test 01',
            'region' => 'Denpasar',
            'capacity' => 1000,
            'status' => 'active',
        ]);

        $this->createMenus(3, activeCount: 3);

        $response = $this->actingAs($user)->postJson(route('sppg.menu.store'), [
            'name' => 'Paket Keempat Cadangan',
            'desc' => 'Nasi, Ayam, Sayur',
            'kcal' => 610,
            'cat' => 'reguler',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'menu' => [
                    'name' => 'Paket Keempat Cadangan',
                    'active' => false,
                ],
            ]);

        $this->assertSame(3, Menu::where('is_active', true)->count());
    }

    private function createSppgUser(): User
    {
        return User::create([
            'username' => 'sppg_uji_01',
            'email' => 'sppg_uji_01@example.test',
            'password_hash' => bcrypt('password'),
            'full_name' => 'Petugas SPPG Uji',
            'role' => 'sppg',
            'institution' => 'SPPG Test 01',
            'status' => 'active',
        ]);
    }

    /**
     * @return array<int, Menu>
     */
    private function createMenus(int $total, int $activeCount): array
    {
        $menus = [];
        for ($i = 1; $i <= $total; $i++) {
            $menus[] = Menu::create([
                'name' => "Paket SPPG Uji {$i}",
                'description' => "Nasi, Lauk {$i}, Sayur",
                'category' => 'regular',
                'calories' => 600,
                'carbs' => 70,
                'protein' => 25,
                'fat' => 15,
                'fiber' => 6.0,
                'is_active' => $i <= $activeCount,
            ]);
        }

        return $menus;
    }
}
