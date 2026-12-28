<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AuthDatabaseTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_can_login_with_username_and_password(): void
    {
        $response = $this->postJson('/login', [
            'username' => 'admin',
            'password' => 'password',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'role' => 'admin',
            ]);
    }

    public function test_student_can_login_with_nisn(): void
    {
        $response = $this->postJson('/login', [
            'username' => '0081234567',
            'password' => '123',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'success',
                'role' => 'student',
            ]);
    }

    public function test_login_page_displays_demo_button(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200)
            ->assertSee(route('demo'), false)
            ->assertSee('Mode Demo');
    }

    public function test_demo_page_can_be_rendered(): void
    {
        $response = $this->get('/demo');

        $response->assertStatus(200)
            ->assertSee('Mode Demo Cepat')
            ->assertSee(route('demo.login'), false);
    }

    public function test_user_can_quick_login_via_demo_for_each_role(): void
    {
        $roleRedirects = [
            'student' => route('student.dashboard'),
            'sppg' => route('sppg.dashboard'),
            'admin' => route('admin.dashboard'),
        ];

        foreach ($roleRedirects as $role => $expectedRedirect) {
            $response = $this->post('/demo/login', ['role' => $role]);

            $response->assertRedirect($expectedRedirect);
            $this->assertAuthenticated();
            $this->post('/logout');
        }
    }
}
