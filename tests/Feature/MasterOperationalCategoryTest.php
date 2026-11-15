<?php

namespace Tests\Feature;

use App\Models\OperationalCategory;
use App\Models\OperationalTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class MasterOperationalCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('master.operations.view');
        Permission::findOrCreate('master.operations.manage');
    }

    public function test_can_render_master_operational_categories_index(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('master.operations.view');

        OperationalCategory::create([
            'name' => 'Listrik & Air',
            'transaction_type' => 'expense',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('master.operational-categories.index'));

        $response->assertStatus(200);
        $response->assertSee('Kategori Kas Operasional');
        $response->assertSee('Listrik &amp; Air', false);
    }

    public function test_can_filter_operational_categories(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('master.operations.view');

        OperationalCategory::create([
            'name' => 'Listrik PLN',
            'transaction_type' => 'expense',
            'is_active' => true,
        ]);

        OperationalCategory::create([
            'name' => 'Bunga Bank',
            'transaction_type' => 'income',
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->get(route('master.operational-categories.index', [
            'search' => 'Listrik',
            'transaction_type' => 'expense',
            'status' => '1',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Listrik PLN');
        $response->assertDontSee('Bunga Bank');
    }

    public function test_can_create_new_operational_category(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('master.operations.manage');

        $response = $this->actingAs($user)->post(route('master.operational-categories.store'), [
            'name' => 'Pemeliharaan AC',
            'transaction_type' => 'expense',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('master.operational-categories.index'));
        $this->assertDatabaseHas('operational_categories', [
            'name' => 'Pemeliharaan AC',
            'transaction_type' => 'expense',
            'is_active' => true,
        ]);
    }

    public function test_can_update_existing_operational_category(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('master.operations.manage');

        $category = OperationalCategory::create([
            'name' => 'Sembako Dapur',
            'transaction_type' => 'expense',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->put(route('master.operational-categories.update', $category), [
            'name' => 'Bahan Baku & Sembako',
            'transaction_type' => 'both',
            'is_active' => '0',
        ]);

        $response->assertRedirect(route('master.operational-categories.index'));
        $this->assertDatabaseHas('operational_categories', [
            'id' => $category->id,
            'name' => 'Bahan Baku & Sembako',
            'transaction_type' => 'both',
            'is_active' => false,
        ]);
    }

    public function test_can_delete_operational_category_without_transactions(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('master.operations.manage');

        $category = OperationalCategory::create([
            'name' => 'Promosi Medsos',
            'transaction_type' => 'expense',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->delete(route('master.operational-categories.destroy', $category));

        $response->assertRedirect(route('master.operational-categories.index'));
        $this->assertDatabaseMissing('operational_categories', [
            'id' => $category->id,
        ]);
    }

    public function test_cannot_delete_operational_category_with_transactions(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('master.operations.manage');

        $category = OperationalCategory::create([
            'name' => 'Biaya Sampah',
            'transaction_type' => 'expense',
            'is_active' => true,
        ]);

        OperationalTransaction::create([
            'category_id' => $category->id,
            'transaction_number' => 'OP-TEST-001',
            'transaction_type' => 'expense',
            'transaction_date' => now()->toDateString(),
            'amount' => 50000,
            'description' => 'Iuran sampah lingkungan',
            'created_by' => $user->id,
        ]);

        $response = $this->actingAs($user)->delete(route('master.operational-categories.destroy', $category));

        $response->assertRedirect(route('master.operational-categories.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('operational_categories', [
            'id' => $category->id,
        ]);
    }

    public function test_validation_fails_for_duplicate_or_invalid_operational_category(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('master.operations.manage');

        OperationalCategory::create([
            'name' => 'Kas Bon Karyawan',
            'transaction_type' => 'expense',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('master.operational-categories.store'), [
            'name' => 'Kas Bon Karyawan',
            'transaction_type' => 'invalid_type',
            'is_active' => '1',
        ]);

        $response->assertSessionHasErrors(['name', 'transaction_type']);
    }
}
