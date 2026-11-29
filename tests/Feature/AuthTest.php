<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Sign In to Dashboard');
        $response->assertSee('Lupa Password?');
    }

    public function test_admin_seeder_creates_first_admin_account(): void
    {
        $this->seed(AdminSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@sigudang.com',
            'role' => 'Admin',
        ]);
    }

    public function test_user_can_register_and_automatically_gets_staff_role(): void
    {
        $this->get('/register')->assertStatus(200);

        $response = $this->post('/register', [
            'name' => 'Budi Staff',
            'email' => 'budi@sigudang.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('login'));
        $this->assertDatabaseHas('users', [
            'email' => 'budi@sigudang.test',
            'role' => 'Staff',
        ]);
    }

    public function test_user_can_reset_password_via_forgot_password_page(): void
    {
        $user = User::factory()->create([
            'email' => 'staff@sigudang.test',
            'password' => Hash::make('oldpassword'),
            'role' => 'Staff',
        ]);

        $this->get('/forgot-password')->assertStatus(200);

        $response = $this->post('/forgot-password', [
            'email' => 'staff@sigudang.test',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => 'staff@sigudang.test',
            'password' => 'newpassword123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user->fresh());
    }

    public function test_user_can_login_with_valid_credentials_and_sees_role_in_header_and_sidebar(): void
    {
        $user = User::factory()->create([
            'name' => 'Admin Gudang',
            'email' => 'admin@sigudang.test',
            'role' => 'Admin',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@sigudang.test',
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('last_login');

        $dashboard = $this->get('/');
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Admin Gudang');
        $dashboard->assertSee('Admin');
        $dashboard->assertSee('Last login:');
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        User::factory()->create([
            'email' => 'admin@sigudang.test',
            'role' => 'Admin',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'admin@sigudang.test',
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
    }

    public function test_authenticated_user_is_redirected_from_login_to_dashboard(): void
    {
        $user = User::factory()->create(['role' => 'Staff']);

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect(route('dashboard'));
    }

    public function test_user_can_logout_and_session_is_invalidated(): void
    {
        $user = User::factory()->create(['role' => 'Staff']);

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));

        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_unauthenticated_users_are_redirected_from_protected_routes(): void
    {
        $this->get('/items')->assertRedirect(route('login'));
        $this->get('/categories')->assertRedirect(route('login'));
        $this->get('/user')->assertRedirect(route('login'));
    }

    public function test_staff_can_access_items_and_categories_but_gets_403_on_user_management(): void
    {
        $staff = User::factory()->create(['role' => 'Staff']);

        $this->actingAs($staff)->get('/items')->assertStatus(200);
        $this->actingAs($staff)->get('/categories')->assertStatus(200);
        $this->actingAs($staff)->get('/user')->assertStatus(403);
    }

    public function test_admin_can_access_user_management_and_create_user_with_role(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);

        $this->actingAs($admin)->get('/user')->assertStatus(200);

        $response = $this->actingAs($admin)->post('/user', [
            'name' => 'Staff Baru',
            'email' => 'staffbaru@sigudang.test',
            'role' => 'Staff',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('user.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'staffbaru@sigudang.test',
            'role' => 'Staff',
        ]);
    }
}
