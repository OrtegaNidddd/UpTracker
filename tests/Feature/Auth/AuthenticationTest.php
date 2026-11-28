<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'role' => User::ROLE_USER,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_super_admin_can_authenticate_and_redirects_to_admin_panel(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $response = $this->post('/login', [
            'email' => $superAdmin->email,
            'password' => 'password',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('admin.dashboard', absolute: false));
    }

    public function test_regular_user_cannot_login_selecting_super_admin_role(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['role']);
    }

    public function test_super_admin_cannot_login_selecting_user_role(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $response = $this->from('/login')->post('/login', [
            'email' => $superAdmin->email,
            'password' => 'password',
            'role' => User::ROLE_USER,
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['role']);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
