<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Guest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class MasterPaymentMethodTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('master.payment-methods.view');
        Permission::findOrCreate('master.payment-methods.manage');
    }

    public function test_can_render_master_payment_methods_index(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('master.payment-methods.view');

        PaymentMethod::create([
            'name' => 'Transfer Bank BCA',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('master.payment-methods.index'));

        $response->assertStatus(200);
        $response->assertSee('Metode Pembayaran');
        $response->assertSee('Transfer Bank BCA');
    }

    public function test_can_filter_payment_methods(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('master.payment-methods.view');

        PaymentMethod::create([
            'name' => 'QRIS Dinamis',
            'is_active' => true,
        ]);

        PaymentMethod::create([
            'name' => 'Cek Giro Lama',
            'is_active' => false,
        ]);

        $response = $this->actingAs($user)->get(route('master.payment-methods.index', [
            'search' => 'QRIS',
            'status' => '1',
        ]));

        $response->assertStatus(200);
        $response->assertSee('QRIS Dinamis');
        $response->assertDontSee('Cek Giro Lama');
    }

    public function test_can_create_new_payment_method(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('master.payment-methods.manage');

        $response = $this->actingAs($user)->post(route('master.payment-methods.store'), [
            'name' => 'Transfer Mandiri',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('master.payment-methods.index'));
        $this->assertDatabaseHas('payment_methods', [
            'name' => 'Transfer Mandiri',
            'is_active' => true,
        ]);
    }

    public function test_can_update_existing_payment_method(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('master.payment-methods.manage');

        $method = PaymentMethod::create([
            'name' => 'Tunai Kasir',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->put(route('master.payment-methods.update', $method), [
            'name' => 'Tunai / Cash',
            'is_active' => '0',
        ]);

        $response->assertRedirect(route('master.payment-methods.index'));
        $this->assertDatabaseHas('payment_methods', [
            'id' => $method->id,
            'name' => 'Tunai / Cash',
            'is_active' => false,
        ]);
    }

    public function test_can_delete_payment_method_without_payments(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('master.payment-methods.manage');

        $method = PaymentMethod::create([
            'name' => 'Kartu Debit BNI',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->delete(route('master.payment-methods.destroy', $method));

        $response->assertRedirect(route('master.payment-methods.index'));
        $this->assertDatabaseMissing('payment_methods', [
            'id' => $method->id,
        ]);
    }

    public function test_cannot_delete_payment_method_with_payments(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('master.payment-methods.manage');

        $method = PaymentMethod::create([
            'name' => 'BCA Virtual Account',
            'is_active' => true,
        ]);

        $guest = Guest::create([
            'name' => 'Budi Santoso',
            'phone' => '081234567890',
            'identity_number' => '3201123456780001',
        ]);

        $reservation = Reservation::create([
            'reservation_number' => 'RSV-PAY-001',
            'primary_guest_id' => $guest->id,
            'check_in_date' => now()->toDateString(),
            'check_out_date' => now()->addDays(2)->toDateString(),
            'status' => 'confirmed',
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-PAY-001',
            'reservation_id' => $reservation->id,
            'invoice_date' => now()->toDateString(),
            'subtotal' => 700000,
            'discount_total' => 0,
            'tax_total' => 0,
            'grand_total' => 700000,
            'paid_amount' => 350000,
            'status' => InvoiceStatus::PARTIALLY_PAID,
        ]);

        Payment::create([
            'payment_number' => 'PAY-TEST-001',
            'invoice_id' => $invoice->id,
            'payment_method_id' => $method->id,
            'amount' => 350000,
            'paid_at' => now(),
            'status' => 'completed',
            'received_by' => $user->id,
        ]);

        $response = $this->actingAs($user)->delete(route('master.payment-methods.destroy', $method));

        $response->assertRedirect(route('master.payment-methods.index'));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('payment_methods', [
            'id' => $method->id,
        ]);
    }

    public function test_validation_fails_for_duplicate_or_invalid_payment_method(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('master.payment-methods.manage');

        PaymentMethod::create([
            'name' => 'OVO Wallet',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->post(route('master.payment-methods.store'), [
            'name' => 'OVO Wallet',
            'is_active' => '1',
        ]);

        $response->assertSessionHasErrors(['name']);
    }
}
