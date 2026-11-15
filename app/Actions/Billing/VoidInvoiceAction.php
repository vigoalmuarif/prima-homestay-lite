<?php

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VoidInvoiceAction
{
    /**
     * Membatalkan faktur tagihan (Void) beserta pencatatan alasan audit (BR-AUD-02 & BR-BIL-06).
     */
    public function execute(Invoice $invoice, string $reason, ?int $userId = null): Invoice
    {
        if ($invoice->status === InvoiceStatus::VOID) {
            throw ValidationException::withMessages([
                'invoice' => 'Faktur ini sudah dibatalkan sebelumnya.',
            ]);
        }

        return DB::transaction(function () use ($invoice, $reason, $userId) {
            $now = Carbon::now('Asia/Jakarta');

            // Void seluruh pembayaran yang terhubung ke faktur ini jika ada
            foreach ($invoice->payments as $payment) {
                if ($payment->status !== PaymentStatus::VOID) {
                    $payment->update([
                        'status' => PaymentStatus::VOID,
                        'voided_by' => $userId,
                        'voided_at' => $now,
                        'void_reason' => "Otomatis dibatalkan karena faktur #{$invoice->invoice_number} dibatalkan: {$reason}",
                    ]);
                }
            }

            $invoice->update([
                'status' => InvoiceStatus::VOID,
                'paid_amount' => 0,
                'voided_by' => $userId,
                'voided_at' => $now,
                'void_reason' => $reason,
            ]);

            return $invoice->fresh(['items', 'payments']);
        });
    }
}
