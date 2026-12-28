<?php

namespace Tests\Feature;

use App\Models\Distribution;
use App\Models\Menu;
use App\Models\MenuSchedule;
use App\Models\MenuSelection;
use App\Models\School;
use App\Models\SppgUnit;
use App\Models\Student;
use App\Models\StudentReview;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_student_dashboard_hides_pickup_button_and_hides_review_button_before_distribution_ends(): void
    {
        [$sppg, $school, $studentUser, $student, $menu] = $this->seedDashboardContext();

        // Distribution 11:30 - 12:30, current time 11:45 WITA -> not yet finished
        Carbon::setTestNow(today()->setTime(11, 45, 0));

        $response = $this->actingAs($studentUser)->get(route('student.dashboard'));

        $response->assertStatus(200);
        $response->assertDontSee('pickupStatusBtn');
        $response->assertDontSee('dashboardReviewBtn');
    }

    public function test_student_dashboard_shows_review_button_after_distribution_until_end_of_day_and_saves_review(): void
    {
        [$sppg, $school, $studentUser, $student, $menu] = $this->seedDashboardContext();

        // After distribution ends (13:00 WITA)
        Carbon::setTestNow(today()->setTime(13, 0, 0));

        $response = $this->actingAs($studentUser)->get(route('student.dashboard'));

        $response->assertStatus(200);
        $response->assertDontSee('pickupStatusBtn');
        $response->assertSee('dashboardReviewBtn');
        $response->assertSee('reviewModal');
        $response->assertSee('Tulis Ulasan Makanan');

        // Still available at 23:59 WITA
        Carbon::setTestNow(today()->setTime(23, 59, 0));
        $lateResponse = $this->actingAs($studentUser)->get(route('student.dashboard'));
        $lateResponse->assertStatus(200);
        $lateResponse->assertSee('dashboardReviewBtn');

        // Save review from dashboard modal endpoint
        $this->actingAs($studentUser)
            ->postJson(route('student.review.save'), [
                'menu_id' => $menu->id,
                'rating' => 5,
                'comment' => 'Makanan sangat enak dan hangat.',
            ])
            ->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('student_reviews', [
            'student_id' => $student->id,
            'menu_id' => $menu->id,
            'rating' => 5,
            'comment' => 'Makanan sangat enak dan hangat.',
        ]);

        // Re-load dashboard shows edit mode button
        $updatedResponse = $this->actingAs($studentUser)->get(route('student.dashboard'));
        $updatedResponse->assertStatus(200);
        $updatedResponse->assertSee('Ubah Ulasan Makanan');
    }

    public function test_sppg_review_displays_student_reviews_filtered_by_day_tabs_nav_and_keeps_right_section(): void
    {
        [$sppg, $school, $studentUser, $student, $menu] = $this->seedDashboardContext();
        $sppgUser = User::create([
            'username' => 'sppg_rev_user',
            'email' => 'sppg_rev@example.test',
            'password_hash' => bcrypt('password'),
            'full_name' => 'Petugas SPPG Review',
            'role' => 'sppg',
            'institution' => $sppg->name,
            'status' => 'active',
        ]);

        StudentReview::create([
            'student_id' => $student->id,
            'menu_id' => $menu->id,
            'rating' => 5,
            'comment' => 'Ulasan Hari Ini Mantap',
            'created_at' => today()->setTime(13, 15, 0),
        ]);

        StudentReview::create([
            'student_id' => $student->id,
            'menu_id' => $menu->id,
            'rating' => 3,
            'comment' => 'Ulasan Kemarin Agak Dingin',
            'created_at' => today()->subDay()->setTime(13, 15, 0),
        ]);

        // Default today
        $todayResponse = $this->actingAs($sppgUser)->get(route('sppg.review'));
        $todayResponse->assertStatus(200);
        $todayResponse->assertSee('day-tabs-nav');
        $todayResponse->assertSee(route('sppg.review', ['date' => today()->subDay()->toDateString()]), false);
        $todayResponse->assertSee('Ulasan Hari Ini Mantap');
        $todayResponse->assertDontSee('Ulasan Kemarin Agak Dingin');
        $todayResponse->assertSee('Sebaran Rating Kepuasan');
        $todayResponse->assertSee('Menu Paling Disukai Siswa');

        // Yesterday tab
        $yesterdayResponse = $this->actingAs($sppgUser)->get(route('sppg.review', ['date' => today()->subDay()->toDateString()]));
        $yesterdayResponse->assertStatus(200);
        $yesterdayResponse->assertSee('Ulasan Kemarin Agak Dingin');
        $yesterdayResponse->assertDontSee('Ulasan Hari Ini Mantap');
    }

    public function test_sppg_dashboard_kpi_grid_reflects_database_values(): void
    {
        [$sppg, $school, $studentUser, $student, $menu] = $this->seedDashboardContext();
        $sppgUser = User::create([
            'username' => 'sppg_kpi_user',
            'email' => 'sppg_kpi@example.test',
            'password_hash' => bcrypt('password'),
            'full_name' => 'Petugas SPPG KPI',
            'role' => 'sppg',
            'institution' => $sppg->name,
            'status' => 'active',
        ]);

        StudentReview::create([
            'student_id' => $student->id,
            'menu_id' => $menu->id,
            'rating' => 2,
            'comment' => 'Perlu perbaikan rasa',
            'created_at' => today()->setTime(13, 0, 0),
        ]);

        $response = $this->actingAs($sppgUser)->get(route('sppg.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('250 <small>Porsi</small>', false);
        $response->assertSee('1 <small>Lembaga</small>', false);
        $response->assertSee('100% Tercakup');
        $response->assertSee('1 <small>Siklus Menu</small>', false);
        $response->assertSee('Dari 1 Total Menu');
        $response->assertSee('1 <small>Catatan</small>', false);
    }

    /**
     * @return array{0: SppgUnit, 1: School, 2: User, 3: Student, 4: Menu}
     */
    private function seedDashboardContext(): array
    {
        $sppg = SppgUnit::create([
            'code' => 'SPPG-REV-01',
            'name' => 'SPPG Review Test',
            'region' => 'Denpasar',
            'capacity' => 1000,
            'status' => 'active',
        ]);

        $school = School::create([
            'name' => 'SMP Negeri 1 Review',
            'npsn' => '50108888',
            'education_level' => 'SMP',
            'city' => 'Kota Denpasar',
            'district' => 'Denpasar Selatan',
            'address' => 'Jl. Review',
            'pic_name' => 'Made',
            'sppg_id' => $sppg->id,
            'status' => 'active',
        ]);

        $studentUser = User::create([
            'username' => 'student_rev_01',
            'email' => 'student_rev_01@example.test',
            'password_hash' => bcrypt('password'),
            'full_name' => 'Kadek Review',
            'role' => 'student',
            'institution' => $school->name,
            'status' => 'active',
        ]);

        $student = Student::create([
            'user_id' => $studentUser->id,
            'nisn' => '0085550001',
            'name' => 'Kadek Review',
            'school_id' => $school->id,
            'class_name' => 'VIII-A',
            'recipient_status' => 'active',
        ]);

        $menu = Menu::create([
            'name' => 'Paket Ayam Madu Review',
            'description' => 'Nasi, Ayam Madu, Sayur, Buah',
            'category' => 'regular',
            'calories' => 625,
            'carbs' => 70,
            'protein' => 27,
            'fat' => 15,
            'fiber' => 7.0,
            'image' => 'https://example.test/menu.jpg',
            'is_active' => true,
        ]);

        $schedule = MenuSchedule::create([
            'menu_id' => $menu->id,
            'sppg_id' => $sppg->id,
            'date' => today()->toDateString(),
            'cycle' => 'Minggu 50',
            'cutoff_time' => '20:00:00',
            'is_active' => true,
            'is_default' => true,
        ]);

        MenuSelection::create([
            'student_id' => $student->id,
            'schedule_id' => $schedule->id,
            'menu_id' => $menu->id,
            'consumption_status' => 'active',
            'created_at' => today()->subDay()->setTime(19, 0, 0),
        ]);

        Distribution::create([
            'sppg_id' => $sppg->id,
            'school_id' => $school->id,
            'date' => today()->toDateString(),
            'portion_count' => 250,
            'eta_start' => '11:30:00',
            'eta_end' => '12:30:00',
            'status' => 'delivered',
            'fleet' => 'Armada 01',
        ]);

        return [$sppg, $school, $studentUser, $student, $menu];
    }
}
