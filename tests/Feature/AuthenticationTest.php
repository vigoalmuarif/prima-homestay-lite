<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $frontDeskUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->adminUser = User::where('email', 'admin@primahomestay.com')->first();
        $this->frontDeskUser = User::where('email', 'frontdesk@primahomestay.com')->first();
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get(route('signin'));

        $response->assertOk();
        $response->assertSee('Prima Homestay');
        $response->assertSee('Masuk ke Sistem');
        $response->assertSee('Alamat Email Staf');
        $response->assertSee('admin@primahomestay.com');
        $response->assertSee('frontdesk@primahomestay.com');
    }

    public function test_authenticated_user_visiting_login_screen_is_redirected_to_dashboard(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('signin'));

        $response->assertRedirect(route('dashboard'));
    }

    public function test_user_can_authenticate_with_valid_credentials(): void
    {
        $response = $this->post(route('signin.submit'), [
            'email' => 'admin@primahomestay.com',
            'password' => 'password123',
        ]);

        $this->assertAuthenticatedAs($this->adminUser);
        $response->assertRedirect(route('dashboard'));
    }

    public function test_user_cannot_authenticate_with_invalid_password(): void
    {
        $response = $this->from(route('signin'))->post(route('signin.submit'), [
            'email' => 'admin@primahomestay.com',
            'password' => 'wrong-password-here',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('signin'));
        $response->assertSessionHasErrors('email');
    }

    public function test_unauthenticated_user_accessing_dashboard_is_redirected_to_signin(): void
    {
        $response = $this->get(route('dashboard'));

        $response->assertRedirect(route('signin'));
    }

    public function test_user_can_logout_successfully(): void
    {
        $response = $this->actingAs($this->adminUser)->post(route('logout'));

        $this->assertGuest();
        $response->assertRedirect(route('signin'));
        $response->assertSessionHas('status', 'Anda telah berhasil keluar.');
    }

    public function test_header_user_dropdown_renders_admin_role_badge(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee($this->adminUser->name);
        $response->assertSee('Admin');
        $response->assertSee('admin@primahomestay.com');
    }

    public function test_header_user_dropdown_renders_front_desk_role_badge(): void
    {
        $response = $this->actingAs($this->frontDeskUser)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee($this->frontDeskUser->name);
        $response->assertSee('Front Desk');
        $response->assertSee('frontdesk@primahomestay.com');
    }
}
