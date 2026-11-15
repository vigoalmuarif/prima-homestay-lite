<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MasterUserTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $frontDesk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->admin = User::where('email', 'admin@primahomestay.com')->first();
        $this->frontDesk = User::where('email', 'frontdesk@primahomestay.com')->first();
    }

    public function test_admin_can_render_users_index_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('master.users.index'));

        $response->assertOk();
        $response->assertSee('Pengguna Sistem (Staf Homestay)');
        $response->assertSee('Tambah Staf Baru');
        $response->assertSee('admin@primahomestay.com');
        $response->assertSee('frontdesk@primahomestay.com');
    }

    public function test_front_desk_is_forbidden_from_users_index(): void
    {
        $response = $this->actingAs($this->frontDesk)->get(route('master.users.index'));

        $response->assertForbidden();
    }

    public function test_admin_can_create_new_frontdesk_user(): void
    {
        $response = $this->actingAs($this->admin)->post(route('master.users.store'), [
            'name' => 'Budi Resepsionis',
            'email' => 'budi@primahomestay.com',
            'role' => 'Front Desk',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('master.users.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'name' => 'Budi Resepsionis',
            'email' => 'budi@primahomestay.com',
        ]);

        $newUser = User::where('email', 'budi@primahomestay.com')->first();
        $this->assertTrue(Hash::check('secret123', $newUser->password));
        $this->assertTrue($newUser->hasRole('Front Desk'));
    }

    public function test_validation_fails_for_duplicate_email(): void
    {
        $response = $this->actingAs($this->admin)->post(route('master.users.store'), [
            'name' => 'Duplikat Admin',
            'email' => 'admin@primahomestay.com',
            'role' => 'Front Desk',
            'password' => 'secret123',
        ]);

        $response->assertSessionHasErrors('email');
    }

    public function test_admin_can_update_user(): void
    {
        $response = $this->actingAs($this->admin)->put(route('master.users.update', $this->frontDesk), [
            'name' => 'Front Desk Updated',
            'email' => 'frontdesk.updated@primahomestay.com',
            'role' => 'Front Desk',
            'password' => 'newpassword123',
        ]);

        $response->assertRedirect(route('master.users.index'));
        $response->assertSessionHas('success');

        $this->frontDesk->refresh();
        $this->assertEquals('Front Desk Updated', $this->frontDesk->name);
        $this->assertEquals('frontdesk.updated@primahomestay.com', $this->frontDesk->email);
        $this->assertTrue(Hash::check('newpassword123', $this->frontDesk->password));
    }

    public function test_admin_cannot_demote_themselves(): void
    {
        $response = $this->actingAs($this->admin)->put(route('master.users.update', $this->admin), [
            'name' => $this->admin->name,
            'email' => $this->admin->email,
            'role' => 'Front Desk',
        ]);

        $response->assertSessionHas('error');
        $this->admin->refresh();
        $this->assertTrue($this->admin->hasRole('Admin'));
    }

    public function test_admin_can_delete_other_user(): void
    {
        $targetUser = User::factory()->create();
        $targetUser->assignRole('Front Desk');

        $response = $this->actingAs($this->admin)->delete(route('master.users.destroy', $targetUser));

        $response->assertRedirect(route('master.users.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $targetUser->id]);
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $response = $this->actingAs($this->admin)->delete(route('master.users.destroy', $this->admin));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_admin_cannot_delete_the_only_remaining_admin(): void
    {
        // Pastikan hanya ada 1 admin
        $this->assertEquals(1, User::role('Admin')->count());

        $response = $this->actingAs($this->admin)->delete(route('master.users.destroy', $this->admin));

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $this->admin->id]);
    }

    public function test_can_filter_users_by_role_and_search_by_keyword(): void
    {
        $response = $this->actingAs($this->admin)->get(route('master.users.index', [
            'search' => 'admin@primahomestay.com',
            'role' => 'Admin',
        ]));

        $response->assertOk();
        $response->assertSee('Administrator Prima Homestay');
        $response->assertDontSee('Front Desk Staff');
    }
}
