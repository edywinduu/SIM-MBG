<?php

namespace Tests\Feature;

use App\Models\Allergen;
use App\Models\Menu;
use App\Models\MenuSchedule;
use App\Models\MenuSelection;
use App\Models\School;
use App\Models\SppgUnit;
use App\Models\Student;
use App\Models\StudentAllergy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentAllergyMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_menu_view_receives_per_menu_allergy_conflict_and_safe_status(): void
    {
        $sppg = $this->createSppgUnit();
        $school = $this->createSchool($sppg->id);
        [$user, $student] = $this->createStudentWithUser($school->id, '0085550001', 'Alya Alergi Test');

        $seafood = Allergen::create(['name' => 'Seafood']);
        $kacang = Allergen::create(['name' => 'Kacang']);
        $laktosa = Allergen::create(['name' => 'Laktosa']);

        StudentAllergy::insert([
            [
                'student_id' => $student->id,
                'allergen_id' => $seafood->id,
                'medical_notes' => 'Alergi udang laut',
                'verification_status' => 'active',
            ],
            [
                'student_id' => $student->id,
                'allergen_id' => $kacang->id,
                'medical_notes' => 'Alergi kacang tanah',
                'verification_status' => 'medical_review',
            ],
        ]);

        $menuConflict = $this->createMenu('Paket Ikan Bakar Seafood');
        $menuConflict->allergens()->attach($seafood->id, ['type' => 'contains']);
        $menuConflict->allergens()->attach($kacang->id, ['type' => 'free_from']);

        $menuSafe = $this->createMenu('Paket Ayam Panggang');
        $menuSafe->allergens()->attach($laktosa->id, ['type' => 'contains']);
        $menuSafe->allergens()->attach($kacang->id, ['type' => 'free_from']);

        $tomorrow = today()->addDay()->toDateString();

        MenuSchedule::create([
            'menu_id' => $menuConflict->id,
            'sppg_id' => $sppg->id,
            'date' => $tomorrow,
            'cycle' => 'Minggu 1',
            'cutoff_time' => '20:00:00',
            'is_active' => true,
        ]);

        MenuSchedule::create([
            'menu_id' => $menuSafe->id,
            'sppg_id' => $sppg->id,
            'date' => $tomorrow,
            'cycle' => 'Minggu 1',
            'cutoff_time' => '20:00:00',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('student.menu', ['date' => $tomorrow]));

        $response->assertStatus(200);
        $response->assertViewHas('allergies', fn (array $allergies): bool => in_array('Seafood', $allergies, true) && in_array('Kacang', $allergies, true));
        $response->assertViewHas('menuAllergyStatuses', function (array $statuses) use ($menuConflict, $menuSafe): bool {
            $conflict = $statuses[$menuConflict->id] ?? null;
            $safe = $statuses[$menuSafe->id] ?? null;

            return $conflict !== null
                && $conflict['has_allergy_conflict'] === true
                && $conflict['has_allergy_warning'] === true
                && $conflict['student_has_allergies'] === true
                && $conflict['conflict_allergens'] === ['Seafood']
                && $conflict['contains_allergens'] === ['Seafood']
                && $conflict['free_from_allergens'] === ['Kacang']
                && $conflict['allergy_status'] === 'warning'
                && is_string($conflict['allergy_warning_message'])
                && $safe !== null
                && $safe['has_allergy_conflict'] === false
                && $safe['has_allergy_warning'] === false
                && $safe['student_has_allergies'] === true
                && $safe['conflict_allergens'] === []
                && $safe['contains_allergens'] === ['Laktosa']
                && $safe['free_from_allergens'] === ['Kacang']
                && $safe['allergy_status'] === 'safe'
                && $safe['allergy_warning_message'] === null;
        });

        $response->assertViewHas('menus', function ($menus) use ($menuConflict, $menuSafe): bool {
            $conflictModel = $menus->firstWhere('id', $menuConflict->id);
            $safeModel = $menus->firstWhere('id', $menuSafe->id);

            return $conflictModel !== null
                && $conflictModel->has_allergy_conflict === true
                && $conflictModel->conflict_allergens === ['Seafood']
                && $conflictModel->allergy_status === 'warning'
                && $safeModel !== null
                && $safeModel->has_allergy_conflict === false
                && $safeModel->allergy_status === 'safe';
        });

        // Verify JSON API endpoint format on GET /student/menu
        $jsonResponse = $this->actingAs($user)->getJson(route('student.menu', ['date' => $tomorrow]));
        $jsonResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'menu_allergy_statuses' => [
                    $menuConflict->id => [
                        'has_allergy_conflict' => true,
                        'conflict_allergens' => ['Seafood'],
                        'allergy_status' => 'warning',
                    ],
                    $menuSafe->id => [
                        'has_allergy_conflict' => false,
                        'conflict_allergens' => [],
                        'allergy_status' => 'safe',
                    ],
                ],
            ]);
    }

    public function test_student_without_allergies_receives_neutral_status_with_menu_allergens(): void
    {
        $sppg = $this->createSppgUnit();
        $school = $this->createSchool($sppg->id);
        [$user] = $this->createStudentWithUser($school->id, '0085550002', 'Siswa Tanpa Alergi');

        $seafood = Allergen::create(['name' => 'Seafood']);
        $menu = $this->createMenu('Paket Udang Spesial');
        $menu->allergens()->attach($seafood->id, ['type' => 'contains']);

        $tomorrow = today()->addDay()->toDateString();
        MenuSchedule::create([
            'menu_id' => $menu->id,
            'sppg_id' => $sppg->id,
            'date' => $tomorrow,
            'cycle' => 'Minggu 1',
            'cutoff_time' => '20:00:00',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('student.menu', ['date' => $tomorrow]));

        $response->assertStatus(200);
        $response->assertViewHas('allergies', []);
        $response->assertViewHas('menuAllergyStatuses', function (array $statuses) use ($menu): bool {
            $item = $statuses[$menu->id] ?? null;

            return $item !== null
                && $item['has_allergy_conflict'] === false
                && $item['student_has_allergies'] === false
                && $item['conflict_allergens'] === []
                && $item['contains_allergens'] === ['Seafood']
                && $item['allergy_status'] === 'neutral';
        });
    }

    public function test_selecting_conflicting_menu_returns_allergy_warning_and_sets_medical_review(): void
    {
        $sppg = $this->createSppgUnit();
        $school = $this->createSchool($sppg->id);
        [$user, $student] = $this->createStudentWithUser($school->id, '0085550003', 'Siswa Pilih Alergi');

        $seafood = Allergen::create(['name' => 'Seafood']);
        StudentAllergy::insert([
            'student_id' => $student->id,
            'allergen_id' => $seafood->id,
            'medical_notes' => 'Alergi udang',
            'verification_status' => 'active',
        ]);

        $menuConflict = $this->createMenu('Paket Ikan Seafood');
        $menuConflict->allergens()->attach($seafood->id, ['type' => 'contains']);

        $tomorrow = today()->addDay()->toDateString();
        $schedule = MenuSchedule::create([
            'menu_id' => $menuConflict->id,
            'sppg_id' => $sppg->id,
            'date' => $tomorrow,
            'cycle' => 'Minggu 1',
            'cutoff_time' => '20:00:00',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->postJson(route('student.menu.select'), [
            'menu_id' => $menuConflict->id,
            'schedule_id' => $schedule->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'has_allergy_warning' => true,
                'has_allergy_conflict' => true,
                'conflict_allergens' => ['Seafood'],
                'allergy_status' => 'warning',
                'consumption_status' => 'medical_review',
                'menu_id' => $menuConflict->id,
            ]);

        $this->assertDatabaseHas('menu_selections', [
            'student_id' => $student->id,
            'schedule_id' => $schedule->id,
            'menu_id' => $menuConflict->id,
            'consumption_status' => 'medical_review',
        ]);
    }

    public function test_student_dashboard_receives_selected_menu_allergy_status(): void
    {
        $sppg = $this->createSppgUnit();
        $school = $this->createSchool($sppg->id);
        [$user, $student] = $this->createStudentWithUser($school->id, '0085550004', 'Siswa Dashboard Alergi');

        $laktosa = Allergen::create(['name' => 'Laktosa']);
        StudentAllergy::insert([
            'student_id' => $student->id,
            'allergen_id' => $laktosa->id,
            'medical_notes' => 'Intoleransi laktosa',
            'verification_status' => 'medical_review',
        ]);

        $menu = $this->createMenu('Paket Susu Keju');
        $menu->allergens()->attach($laktosa->id, ['type' => 'contains']);

        $schedule = MenuSchedule::create([
            'menu_id' => $menu->id,
            'sppg_id' => $sppg->id,
            'date' => today()->toDateString(),
            'cycle' => 'Minggu 1',
            'cutoff_time' => '20:00:00',
            'is_active' => true,
        ]);

        MenuSelection::create([
            'student_id' => $student->id,
            'schedule_id' => $schedule->id,
            'menu_id' => $menu->id,
            'consumption_status' => 'medical_review',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($user)->get(route('student.dashboard'));

        $response->assertStatus(200);
        $response->assertViewHas('allergies', ['Laktosa']);
        $response->assertViewHas('selectedMenuAllergyStatus', function (?array $status) use ($menu): bool {
            return $status !== null
                && $status['menu_id'] === $menu->id
                && $status['has_allergy_conflict'] === true
                && $status['conflict_allergens'] === ['Laktosa']
                && $status['allergy_status'] === 'warning';
        });
        $response->assertViewHas('selectedMenu', function (?Menu $selectedMenu): bool {
            return $selectedMenu !== null
                && $selectedMenu->has_allergy_conflict === true
                && $selectedMenu->conflict_allergens === ['Laktosa'];
        });
    }

    public function test_updating_student_allergies_is_case_insensitive_and_syncs_upcoming_selection_status(): void
    {
        $sppg = $this->createSppgUnit();
        $school = $this->createSchool($sppg->id);
        [$user, $student] = $this->createStudentWithUser($school->id, '0085550005', 'Siswa Update Alergi');

        $seafood = Allergen::create(['name' => 'Seafood']);
        $menu = $this->createMenu('Paket Udang Bakar');
        $menu->allergens()->attach($seafood->id, ['type' => 'contains']);

        $tomorrow = today()->addDay()->toDateString();
        $schedule = MenuSchedule::create([
            'menu_id' => $menu->id,
            'sppg_id' => $sppg->id,
            'date' => $tomorrow,
            'cycle' => 'Minggu 1',
            'cutoff_time' => '20:00:00',
            'is_active' => true,
        ]);

        MenuSelection::create([
            'student_id' => $student->id,
            'schedule_id' => $schedule->id,
            'menu_id' => $menu->id,
            'consumption_status' => 'active',
            'created_at' => now(),
        ]);

        $response = $this->actingAs($user)->postJson(route('student.profile.allergies'), [
            'allergens' => [' seafood '],
            'medical_notes' => 'Alergi udang baru tercatat',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'allergies' => ['Seafood'],
            ]);

        $this->assertSame(1, Allergen::whereRaw('LOWER(name) = ?', ['seafood'])->count());

        $this->assertDatabaseHas('menu_selections', [
            'student_id' => $student->id,
            'schedule_id' => $schedule->id,
            'consumption_status' => 'medical_review',
        ]);
    }

    private function createSppgUnit(): SppgUnit
    {
        return SppgUnit::create([
            'code' => 'SPPG-ALLERGY-01',
            'name' => 'SPPG Allergy Test',
            'region' => 'Denpasar',
            'capacity' => 1000,
            'status' => 'active',
        ]);
    }

    private function createSchool(int $sppgId): School
    {
        return School::create([
            'name' => 'SMP Negeri 1 Allergy',
            'npsn' => '50108888',
            'education_level' => 'SMP',
            'city' => 'Kota Denpasar',
            'district' => 'Denpasar Barat',
            'address' => 'Jl. Allergy',
            'pic_name' => 'Budi',
            'sppg_id' => $sppgId,
            'status' => 'active',
        ]);
    }

    /**
     * @return array{0: User, 1: Student}
     */
    private function createStudentWithUser(int $schoolId, string $nisn, string $name): array
    {
        $user = User::create([
            'username' => 'student_'.$nisn,
            'email' => "student_{$nisn}@example.test",
            'password_hash' => bcrypt('password'),
            'full_name' => $name,
            'role' => 'student',
            'institution' => 'SMP Negeri 1 Allergy',
            'status' => 'active',
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'nisn' => $nisn,
            'name' => $name,
            'school_id' => $schoolId,
            'class_name' => 'VII-A',
            'recipient_status' => 'active',
        ]);

        return [$user, $student];
    }

    private function createMenu(string $name): Menu
    {
        return Menu::create([
            'name' => $name,
            'description' => 'Nasi, Lauk, Sayur, Buah',
            'category' => 'regular',
            'calories' => 620,
            'carbs' => 70,
            'protein' => 26,
            'fat' => 15,
            'fiber' => 7.0,
            'image' => 'https://example.test/menu.jpg',
            'is_active' => true,
        ]);
    }
}
