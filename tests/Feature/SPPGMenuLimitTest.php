<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\MenuSchedule;
use App\Models\SppgUnit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
        $sppg = $this->createSppgUnit();
        $menus = $this->createMenus(4, activeCount: 3, sppgId: $sppg->id);

        $response = $this->actingAs($user)->postJson(route('sppg.menu.toggle', $menus[3]->id), [
            'active' => true,
            'date' => today()->toDateString(),
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'error',
                'active' => false,
            ]);

        $this->assertSame(3, MenuSchedule::where('sppg_id', $sppg->id)->whereDate('date', today())->active()->count());
    }

    public function test_sppg_can_swap_active_menu_when_one_is_deactivated(): void
    {
        $user = $this->createSppgUser();
        $sppg = $this->createSppgUnit();
        $menus = $this->createMenus(4, activeCount: 3, sppgId: $sppg->id);

        $this->actingAs($user)
            ->postJson(route('sppg.menu.toggle', $menus[0]->id), [
                'active' => false,
                'date' => today()->toDateString(),
            ])
            ->assertStatus(200)
            ->assertJson(['status' => 'success', 'active' => false]);

        $this->actingAs($user)
            ->postJson(route('sppg.menu.toggle', $menus[3]->id), [
                'active' => true,
                'date' => today()->toDateString(),
            ])
            ->assertStatus(200)
            ->assertJson(['status' => 'success', 'active' => true]);

        $this->assertSame(3, MenuSchedule::where('sppg_id', $sppg->id)->whereDate('date', today())->active()->count());
    }

    public function test_sppg_store_creates_inactive_menu_when_three_active_menus_already_exist(): void
    {
        $user = $this->createSppgUser();
        $sppg = $this->createSppgUnit();

        $this->createMenus(3, activeCount: 3, sppgId: $sppg->id);

        $response = $this->actingAs($user)->postJson(route('sppg.menu.store'), [
            'name' => 'Paket Keempat Cadangan',
            'desc' => 'Nasi, Ayam, Sayur',
            'kcal' => 610,
            'cat' => 'reguler',
            'date' => today()->toDateString(),
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'menu' => [
                    'name' => 'Paket Keempat Cadangan',
                    'active' => false,
                ],
            ]);

        $this->assertSame(3, MenuSchedule::where('sppg_id', $sppg->id)->whereDate('date', today())->active()->count());
    }

    public function test_sppg_can_store_menu_with_uploaded_image_in_public_storage(): void
    {
        $this->withoutMiddleware();
        Storage::fake('public');

        $user = $this->createSppgUser();
        $this->createSppgUnit();

        $file = UploadedFile::fake()->create('menu.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($user)->post(route('sppg.menu.store'), [
            'name' => 'Paket Ayam Storage',
            'desc' => 'Nasi, Ayam, Sayur',
            'kcal' => 620,
            'cat' => 'reguler',
            'date' => today()->toDateString(),
            'image' => $file,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'menu' => [
                    'name' => 'Paket Ayam Storage',
                ],
            ]);

        $menu = Menu::where('name', 'Paket Ayam Storage')->firstOrFail();
        $this->assertStringStartsWith('menus/', (string) $menu->image);
        Storage::disk('public')->assertExists($menu->image);
        $this->assertStringContainsString('/storage/menus/', $menu->image_url);
    }

    public function test_sppg_can_delete_menu_and_its_uploaded_image(): void
    {
        $this->withoutMiddleware();
        Storage::fake('public');

        $user = $this->createSppgUser();
        $sppg = $this->createSppgUnit();

        $imagePath = UploadedFile::fake()->create('delete-me.jpg', 100, 'image/jpeg')->store('menus', 'public');
        $menu = Menu::create([
            'name' => 'Paket Hapus Test',
            'description' => 'Nasi, Ikan',
            'category' => 'regular',
            'calories' => 600,
            'carbs' => 65,
            'protein' => 25,
            'fat' => 15,
            'fiber' => 6.0,
            'image' => $imagePath,
            'is_active' => true,
        ]);

        MenuSchedule::create([
            'menu_id' => $menu->id,
            'sppg_id' => $sppg->id,
            'date' => today()->toDateString(),
            'cycle' => 'Minggu '.today()->weekOfYear,
            'cutoff_time' => '20:00:00',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->deleteJson(route('sppg.menu.destroy', $menu->id));

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
            ]);

        $this->assertDatabaseMissing('menus', ['id' => $menu->id]);
        $this->assertDatabaseMissing('menu_schedules', ['menu_id' => $menu->id]);
        Storage::disk('public')->assertMissing($imagePath);
    }

    private function createSppgUnit(): SppgUnit
    {
        return SppgUnit::firstOrCreate(
            ['code' => 'SPPG-TEST-01'],
            [
                'name' => 'SPPG Test 01',
                'region' => 'Denpasar',
                'capacity' => 1000,
                'status' => 'active',
            ]
        );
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
    private function createMenus(int $total, int $activeCount, ?int $sppgId = null): array
    {
        $menus = [];
        for ($i = 1; $i <= $total; $i++) {
            $isActive = $i <= $activeCount;
            $menu = Menu::create([
                'name' => "Paket SPPG Uji {$i}",
                'description' => "Nasi, Lauk {$i}, Sayur",
                'category' => 'regular',
                'calories' => 600,
                'carbs' => 70,
                'protein' => 25,
                'fat' => 15,
                'fiber' => 6.0,
                'image' => 'https://example.test/menu.jpg',
                'is_active' => $isActive,
            ]);

            if ($sppgId !== null && $isActive) {
                MenuSchedule::create([
                    'menu_id' => $menu->id,
                    'sppg_id' => $sppgId,
                    'date' => today()->toDateString(),
                    'cycle' => 'Minggu '.today()->weekOfYear,
                    'cutoff_time' => '20:00:00',
                    'is_active' => true,
                ]);
            }

            $menus[] = $menu;
        }

        return $menus;
    }
}
