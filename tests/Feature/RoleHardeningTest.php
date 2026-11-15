<?php

namespace Tests\Feature;

use App\Models\OperationalCategory;
use App\Models\RoomType;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $frontDesk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

        $this->admin = User::where('email', 'admin@primahomestay.com')->first();
        $this->frontDesk = User::where('email', 'frontdesk@primahomestay.com')->first();
    }

    public function test_front_desk_can_access_daily_operations(): void
    {
        // 1. Dashboard
        $response = $this->actingAs($this->frontDesk)->get(route('dashboard'));
        $response->assertStatus(200);

        // 2. Daftar Reservasi & Buat Reservasi
        $response = $this->actingAs($this->frontDesk)->get(route('reservations.index'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->frontDesk)->get(route('reservations.create'));
        $response->assertStatus(200);

        // 3. Jatah Makan
        $response = $this->actingAs($this->frontDesk)->get(route('meal-allowances.index'));
        $response->assertStatus(200);

        // 4. Invoices
        $response = $this->actingAs($this->frontDesk)->get(route('invoices.index'));
        $response->assertStatus(200);

        // 5. Buku Tamu
        $response = $this->actingAs($this->frontDesk)->get(route('master.guests.index'));
        $response->assertStatus(200);

        // 6. Kas Operasional (Bisa akses dan mencatat transaksi kas)
        $response = $this->actingAs($this->frontDesk)->get(route('operations.cash.index'));
        $response->assertStatus(200);

        $category = OperationalCategory::create([
            'name' => 'Belanja Gas & Galon',
            'transaction_type' => 'expense',
            'is_active' => true,
        ]);

        $storeCashResponse = $this->actingAs($this->frontDesk)->post(route('operations.cash.store'), [
            'transaction_type' => 'expense',
            'category_id' => $category->id,
            'transaction_date' => now()->toDateString(),
            'amount' => 45000,
            'description' => 'Beli galon air dan gas dapur',
        ]);
        $storeCashResponse->assertRedirect(route('operations.cash.index'));

        // 7. Laporan Operasional (Okupansi & Konsumsi Layanan)
        $response = $this->actingAs($this->frontDesk)->get(route('reports.occupancy'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->frontDesk)->get(route('reports.operations'));
        $response->assertStatus(200);
    }

    public function test_front_desk_is_forbidden_from_admin_sensitive_features(): void
    {
        // 1. Dilarang menambah/mengubah Room Types (Tarif Kamar)
        $response = $this->actingAs($this->frontDesk)->post(route('master.room-types.store'), [
            'name' => 'VIP Suite',
            'base_price' => 500000,
        ]);
        $response->assertStatus(403);

        // 2. Dilarang mengakses Kategori Kas Operasional
        $response = $this->actingAs($this->frontDesk)->get(route('master.operational-categories.index'));
        $response->assertStatus(403);

        // 3. Dilarang mengakses Metode Pembayaran
        $response = $this->actingAs($this->frontDesk)->get(route('master.payment-methods.index'));
        $response->assertStatus(403);

        // 4. Dilarang melihat Laporan Arus Kas & Keuangan (Khusus Owner/Admin)
        $response = $this->actingAs($this->frontDesk)->get(route('reports.financial'));
        $response->assertStatus(403);

        // 5. Dilarang mengelola Pengguna Sistem
        $response = $this->actingAs($this->frontDesk)->get(route('master.users.index'));
        $response->assertStatus(403);
    }

    public function test_admin_has_unrestricted_access(): void
    {
        // Admin bisa akses seluruh fitur sensitif
        $response = $this->actingAs($this->admin)->get(route('master.operational-categories.index'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->admin)->get(route('master.payment-methods.index'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->admin)->get(route('master.users.index'));
        $response->assertStatus(200);

        $response = $this->actingAs($this->admin)->get(route('reports.financial'));
        $response->assertStatus(200);
    }
}
