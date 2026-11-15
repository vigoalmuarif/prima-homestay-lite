<?php

namespace App\Http\Controllers;

use App\Actions\Billing\RecordPaymentAction;
use App\Actions\Billing\VoidPaymentAction;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    /**
     * Mencatat transaksi pembayaran baru untuk faktur tagihan homestay.
     */
    public function store(Request $request, Invoice $invoice, RecordPaymentAction $action): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('billing.payment.create')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencatat pembayaran.');
        }

        $validated = $request->validate([
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'paid_at' => ['required', 'date'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'payment_method_id.required' => 'Pilih metode pembayaran.',
            'payment_method_id.exists' => 'Metode pembayaran tidak valid.',
            'amount.required' => 'Nominal pembayaran wajib diisi.',
            'amount.min' => 'Nominal pembayaran minimal Rp 1.',
            'paid_at.required' => 'Tanggal & waktu pembayaran wajib diisi.',
        ]);

        $validated['amount'] = (int) $validated['amount'];

        try {
            $payment = $action->execute($invoice, $validated, $request->user()?->id);
        } catch (ValidationException $e) {
            return redirect()->back()
                ->withErrors($e->validator)
                ->withInput();
        }

        return redirect()->route('invoices.show', $invoice)
            ->with('success', "Pembayaran sebesar Rp " . number_format($payment->amount, 0, ',', '.') . " berhasil dicatat ({$payment->payment_number}).");
    }

    /**
     * Tampilan cetak bukti pembayaran / kuitansi resmi homestay.
     */
    public function receipt(Payment $payment): View
    {
        if (auth()->check() && ! auth()->user()->can('billing.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencetak kuitansi pembayaran.');
        }

        $payment->load([
            'paymentMethod',
            'receiver',
            'invoice.reservation.primaryGuest',
            'invoice.items',
        ]);

        return view('pages.billing.payments.receipt', compact('payment'));
    }

    /**
     * Membatalkan transaksi pembayaran (Void).
     */
    public function void(Request $request, Payment $payment, VoidPaymentAction $action): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('billing.payment.void')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membatalkan pembayaran.');
        }

        $request->validate([
            'void_reason' => ['required', 'string', 'max:500'],
        ], [
            'void_reason.required' => 'Alasan pembatalan pembayaran wajib diisi.',
        ]);

        try {
            $action->execute($payment, $request->input('void_reason'), $request->user()?->id);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first());
        }

        return redirect()->route('invoices.show', $payment->invoice)
            ->with('info', "Pembayaran #{$payment->payment_number} telah berhasil dibatalkan (void).");
    }
}
