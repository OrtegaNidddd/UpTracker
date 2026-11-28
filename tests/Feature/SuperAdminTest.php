<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login_when_accessing_admin_panel(): void
    {
        $response = $this->get(route('admin.users.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_regular_user_cannot_access_super_admin_panel(): void
    {
        $user = User::factory()->create(['role' => User::ROLE_USER]);

        $response = $this->actingAs($user)->get(route('admin.users.index'));

        $response->assertForbidden();
    }

    public function test_super_admin_can_access_panel(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($superAdmin)->get(route('admin.users.index'));

        $response->assertOk();
        $response->assertSee('Centro de Mando Maestro — Super Administrador');
        $response->assertSee('Directorio y Permisos de Usuarios');
        $response->assertSee('Inventario Global de Endpoints');
        $response->assertSee($superAdmin->email);
    }

    public function test_super_admin_can_create_new_user_with_role(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($superAdmin)->post(route('admin.users.store'), [
            'name' => 'Nuevo Super Administrador',
            'email' => 'nuevo.superadmin@uptracker.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'nuevo.superadmin@uptracker.com',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
    }

    public function test_super_admin_can_update_user_role(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $targetUser = User::factory()->create(['role' => User::ROLE_USER]);

        $response = $this->actingAs($superAdmin)->patch(route('admin.users.role', $targetUser), [
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertEquals(User::ROLE_SUPER_ADMIN, $targetUser->fresh()->role);
        $this->assertTrue($targetUser->fresh()->isSuperAdmin());
    }

    public function test_super_admin_cannot_demote_themselves(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($superAdmin)->patch(route('admin.users.role', $superAdmin), [
            'role' => User::ROLE_USER,
        ]);

        $response->assertSessionHasErrors(['role']);
        $this->assertEquals(User::ROLE_SUPER_ADMIN, $superAdmin->fresh()->role);
    }

    public function test_super_admin_can_delete_another_user(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $targetUser = User::factory()->create(['role' => User::ROLE_USER]);

        $response = $this->actingAs($superAdmin)->delete(route('admin.users.destroy', $targetUser));

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $targetUser->id]);
    }

    public function test_super_admin_cannot_delete_themselves(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();

        $response = $this->actingAs($superAdmin)->delete(route('admin.users.destroy', $superAdmin));

        $response->assertSessionHasErrors(['delete']);
        $this->assertDatabaseHas('users', ['id' => $superAdmin->id]);
    }

    public function test_super_admin_can_view_any_monitored_service(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $otherUser = User::factory()->create();
        $service = Service::create([
            'user_id' => $otherUser->id,
            'name' => 'Endpoint Ajeno',
            'url' => 'https://example.com/api',
            'interval_seconds' => 60,
            'latency_threshold_ms' => 1000,
            'is_active' => true,
        ]);

        // Usuario ajeno no puede verlo (si no es admin)
        $anotherRegularUser = User::factory()->create();
        $this->actingAs($anotherRegularUser)
            ->get(route('services.show', $service))
            ->assertForbidden();

        // Super Admin sí puede inspeccionarlo
        $this->actingAs($superAdmin)
            ->get(route('services.show', $service))
            ->assertOk()
            ->assertSee('Endpoint Ajeno');
    }

    public function test_artisan_command_creates_super_admin_successfully(): void
    {
        $this->artisan('uptracker:super-admin', [
            'email' => 'artisan.super@uptracker.com',
            '--name' => 'CLI Super Admin',
            '--password' => 'secret1234',
        ])->assertSuccessful();

        $this->assertDatabaseHas('users', [
            'email' => 'artisan.super@uptracker.com',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
    }

    public function test_artisan_command_promotes_existing_user(): void
    {
        $existing = User::factory()->create([
            'email' => 'promote.me@uptracker.com',
            'role' => User::ROLE_USER,
        ]);

        $this->artisan('uptracker:super-admin', [
            'email' => 'promote.me@uptracker.com',
            '--promote' => true,
        ])->assertSuccessful();

        $this->assertEquals(User::ROLE_SUPER_ADMIN, $existing->fresh()->role);
    }

    public function test_super_admin_api_endpoints(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $regularUser = User::factory()->create();

        // Regular user blocked
        $this->actingAs($regularUser, 'sanctum')
            ->getJson(route('api.admin.overview'))
            ->assertForbidden();

        // Super admin authorized
        $response = $this->actingAs($superAdmin, 'sanctum')
            ->getJson(route('api.admin.overview'));

        $response->assertOk()
            ->assertJsonStructure([
                'system' => [
                    'total_users',
                    'max_users',
                    'super_admins_count',
                    'total_services',
                ],
                'cpu_telemetry',
            ]);

        // Users endpoint
        $usersResponse = $this->actingAs($superAdmin, 'sanctum')
            ->getJson(route('api.admin.users'));

        $usersResponse->assertOk()
            ->assertJsonStructure(['users']);
    }

    public function test_super_admin_can_view_all_endpoints_on_dashboard_via_view_all(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $userA = User::factory()->create(['name' => 'Cliente Alpha']);
        $userB = User::factory()->create(['name' => 'Cliente Beta']);

        Service::create([
            'user_id' => $userA->id,
            'name' => 'Servicio Alpha',
            'url' => 'https://alpha.example.com',
            'interval_seconds' => 60,
            'latency_threshold_ms' => 1000,
            'is_active' => true,
        ]);

        Service::create([
            'user_id' => $userB->id,
            'name' => 'Servicio Beta',
            'url' => 'https://beta.example.com',
            'interval_seconds' => 60,
            'latency_threshold_ms' => 1000,
            'is_active' => true,
        ]);

        // Dashboard normal solo muestra los del usuario autenticado
        $this->actingAs($superAdmin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Servicio Alpha');

        // Con view_all=1 el Super Admin ve todos los servicios del cluster
        $response = $this->actingAs($superAdmin)
            ->get(route('dashboard', ['view_all' => 1]));

        $response->assertOk();
        $response->assertSee('Servicio Alpha');
        $response->assertSee('Servicio Beta');
        $response->assertSee('Cliente Alpha');
        $response->assertSee('Cliente Beta');
    }

    public function test_super_admin_can_filter_dashboard_by_specific_user(): void
    {
        $superAdmin = User::factory()->superAdmin()->create();
        $userA = User::factory()->create(['name' => 'Cliente Alpha']);
        $userB = User::factory()->create(['name' => 'Cliente Beta']);

        Service::create([
            'user_id' => $userA->id,
            'name' => 'Servicio Alpha',
            'url' => 'https://alpha.example.com',
            'interval_seconds' => 60,
            'latency_threshold_ms' => 1000,
            'is_active' => true,
        ]);

        Service::create([
            'user_id' => $userB->id,
            'name' => 'Servicio Beta',
            'url' => 'https://beta.example.com',
            'interval_seconds' => 60,
            'latency_threshold_ms' => 1000,
            'is_active' => true,
        ]);

        // Filtrando por Cliente Beta
        $response = $this->actingAs($superAdmin)
            ->get(route('dashboard', ['filter_user_id' => $userB->id]));

        $response->assertOk();
        $response->assertSee('Servicio Beta');
        $response->assertDontSee('Servicio Alpha');
    }
}
