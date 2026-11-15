<?php

use App\Actions\Billing\GenerateReservationInvoiceAction;
use App\Actions\Billing\RecordPaymentAction;
use App\Actions\Billing\VoidInvoiceAction;
use App\Actions\Billing\VoidPaymentAction;
use App\Actions\Reservations\CreateReservationAction;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Guest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Room;
use App\Models\Service;
use App\Models\ServiceTransaction;
use App\Models\ServiceTransactionItem;
use App\Models\User;
use App\Models\ReservationVehicleRental;
use Carbon\Carbon;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
    $this->seed(MasterDataSeeder::class);

    $this->createReservationAction = app(CreateReservationAction::class);
    $this->generateInvoiceAction = app(GenerateReservationInvoiceAction::class);
    $this->recordPaymentAction = app(RecordPaymentAction::class);
    $this->voidInvoiceAction = app(VoidInvoiceAction::class);
    $this->voidPaymentAction = app(VoidPaymentAction::class);

    $this->guest = Guest::first();
    $this->room101 = Room::where('room_number', '101')->first();
    $this->admin = User::where('email', 'admin@primahomestay.com')->first();
    $this->cashMethod = PaymentMethod::where('code', 'CASH')->first()
        ?? PaymentMethod::firstOrCreate(['name' => 'Tunai', 'type' => 'cash', 'is_active' => true], ['code' => 'CASH']);
    $this->transferMethod = PaymentMethod::where('type', 'transfer')->first()
        ?? PaymentMethod::firstOrCreate(['name' => 'Transfer Bank', 'type' => 'transfer', 'is_active' => true], ['code' => 'TRF']);
});

test('can generate invoice for reservation with room charges and snapshots', function () {
    $this->actingAs($this->admin);

    $checkIn = Carbon::now('Asia/Jakarta')->addDays(1)->setTime(14, 0);
    $checkOut = Carbon::now('Asia/Jakarta')->addDays(3)->setTime(12, 0);

    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'created_by' => $this->admin->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'guest_count' => 2,
                'check_in_date' => $checkIn->toDateTimeString(),
                'check_out_date' => $checkOut->toDateTimeString(),
            ],
        ],
    ]);

    $response = $this->post(route('invoices.generate', $reservation));
    $response->assertRedirect();

    $invoice = Invoice::where('reservation_id', $reservation->id)->first();
    expect($invoice)->not->toBeNull()
        ->and($invoice->invoice_number)->toStartWith('INV-')
        ->and($invoice->status)->toBe(InvoiceStatus::UNPAID)
        ->and($invoice->grand_total)->toBeGreaterThan(0)
        ->and($invoice->outstanding_balance)->toBe($invoice->grand_total)
        ->and($invoice->paid_amount)->toBe(0);

    // Verify snapshot line item
    $roomItem = $invoice->items()->where('source_type', 'room_charge')->first();
    expect($roomItem)->not->toBeNull()
        ->and($roomItem->quantity)->toBe(2) // 2 nights
        ->and($roomItem->unit_price_snapshot)->toBe($this->room101->roomType->base_price)
        ->and($roomItem->unit_price)->toBe($this->room101->roomType->base_price);
});

test('invoice calculates early checkin, services, vehicle rentals, and meal excess', function () {
    $this->actingAs($this->admin);

    $checkIn = Carbon::now('Asia/Jakarta')->addDays(1)->setTime(7, 0);
    $checkOut = Carbon::now('Asia/Jakarta')->addDays(2)->setTime(12, 0);

    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'created_by' => $this->admin->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'guest_count' => 2,
                'check_in_date' => $checkIn->toDateTimeString(),
                'check_out_date' => $checkOut->toDateTimeString(),
            ],
        ],
    ]);

    // Attach early check-in surcharge
    $alloc = $reservation->rooms->first();
    $alloc->update(['early_checkin_surcharge' => 175000]);

    // Attach vehicle rental
    ReservationVehicleRental::create([
        'reservation_id' => $reservation->id,
        'vehicle_name_snapshot' => 'Honda Beat',
        'daily_rate_snapshot' => 75000,
        'quantity' => 1,
        'rental_days' => 1,
        'agreed_price' => 75000,
        'rental_start_at' => $checkIn,
        'rental_end_at' => $checkOut,
        'status' => 'active',
    ]);

    // Attach completed service transaction (non-food e.g. Laundry)
    $service = Service::where('name', 'like', '%Laundry%')->first() ?? Service::first();
    $serviceTrx = ServiceTransaction::create([
        'reservation_id' => $reservation->id,
        'room_id' => $this->room101->id,
        'transaction_number' => 'SRV-TEST-001',
        'subtotal' => 50000,
        'total_amount' => 50000,
        'status' => 'completed',
        'transaction_date' => $checkIn,
    ]);

    ServiceTransactionItem::create([
        'service_transaction_id' => $serviceTrx->id,
        'service_id' => $service->id,
        'service_name_snapshot' => $service->name,
        'unit_price_snapshot' => 50000,
        'cost_price_snapshot' => 20000,
        'quantity' => 1,
        'line_total' => 50000,
    ]);

    $invoice = $this->generateInvoiceAction->execute($reservation, $this->admin->id);

    expect($invoice->items()->where('source_type', 'early_checkin_surcharge')->count())->toBe(1)
        ->and($invoice->items()->where('source_type', 'vehicle_rental')->count())->toBe(1)
        ->and($invoice->items()->where('source_type', 'service_order')->count())->toBe(1)
        ->and($invoice->items()->where('source_type', 'room_charge')->count())->toBe(1);

    // total_charge already includes early_checkin_surcharge (room_price * 1 + 175000)
    $expectedTotal = (int) $alloc->total_charge + 75000 + 50000;
    expect($invoice->grand_total)->toBe($expectedTotal);
});

test('can record partial and full payments transitioning invoice status', function () {
    $this->actingAs($this->admin);

    $checkIn = Carbon::now('Asia/Jakarta')->addDays(1)->setTime(14, 0);
    $checkOut = Carbon::now('Asia/Jakarta')->addDays(2)->setTime(12, 0);

    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'created_by' => $this->admin->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'guest_count' => 1,
                'check_in_date' => $checkIn->toDateTimeString(),
                'check_out_date' => $checkOut->toDateTimeString(),
            ],
        ],
    ]);

    $invoice = $this->generateInvoiceAction->execute($reservation, $this->admin->id);
    $grandTotal = $invoice->grand_total;
    $dpAmount = (int) ($grandTotal / 2);

    // 1. Partial payment (DP)
    $responseDp = $this->post(route('invoices.payments.store', $invoice), [
        'payment_method_id' => $this->transferMethod->id,
        'amount' => $dpAmount,
        'paid_at' => now('Asia/Jakarta')->toDateTimeString(),
        'reference_number' => 'REF-DP-12345',
        'notes' => 'Uang muka reservasi',
    ]);
    $responseDp->assertRedirect(route('invoices.show', $invoice));

    $invoice->refresh();
    expect($invoice->status)->toBe(InvoiceStatus::PARTIALLY_PAID)
        ->and($invoice->paid_amount)->toBe($dpAmount)
        ->and($invoice->outstanding_balance)->toBe($grandTotal - $dpAmount);

    $paymentDp = Payment::where('invoice_id', $invoice->id)->first();
    expect($paymentDp->payment_number)->toStartWith('PAY-')
        ->and($paymentDp->status)->toBe(PaymentStatus::COMPLETED);

    // 2. Full settlement (Pelunasan)
    $remaining = $invoice->outstanding_balance;
    $responsePelunasan = $this->post(route('invoices.payments.store', $invoice), [
        'payment_method_id' => $this->cashMethod->id,
        'amount' => $remaining,
        'paid_at' => now('Asia/Jakarta')->toDateTimeString(),
        'notes' => 'Pelunasan sisa tagihan',
    ]);
    $responsePelunasan->assertRedirect(route('invoices.show', $invoice));

    $invoice->refresh();
    expect($invoice->status)->toBe(InvoiceStatus::PAID)
        ->and($invoice->paid_amount)->toBe($grandTotal)
        ->and($invoice->outstanding_balance)->toBe(0)
        ->and($invoice->is_settled)->toBeTrue();
});

test('rejects payment exceeding outstanding balance', function () {
    $this->actingAs($this->admin);

    $checkIn = Carbon::now('Asia/Jakarta')->addDays(1)->setTime(14, 0);
    $checkOut = Carbon::now('Asia/Jakarta')->addDays(2)->setTime(12, 0);

    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'created_by' => $this->admin->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'guest_count' => 1,
                'check_in_date' => $checkIn->toDateTimeString(),
                'check_out_date' => $checkOut->toDateTimeString(),
            ],
        ],
    ]);

    $invoice = $this->generateInvoiceAction->execute($reservation, $this->admin->id);

    $overpayAmount = $invoice->outstanding_balance + 50000;

    $response = $this->post(route('invoices.payments.store', $invoice), [
        'payment_method_id' => $this->cashMethod->id,
        'amount' => $overpayAmount,
        'paid_at' => now('Asia/Jakarta')->toDateTimeString(),
    ]);

    $response->assertSessionHasErrors(['amount']);
    expect(Payment::where('invoice_id', $invoice->id)->count())->toBe(0);
});

test('void payment adjusts invoice paid amount and restores outstanding balance', function () {
    $this->actingAs($this->admin);

    $checkIn = Carbon::now('Asia/Jakarta')->addDays(1)->setTime(14, 0);
    $checkOut = Carbon::now('Asia/Jakarta')->addDays(2)->setTime(12, 0);

    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'created_by' => $this->admin->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'guest_count' => 1,
                'check_in_date' => $checkIn->toDateTimeString(),
                'check_out_date' => $checkOut->toDateTimeString(),
            ],
        ],
    ]);

    $invoice = $this->generateInvoiceAction->execute($reservation, $this->admin->id);

    $payment = $this->recordPaymentAction->execute($invoice, [
        'payment_method_id' => $this->cashMethod->id,
        'amount' => $invoice->grand_total,
    ], $this->admin->id);

    $invoice->refresh();
    expect($invoice->status)->toBe(InvoiceStatus::PAID);

    // Void the payment
    $response = $this->post(route('payments.void', $payment), [
        'void_reason' => 'Salah input nominal transfer bank',
    ]);
    $response->assertRedirect(route('invoices.show', $invoice));

    $payment->refresh();
    $invoice->refresh();

    expect($payment->status)->toBe(PaymentStatus::VOID)
        ->and($payment->void_reason)->toBe('Salah input nominal transfer bank')
        ->and($invoice->status)->toBe(InvoiceStatus::UNPAID)
        ->and($invoice->paid_amount)->toBe(0)
        ->and($invoice->outstanding_balance)->toBe($invoice->grand_total);
});

test('void invoice cancels invoice and any completed payments', function () {
    $this->actingAs($this->admin);

    $checkIn = Carbon::now('Asia/Jakarta')->addDays(1)->setTime(14, 0);
    $checkOut = Carbon::now('Asia/Jakarta')->addDays(2)->setTime(12, 0);

    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'created_by' => $this->admin->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'guest_count' => 1,
                'check_in_date' => $checkIn->toDateTimeString(),
                'check_out_date' => $checkOut->toDateTimeString(),
            ],
        ],
    ]);

    $invoice = $this->generateInvoiceAction->execute($reservation, $this->admin->id);
    $payment = $this->recordPaymentAction->execute($invoice, [
        'payment_method_id' => $this->cashMethod->id,
        'amount' => 100000,
    ], $this->admin->id);

    $response = $this->post(route('invoices.void', $invoice), [
        'void_reason' => 'Reservasi batal atas permintaan tamu',
    ]);
    $response->assertRedirect(route('invoices.show', $invoice));

    $invoice->refresh();
    $payment->refresh();

    expect($invoice->status)->toBe(InvoiceStatus::VOID)
        ->and($invoice->void_reason)->toBe('Reservasi batal atas permintaan tamu')
        ->and($payment->status)->toBe(PaymentStatus::VOID);
});

test('can render invoice index, show, print, and payment receipt views', function () {
    $this->actingAs($this->admin);

    $checkIn = Carbon::now('Asia/Jakarta')->addDays(1)->setTime(14, 0);
    $checkOut = Carbon::now('Asia/Jakarta')->addDays(2)->setTime(12, 0);

    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'created_by' => $this->admin->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'guest_count' => 1,
                'check_in_date' => $checkIn->toDateTimeString(),
                'check_out_date' => $checkOut->toDateTimeString(),
            ],
        ],
    ]);

    $invoice = $this->generateInvoiceAction->execute($reservation, $this->admin->id);
    $payment = $this->recordPaymentAction->execute($invoice, [
        'payment_method_id' => $this->cashMethod->id,
        'amount' => 100000,
    ], $this->admin->id);

    // 1. Index page
    $resIndex = $this->get(route('invoices.index'));
    $resIndex->assertOk()
        ->assertSee($invoice->invoice_number);

    // 2. Show page
    $resShow = $this->get(route('invoices.show', $invoice));
    $resShow->assertOk()
        ->assertSee($invoice->invoice_number)
        ->assertSee($payment->payment_number);

    // 3. Print invoice page
    $resPrint = $this->get(route('invoices.print', $invoice));
    $resPrint->assertOk()
        ->assertSee($invoice->invoice_number)
        ->assertSee('STRUK TAGIHAN');

    // 4. Receipt payment page
    $resReceipt = $this->get(route('payments.receipt', $payment));
    $resReceipt->assertOk()
        ->assertSee($payment->payment_number)
        ->assertSee('BUKTI PEMBAYARAN');
});

test('service transaction with paid_direct is excluded from reservation checkout invoice', function () {
    $this->actingAs($this->admin);

    $checkIn = Carbon::now('Asia/Jakarta')->addDays(1)->setTime(14, 0);
    $checkOut = Carbon::now('Asia/Jakarta')->addDays(2)->setTime(12, 0);

    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'created_by' => $this->admin->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'guest_count' => 1,
                'check_in_date' => $checkIn->toDateTimeString(),
                'check_out_date' => $checkOut->toDateTimeString(),
            ],
        ],
    ]);

    // Service 1: Charge to room
    $service1 = Service::where('name', 'like', '%Laundry%')->first() ?? Service::first();
    $trx1 = ServiceTransaction::create([
        'reservation_id' => $reservation->id,
        'room_id' => $this->room101->id,
        'transaction_number' => 'SRV-ROOM-001',
        'subtotal' => 40000,
        'total_amount' => 40000,
        'status' => 'completed',
        'billing_type' => 'charge_to_room',
        'transaction_date' => $checkIn,
    ]);
    $item1 = ServiceTransactionItem::create([
        'service_transaction_id' => $trx1->id,
        'service_id' => $service1->id,
        'service_name_snapshot' => $service1->name,
        'unit_price_snapshot' => 40000,
        'cost_price_snapshot' => 15000,
        'quantity' => 1,
        'line_total' => 40000,
    ]);

    // Service 2: Paid direct (Cash on spot)
    $trx2 = ServiceTransaction::create([
        'reservation_id' => $reservation->id,
        'room_id' => $this->room101->id,
        'transaction_number' => 'SRV-CASH-002',
        'subtotal' => 60000,
        'total_amount' => 60000,
        'status' => 'completed',
        'billing_type' => 'paid_direct',
        'transaction_date' => $checkIn,
    ]);
    $item2 = ServiceTransactionItem::create([
        'service_transaction_id' => $trx2->id,
        'service_id' => $service1->id,
        'service_name_snapshot' => $service1->name,
        'unit_price_snapshot' => 60000,
        'cost_price_snapshot' => 25000,
        'quantity' => 1,
        'line_total' => 60000,
    ]);

    $invoice = $this->generateInvoiceAction->execute($reservation, $this->admin->id);

    // Only trx1 (charge_to_room) should be in invoice items; trx2 (paid_direct) must NOT be billed again
    expect($invoice->items()->where('source_type', 'service_order')->count())->toBe(1)
        ->and($invoice->items()->where('source_id', $item1->id)->exists())->toBeTrue()
        ->and($invoice->items()->where('source_id', $item2->id)->exists())->toBeFalse();
});

test('can regenerate a new invoice when the previous invoice was voided', function () {
    $this->actingAs($this->admin);

    $checkIn = Carbon::now('Asia/Jakarta')->setTime(14, 0);
    $checkOut = Carbon::now('Asia/Jakarta')->addDays(1)->setTime(12, 0);

    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'created_by' => $this->admin->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'guest_count' => 1,
                'check_in_date' => $checkIn->toDateTimeString(),
                'check_out_date' => $checkOut->toDateTimeString(),
            ],
        ],
    ]);

    // 1. Generate bill pertama
    $firstInvoice = $this->generateInvoiceAction->execute($reservation, $this->admin->id);
    expect($firstInvoice->status)->toBe(InvoiceStatus::UNPAID)
        ->and($reservation->activeInvoice->id)->toBe($firstInvoice->id);

    // 2. Void bill pertama
    $this->voidInvoiceAction->execute($firstInvoice, 'Kesalahan input tanggal oleh tamu', $this->admin->id);
    expect($firstInvoice->fresh()->status)->toBe(InvoiceStatus::VOID)
        ->and($reservation->fresh()->activeInvoice)->toBeNull();

    // 3. Generate bill baru pengganti
    $secondInvoice = $this->generateInvoiceAction->execute($reservation, $this->admin->id);
    expect($secondInvoice->id)->not->toBe($firstInvoice->id)
        ->and($secondInvoice->status)->toBe(InvoiceStatus::UNPAID)
        ->and($reservation->fresh()->activeInvoice->id)->toBe($secondInvoice->id)
        ->and($secondInvoice->grand_total)->toBeGreaterThan(0);

    // 4. Pelunasan pada bill baru
    $this->recordPaymentAction->execute(
        $secondInvoice,
        [
            'payment_method_id' => $this->cashMethod->id,
            'amount' => $secondInvoice->grand_total,
        ],
        $this->admin->id
    );

    expect($secondInvoice->fresh()->status)->toBe(InvoiceStatus::PAID)
        ->and($secondInvoice->fresh()->outstanding_balance)->toBe(0);
});

test('food orders do not deduct from meal allowance and are billed fully as service orders', function () {
    $this->actingAs($this->admin);

    $checkIn = Carbon::now('Asia/Jakarta')->setTime(14, 0);
    $checkOut = Carbon::now('Asia/Jakarta')->addDays(1)->setTime(12, 0);

    // Kamar 101: 2 tamu, meal allowance Rp 15.000/orang/hari -> pagu jatah Rp 30.000
    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'created_by' => $this->admin->id,
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'guest_count' => 2,
                'check_in_date' => $checkIn->toDateTimeString(),
                'check_out_date' => $checkOut->toDateTimeString(),
            ],
        ],
    ]);

    $alloc = $reservation->rooms->first();
    expect($alloc->daily_meal_allowance)->toBe(30000); // 2 x 15.000

    // Tamu memesan makanan: Nasi Goreng Rp 25.000 (di bawah pagu jatah) dibebankan ke kamar
    $foodService = Service::where('name', 'Nasi Goreng Spesial')->first();
    $trx = ServiceTransaction::create([
        'reservation_id' => $reservation->id,
        'room_id' => $this->room101->id,
        'transaction_number' => 'SRV-FOOD-001',
        'subtotal' => 25000,
        'total_amount' => 25000,
        'status' => 'completed',
        'billing_type' => 'charge_to_room',
        'transaction_date' => $checkIn,
    ]);

    ServiceTransactionItem::create([
        'service_transaction_id' => $trx->id,
        'service_id' => $foodService->id,
        'service_name_snapshot' => $foodService->name,
        'unit_price_snapshot' => 25000,
        'cost_price_snapshot' => 10000,
        'quantity' => 1,
        'line_total' => 25000,
    ]);

    // Terbitkan bill
    $invoice = $this->generateInvoiceAction->execute($reservation, $this->admin->id);

    // Makanan TIDAK memotong pagu uang makan dan ditagihkan penuh Rp 25.000 sebagai service_order
    $foodItem = $invoice->items()->where('source_type', 'service_order')->first();
    expect($foodItem)->not->toBeNull()
        ->and($foodItem->line_total)->toBe(25000)
        ->and($invoice->items()->where('source_type', 'meal_excess')->count())->toBe(0);

    // Total tagihan = Sewa Kamar (Rp 250.000) + Nasi Goreng (Rp 25.000) = Rp 275.000
    expect($invoice->grand_total)->toBe(250000 + 25000);
});

test('active bill automatically recalculates when service orders are placed or cancelled without manual sync', function () {
    $this->actingAs($this->admin);

    $checkIn = Carbon::now('Asia/Jakarta')->addDays(1)->setTime(14, 0);
    $checkOut = Carbon::now('Asia/Jakarta')->addDays(2)->setTime(12, 0);

    $reservation = $this->createReservationAction->execute([
        'primary_guest_id' => $this->guest->id,
        'guest_count' => 1,
        'check_in_date' => $checkIn->toDateTimeString(),
        'check_out_date' => $checkOut->toDateTimeString(),
        'rooms' => [
            [
                'room_id' => $this->room101->id,
                'room_price' => $this->room101->roomType->base_price,
                'check_in_date' => $checkIn->toDateTimeString(),
                'check_out_date' => $checkOut->toDateTimeString(),
            ],
        ],
    ], $this->admin->id);

    // 1. Terbitkan bill awal (Hanya kamar: 1 malam x Rp 250.000)
    $invoice = $this->generateInvoiceAction->execute($reservation, $this->admin->id);
    expect($invoice->grand_total)->toBe(250000)
        ->and($invoice->outstanding_balance)->toBe(250000);

    // 2. Tamu memesan layanan / F&B saat menginap
    $service = Service::first();
    $createServiceAction = app(\App\Actions\Services\CreateServiceTransactionAction::class);
    $serviceTrx = $createServiceAction->execute([
        'reservation_id' => $reservation->id,
        'room_id' => $this->room101->id,
        'billing_type' => 'charge_to_room',
        'items' => [
            [
                'service_id' => $service->id,
                'quantity' => 2,
            ],
        ],
    ], $this->admin->id);

    $expectedTotal = 250000 + (2 * (int) $service->price);

    // Verifikasi: Bill aktif OTOMATIS terkalkulasi tanpa perlu klik tombol sinkron manual
    $invoice->refresh();
    expect($invoice->grand_total)->toBe($expectedTotal)
        ->and($invoice->outstanding_balance)->toBe($expectedTotal)
        ->and($invoice->items()->where('source_type', 'service_order')->count())->toBe(1);

    // 3. Batalkan transaksi layanan tersebut
    $cancelServiceAction = app(\App\Actions\Services\CancelServiceTransactionAction::class);
    $cancelServiceAction->execute($serviceTrx, 'Salah pesan jumlah', $this->admin->id);

    // Verifikasi: Bill aktif OTOMATIS terkalkulasi kembali ke Rp 250.000
    $invoice->refresh();
    expect($invoice->grand_total)->toBe(250000)
        ->and($invoice->outstanding_balance)->toBe(250000)
        ->and($invoice->items()->where('source_type', 'service_order')->count())->toBe(0);
});
