<?php

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordPaymentAction
{
    /**
     * Mencatat transaksi pembayaran baru untuk suatu faktur tagihan (DP atau Pelunasan).
     */
    public function execute(Invoice $invoice, array $data, ?int $userId = null): Payment
    {
        if ($invoice->status === InvoiceStatus::VOID) {
            throw ValidationException::withMessages([
                'invoice' => 'Tidak dapat mencatat pembayaran pada faktur yang telah dibatalkan (void).',
            ]);
        }

        $amount = (int) ($data['amount'] ?? 0);
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran harus lebih besar dari Rp 0.',
            ]);
        }

        $outstanding = $invoice->outstanding_balance;
        if ($amount > $outstanding) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal pembayaran (Rp ' . number_format($amount, 0, ',', '.') . ') melebihi sisa tagihan (Rp ' . number_format($outstanding, 0, ',', '.') . ').',
            ]);
        }

        return DB::transaction(function () use ($invoice, $data, $amount, $userId) {
            $paidAt = isset($data['paid_at'])
                ? Carbon::parse($data['paid_at'], 'Asia/Jakarta')
                : Carbon::now('Asia/Jakarta');

            // Generate nomor pembayaran unik: PAY-YYYYMMDD-XXXX
            $todayPrefix = 'PAY-' . $paidAt->format('Ymd') . '-';
            $lastPay = Payment::where('payment_number', 'like', "{$todayPrefix}%")
                ->latest('id')
                ->lockForUpdate()
                ->first();

            $nextSeq = 1;
            if ($lastPay && preg_match('/-(\d+)$/', $lastPay->payment_number, $matches)) {
                $nextSeq = ((int) $matches[1]) + 1;
            }
            $paymentNumber = $todayPrefix . str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);

            $payment = Payment::create([
                'payment_number' => $paymentNumber,
                'invoice_id' => $invoice->id,
                'payment_method_id' => $data['payment_method_id'],
                'amount' => $amount,
                'paid_at' => $paidAt,
                'reference_number' => $data['reference_number'] ?? null,
                'status' => PaymentStatus::COMPLETED,
                'notes' => $data['notes'] ?? null,
                'received_by' => $userId,
            ]);

            // Update akumulasi pembayaran pada faktur & tentukan status baru
            $totalPaid = $invoice->payments()->where('status', 'completed')->sum('amount');
            $newStatus = ($totalPaid >= $invoice->grand_total && $invoice->grand_total > 0)
                ? InvoiceStatus::PAID
                : InvoiceStatus::PARTIALLY_PAID;

            $invoice->update([
                'paid_amount' => $totalPaid,
                'status' => $newStatus,
            ]);

            return $payment->fresh(['invoice', 'paymentMethod', 'receiver']);
        });
    }
}
