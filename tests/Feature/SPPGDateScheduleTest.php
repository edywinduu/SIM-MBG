<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\MenuSchedule;
use App\Models\MenuSelection;
use App\Models\School;
use App\Models\SchoolClass;
use App\Models\SppgUnit;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SPPGDateScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_sppg_menu_and_selections_pages_render_day_tabs_nav(): void
    {
        $sppg = $this->createSppgUnit();
        $user = $this->createSppgUser($sppg->name);
        $tomorrow = today()->addDay()->toDateString();

        $menuResponse = $this->actingAs($user)->get(route('sppg.menu'));
        $menuResponse->assertStatus(200);
        $menuResponse->assertSee('day-tabs-nav');
        $menuResponse->assertSee(route('sppg.menu', ['date' => $tomorrow]), false);

        $selectionsResponse = $this->actingAs($user)->get(route('sppg.selections'));
        $selectionsResponse->assertStatus(200);
        $selectionsResponse->assertSee('day-tabs-nav');
        $selectionsResponse->assertSee(route('sppg.selections', ['date' => $tomorrow]), false);
    }

    public function test_sppg_can_apply_different_menus_per_date(): void
    {
        $sppg = $this->createSppgUnit();
        $user = $this->createSppgUser($sppg->name);
        $menu = Menu::create([
            'name' => 'Paket Khusus Tanggal',
            'description' => 'Nasi, Ikan, Sayur',
            'category' => 'regular',
            'calories' => 620,
            'carbs' => 72,
            'protein' => 26,
            'fat' => 15,
            'fiber' => 7.0,
            'image' => 'https://example.test/menu.jpg',
            'is_active' => true,
        ]);

        $today = today()->toDateString();
        $tomorrow = today()->addDay()->toDateString();

        $this->actingAs($user)
            ->postJson(route('sppg.menu.toggle', $menu->id), [
                'active' => true,
                'date' => $tomorrow,
            ])
            ->assertStatus(200)
            ->assertJson(['status' => 'success', 'active' => true]);

        $this->assertTrue(
            MenuSchedule::where('sppg_id', $sppg->id)
                ->where('menu_id', $menu->id)
                ->whereDate('date', $tomorrow)
                ->where('is_active', true)
                ->exists()
        );

        $this->assertFalse(
            MenuSchedule::where('sppg_id', $sppg->id)
                ->where('menu_id', $menu->id)
                ->whereDate('date', $today)
                ->where('is_active', true)
                ->exists()
        );
    }

    public function test_sppg_selections_filters_by_selected_date_and_saves_to_target_date(): void
    {
        $sppg = $this->createSppgUnit();
        $user = $this->createSppgUser($sppg->name);
        $school = School::create([
            'name' => 'SMP Negeri 1 Denpasar',
            'npsn' => '50103120',
            'education_level' => 'SMP',
            'city' => 'Kota Denpasar',
            'district' => 'Denpasar Timur',
            'address' => 'Jl. Surapati',
            'pic_name' => 'Budi',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);
        $schoolClass = SchoolClass::create([
            'school_id' => $school->id,
            'name' => 'VII-A',
        ]);
        $student = Student::create([
            'nisn' => '0089991111',
            'name' => 'Putu Test',
            'school_id' => $school->id,
            'class_id' => $schoolClass->id,
            'recipient_status' => 'active',
        ]);
        $menu = Menu::create([
            'name' => 'Paket Besok Spesial',
            'description' => 'Nasi, Ayam, Buah',
            'category' => 'regular',
            'calories' => 610,
            'carbs' => 70,
            'protein' => 25,
            'fat' => 14,
            'fiber' => 6.0,
            'image' => 'https://example.test/menu.jpg',
            'is_active' => true,
        ]);

        $tomorrow = today()->addDay()->toDateString();

        $this->actingAs($user)
            ->postJson(route('sppg.selections.save'), [
                'nama' => $student->name,
                'nisn' => $student->nisn,
                'kelas' => $student->class_name,
                'sekolah' => $school->name,
                'type' => 'reguler',
                'status' => 'aktif',
                'note' => '',
                'date' => $tomorrow,
            ])
            ->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'student' => [
                    'nisn' => $student->nisn,
                    'menuLabel' => $menu->name,
                ],
            ]);

        $tomorrowSchedule = MenuSchedule::where('sppg_id', $sppg->id)->whereDate('date', $tomorrow)->first();
        $this->assertNotNull($tomorrowSchedule);
        $this->assertTrue(
            MenuSelection::where('student_id', $student->id)
                ->where('schedule_id', $tomorrowSchedule->id)
                ->exists()
        );

        // On today's page, the student has not selected yet
        $todayResponse = $this->actingAs($user)->get(route('sppg.selections', ['date' => today()->toDateString()]));
        $todayResponse->assertStatus(200);
        $todayResponse->assertSee('Belum Memilih');

        // On tomorrow's page, the student's selection is visible
        $tomorrowResponse = $this->actingAs($user)->get(route('sppg.selections', ['date' => $tomorrow]));
        $tomorrowResponse->assertStatus(200);
        $tomorrowResponse->assertSee($menu->name);
    }

    private function createSppgUnit(): SppgUnit
    {
        return SppgUnit::create([
            'code' => 'SPPG-DATE-01',
            'name' => 'SPPG Date Test 01',
            'region' => 'Denpasar',
            'capacity' => 1000,
            'status' => 'active',
        ]);
    }

    private function createSppgUser(string $institution): User
    {
        return User::create([
            'username' => 'sppg_date_user',
            'email' => 'sppg_date_user@example.test',
            'password_hash' => bcrypt('password'),
            'full_name' => 'Petugas SPPG Date',
            'role' => 'sppg',
            'institution' => $institution,
            'status' => 'active',
        ]);
    }
}
