<?php

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VoidPaymentAction
{
    /**
     * Membatalkan transaksi pembayaran dan merevaluasi status faktur terkait.
     */
    public function execute(Payment $payment, string $reason, ?int $userId = null): Payment
    {
        if ($payment->status === PaymentStatus::VOID) {
            throw ValidationException::withMessages([
                'payment' => 'Pembayaran ini sudah dibatalkan sebelumnya.',
            ]);
        }

        return DB::transaction(function () use ($payment, $reason, $userId) {
            $now = Carbon::now('Asia/Jakarta');

            $payment->update([
                'status' => PaymentStatus::VOID,
                'voided_by' => $userId,
                'voided_at' => $now,
                'void_reason' => $reason,
            ]);

            $invoice = $payment->invoice;
            $newPaidTotal = $invoice->payments()->where('status', 'completed')->sum('amount');

            $newStatus = InvoiceStatus::UNPAID;
            if ($newPaidTotal >= $invoice->grand_total && $invoice->grand_total > 0) {
                $newStatus = InvoiceStatus::PAID;
            } elseif ($newPaidTotal > 0) {
                $newStatus = InvoiceStatus::PARTIALLY_PAID;
            }

            $invoice->update([
                'paid_amount' => $newPaidTotal,
                'status' => $newStatus,
            ]);

            return $payment->fresh(['invoice']);
        });
    }
}
