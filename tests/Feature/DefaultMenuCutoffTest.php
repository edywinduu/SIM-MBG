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
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DefaultMenuCutoffTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_sppg_can_toggle_default_menu_per_date_and_only_one_default_exists(): void
    {
        $sppg = $this->createSppgUnit();
        $sppgUser = $this->createSppgUser($sppg->name);
        $menuA = $this->createMenu('Paket A Default');
        $menuB = $this->createMenu('Paket B Default');

        $tomorrow = today()->addDay()->toDateString();
        $dayAfter = today()->addDays(2)->toDateString();

        $this->actingAs($sppgUser)
            ->postJson(route('sppg.menu.default', $menuA->id), [
                'default' => true,
                'date' => $tomorrow,
            ])
            ->assertStatus(200)
            ->assertJson(['status' => 'success', 'isDefault' => true, 'active' => true]);

        $this->assertTrue(
            MenuSchedule::where('sppg_id', $sppg->id)
                ->where('menu_id', $menuA->id)
                ->whereDate('date', $tomorrow)
                ->where('is_default', true)
                ->exists()
        );

        // Toggle default to Menu B on tomorrow -> Menu A must become non-default
        $this->actingAs($sppgUser)
            ->postJson(route('sppg.menu.default', $menuB->id), [
                'default' => true,
                'date' => $tomorrow,
            ])
            ->assertStatus(200)
            ->assertJson(['status' => 'success', 'isDefault' => true, 'active' => true]);

        $this->assertFalse(
            MenuSchedule::where('sppg_id', $sppg->id)
                ->where('menu_id', $menuA->id)
                ->whereDate('date', $tomorrow)
                ->where('is_default', true)
                ->exists()
        );

        $this->assertTrue(
            MenuSchedule::where('sppg_id', $sppg->id)
                ->where('menu_id', $menuB->id)
                ->whereDate('date', $tomorrow)
                ->where('is_default', true)
                ->exists()
        );

        // Other date stays unaffected
        $this->assertFalse(
            MenuSchedule::where('sppg_id', $sppg->id)
                ->whereDate('date', $dayAfter)
                ->where('is_default', true)
                ->exists()
        );
    }

    public function test_student_can_select_menu_before_cutoff_and_is_blocked_after_cutoff(): void
    {
        $sppg = $this->createSppgUnit();
        $school = $this->createSchool($sppg->id);
        [$studentUser, $student] = $this->createStudentWithUser($school->id, '0081110001', 'Siswa Test Cutoff');

        $menuA = $this->createMenu('Paket Ayam');
        $menuB = $this->createMenu('Paket Ikan');

        $tomorrow = today()->addDay()->toDateString();
        $scheduleA = MenuSchedule::create([
            'menu_id' => $menuA->id,
            'sppg_id' => $sppg->id,
            'date' => $tomorrow,
            'cycle' => 'Minggu 50',
            'cutoff_time' => '20:00:00',
            'is_active' => true,
            'is_default' => false,
        ]);

        MenuSchedule::create([
            'menu_id' => $menuB->id,
            'sppg_id' => $sppg->id,
            'date' => $tomorrow,
            'cycle' => 'Minggu 50',
            'cutoff_time' => '20:00:00',
            'is_active' => true,
            'is_default' => true,
        ]);

        // 19:59 WITA -> selection allowed
        Carbon::setTestNow(today()->setTime(19, 59, 0));

        $this->actingAs($studentUser)
            ->postJson(route('student.menu.select'), [
                'menu_id' => $menuA->id,
                'schedule_id' => $scheduleA->id,
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'menu_id' => $menuA->id]);

        // 20:01 WITA -> selection blocked with 422
        Carbon::setTestNow(today()->setTime(20, 1, 0));

        $this->actingAs($studentUser)
            ->postJson(route('student.menu.select'), [
                'menu_id' => $menuB->id,
                'schedule_id' => $scheduleA->id,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertDatabaseHas('menu_selections', [
            'student_id' => $student->id,
            'menu_id' => $menuA->id,
        ]);

        $pageResponse = $this->actingAs($studentUser)->get(route('student.menu', ['date' => $tomorrow]));
        $pageResponse->assertStatus(200);
        $pageResponse->assertSee('Pemilihan Menu Telah Ditutup (Cut-Off)');
    }

    public function test_unselected_students_auto_assigned_default_menu_after_cutoff_while_selected_students_kept(): void
    {
        $sppg = $this->createSppgUnit();
        $sppgUser = $this->createSppgUser($sppg->name);
        $school = $this->createSchool($sppg->id);

        [$user1, $student1] = $this->createStudentWithUser($school->id, '0082220001', 'Siswa Memilih');
        [$user2, $student2] = $this->createStudentWithUser($school->id, '0082220002', 'Siswa Tidak Memilih Aman');
        [$user3, $student3] = $this->createStudentWithUser($school->id, '0082220003', 'Siswa Tidak Memilih Alergi');

        $seafood = Allergen::create(['name' => 'Seafood']);

        $menuA = $this->createMenu('Paket Ayam Aman');
        $menuB = $this->createMenu('Paket Udang Default');
        $menuB->allergens()->attach($seafood->id, ['type' => 'contains']);

        StudentAllergy::insert([
            'student_id' => $student3->id,
            'allergen_id' => $seafood->id,
            'medical_notes' => 'Alergi Udang',
            'verification_status' => 'active',
        ]);

        $tomorrow = today()->addDay()->toDateString();

        $scheduleA = MenuSchedule::create([
            'menu_id' => $menuA->id,
            'sppg_id' => $sppg->id,
            'date' => $tomorrow,
            'cycle' => 'Minggu 50',
            'cutoff_time' => '20:00:00',
            'is_active' => true,
            'is_default' => false,
        ]);

        $scheduleB = MenuSchedule::create([
            'menu_id' => $menuB->id,
            'sppg_id' => $sppg->id,
            'date' => $tomorrow,
            'cycle' => 'Minggu 50',
            'cutoff_time' => '20:00:00',
            'is_active' => true,
            'is_default' => true,
        ]);

        // Before 20:00 WITA, only Student 1 selects Menu A
        Carbon::setTestNow(today()->setTime(18, 30, 0));

        $this->actingAs($user1)
            ->postJson(route('student.menu.select'), [
                'menu_id' => $menuA->id,
                'schedule_id' => $scheduleA->id,
            ])
            ->assertStatus(200);

        // Before cut-off, running command assigns 0 students
        $this->artisan('sppg:assign-default-menus')->assertExitCode(0);
        $this->assertSame(1, MenuSelection::count());

        // After 20:00 WITA -> Student 2 & 3 get Default Menu B automatically
        Carbon::setTestNow(today()->setTime(20, 5, 0));

        // Trigger via SPPG selections page view (lazy auto-assign)
        $sppgResponse = $this->actingAs($sppgUser)->get(route('sppg.selections', ['date' => $tomorrow]));
        $sppgResponse->assertStatus(200);
        $sppgResponse->assertSee($menuA->name);
        $sppgResponse->assertSee($menuB->name);

        // Student 1 retains Menu A
        $this->assertDatabaseHas('menu_selections', [
            'student_id' => $student1->id,
            'menu_id' => $menuA->id,
            'consumption_status' => 'active',
        ]);

        // Student 2 assigned Default Menu B (active)
        $this->assertDatabaseHas('menu_selections', [
            'student_id' => $student2->id,
            'schedule_id' => $scheduleB->id,
            'menu_id' => $menuB->id,
            'consumption_status' => 'active',
        ]);

        // Student 3 assigned Default Menu B (medical_review due to Seafood allergy)
        $this->assertDatabaseHas('menu_selections', [
            'student_id' => $student3->id,
            'schedule_id' => $scheduleB->id,
            'menu_id' => $menuB->id,
            'consumption_status' => 'medical_review',
        ]);

        // Student 2 sees Default Menu B as selected on student.menu page
        $student2Page = $this->actingAs($user2)->get(route('student.menu', ['date' => $tomorrow]));
        $student2Page->assertStatus(200);
        $student2Page->assertSee('Menu Terpilih');
    }

    private function createSppgUnit(): SppgUnit
    {
        return SppgUnit::create([
            'code' => 'SPPG-CUTOFF-01',
            'name' => 'SPPG Cutoff Test',
            'region' => 'Denpasar',
            'capacity' => 1000,
            'status' => 'active',
        ]);
    }

    private function createSppgUser(string $institution): User
    {
        return User::create([
            'username' => 'sppg_cutoff_user',
            'email' => 'sppg_cutoff@example.test',
            'password_hash' => bcrypt('password'),
            'full_name' => 'Petugas SPPG Cutoff',
            'role' => 'sppg',
            'institution' => $institution,
            'status' => 'active',
        ]);
    }

    private function createSchool(int $sppgId): School
    {
        return School::create([
            'name' => 'SMP Negeri 1 Cutoff',
            'npsn' => '50109999',
            'education_level' => 'SMP',
            'city' => 'Kota Denpasar',
            'district' => 'Denpasar Barat',
            'address' => 'Jl. Cutoff',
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
            'institution' => 'SMP Negeri 1 Cutoff',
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
