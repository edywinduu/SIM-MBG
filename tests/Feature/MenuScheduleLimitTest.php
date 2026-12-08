<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\MenuSchedule;
use App\Models\School;
use App\Models\SppgUnit;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MenuScheduleLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_menu_schedule_allows_up_to_three_active_menus_per_day_and_blocks_fourth(): void
    {
        $sppg = $this->createSppgUnit('SPPG-TEST-01');
        $menus = $this->createMenus(4);
        $targetDate = today()->addDay()->toDateString();

        for ($i = 0; $i < 3; $i++) {
            MenuSchedule::create([
                'menu_id' => $menus[$i]->id,
                'sppg_id' => $sppg->id,
                'date' => $targetDate,
                'cycle' => 'Minggu 1',
                'cutoff_time' => '20:00:00',
                'is_active' => true,
            ]);
        }

        $this->assertSame(
            3,
            MenuSchedule::where('sppg_id', $sppg->id)->whereDate('date', $targetDate)->active()->count()
        );

        $this->expectException(ValidationException::class);

        MenuSchedule::create([
            'menu_id' => $menus[3]->id,
            'sppg_id' => $sppg->id,
            'date' => $targetDate,
            'cycle' => 'Minggu 1',
            'cutoff_time' => '20:00:00',
            'is_active' => true,
        ]);
    }

    public function test_inactive_schedule_does_not_count_towards_limit_and_cannot_activate_fourth(): void
    {
        $sppg = $this->createSppgUnit('SPPG-TEST-02');
        $menus = $this->createMenus(4);
        $targetDate = today()->addDay()->toDateString();

        for ($i = 0; $i < 3; $i++) {
            MenuSchedule::create([
                'menu_id' => $menus[$i]->id,
                'sppg_id' => $sppg->id,
                'date' => $targetDate,
                'cycle' => 'Minggu 1',
                'cutoff_time' => '20:00:00',
                'is_active' => true,
            ]);
        }

        $inactiveSchedule = MenuSchedule::create([
            'menu_id' => $menus[3]->id,
            'sppg_id' => $sppg->id,
            'date' => $targetDate,
            'cycle' => 'Minggu 1',
            'cutoff_time' => '20:00:00',
            'is_active' => false,
        ]);

        $this->assertFalse($inactiveSchedule->is_active);

        $this->expectException(ValidationException::class);

        $inactiveSchedule->update(['is_active' => true]);
    }

    public function test_student_menu_page_displays_at_most_three_active_scheduled_menus(): void
    {
        $sppg = $this->createSppgUnit('SPPG-TEST-03');
        $school = School::create([
            'npsn' => '50101010',
            'name' => 'SMPN 1 Test',
            'education_level' => 'SMP',
            'district' => 'Denpasar Barat',
            'city' => 'Denpasar',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);

        $user = User::create([
            'username' => 'siswa_uji_01',
            'email' => 'siswa_uji_01@example.test',
            'password_hash' => bcrypt('password'),
            'full_name' => 'Siswa Uji',
            'role' => 'student',
            'institution' => $school->name,
            'status' => 'active',
        ]);

        Student::create([
            'user_id' => $user->id,
            'nisn' => '0011223344',
            'name' => 'Siswa Uji',
            'school_id' => $school->id,
            'class_name' => '8A',
            'recipient_status' => 'active',
        ]);

        $menus = $this->createMenus(5);
        $tomorrow = today()->addDay()->toDateString();

        // Sisipkan 4 baris aktif langsung via DB dan 1 baris nonaktif untuk menguji batas tampilan siswa
        for ($i = 0; $i < 4; $i++) {
            DB::table('menu_schedules')->insert([
                'menu_id' => $menus[$i]->id,
                'sppg_id' => $sppg->id,
                'date' => $tomorrow,
                'cycle' => 'Minggu 1',
                'cutoff_time' => '20:00:00',
                'is_active' => true,
            ]);
        }

        DB::table('menu_schedules')->insert([
            'menu_id' => $menus[4]->id,
            'sppg_id' => $sppg->id,
            'date' => $tomorrow,
            'cycle' => 'Minggu 1',
            'cutoff_time' => '20:00:00',
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->get(route('student.menu', ['date' => $tomorrow]));

        $response->assertStatus(200);
        $response->assertSee('Tersedia 3 Menu');
        $response->assertSee($menus[0]->name);
        $response->assertSee($menus[1]->name);
        $response->assertSee($menus[2]->name);
        $response->assertDontSee($menus[3]->name);
        $response->assertDontSee($menus[4]->name);
    }

    private function createSppgUnit(string $code): SppgUnit
    {
        return SppgUnit::create([
            'code' => $code,
            'name' => 'SPPG Unit '.$code,
            'region' => 'Denpasar',
            'capacity' => 1000,
            'status' => 'active',
        ]);
    }

    /**
     * @return array<int, Menu>
     */
    private function createMenus(int $count): array
    {
        $menus = [];
        for ($i = 1; $i <= $count; $i++) {
            $menus[] = Menu::create([
                'name' => "Paket Menu Uji {$i}",
                'description' => "Nasi, Lauk {$i}, Sayur, Buah",
                'category' => 'regular',
                'calories' => 600,
                'carbs' => 70,
                'protein' => 25,
                'fat' => 15,
                'fiber' => 6.0,
                'is_active' => true,
            ]);
        }

        return $menus;
    }
}
