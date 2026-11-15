<?php

namespace App\Http\Controllers;

use App\Actions\Billing\GenerateReservationInvoiceAction;
use App\Actions\Billing\VoidInvoiceAction;
use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\PaymentMethod;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    /**
     * Menampilkan daftar seluruh faktur tagihan homestay.
     */
    public function index(Request $request): View
    {
        if (auth()->check() && ! auth()->user()->can('billing.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat daftar faktur.');
        }

        $status = $request->input('status');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $search = trim($request->input('search', ''));

        $query = Invoice::with(['reservation.primaryGuest', 'payments'])
            ->latest('id');

        if ($status) {
            $query->where('status', $status);
        }

        if ($dateFrom) {
            $query->whereDate('invoice_date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('invoice_date', '<=', $dateTo);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('reservation', function ($res) use ($search) {
                        $res->where('reservation_number', 'like', "%{$search}%")
                            ->orWhereHas('primaryGuest', function ($g) use ($search) {
                                $g->where('name', 'like', "%{$search}%")
                                    ->orWhere('phone', 'like', "%{$search}%");
                            });
                    });
            });
        }

        $invoices = $query->paginate(15)->withQueryString();

        // KPI Ringkasan
        $summary = [
            'total_invoices' => Invoice::where('status', '!=', InvoiceStatus::VOID)->count(),
            'total_billed' => Invoice::where('status', '!=', InvoiceStatus::VOID)->sum('grand_total'),
            'total_paid' => Invoice::where('status', '!=', InvoiceStatus::VOID)->sum('paid_amount'),
            'total_unpaid' => Invoice::whereIn('status', [InvoiceStatus::UNPAID, InvoiceStatus::PARTIALLY_PAID])
                ->get()
                ->sum(fn ($inv) => $inv->outstanding_balance),
        ];

        $statuses = InvoiceStatus::cases();

        return view('pages.billing.invoices.index', compact(
            'invoices',
            'summary',
            'statuses',
            'status',
            'dateFrom',
            'dateTo',
            'search'
        ));
    }

    /**
     * Membuat atau meregenerasi faktur tagihan dari reservasi.
     */
    public function generate(Request $request, Reservation $reservation, GenerateReservationInvoiceAction $action): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('billing.invoice.create')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuat faktur.');
        }

        $force = (bool) $request->input('force', false);
        $invoice = $action->execute($reservation, $request->user()?->id, $force);

        return redirect()->route('invoices.show', $invoice)
            ->with('success', "Bill #{$invoice->invoice_number} berhasil diterbitkan (Total: Rp " . number_format($invoice->grand_total, 0, ',', '.') . ').');
    }

    /**
     * Menampilkan detail lengkap suatu faktur tagihan.
     */
    public function show(Invoice $invoice): View
    {
        if (auth()->check() && ! auth()->user()->can('billing.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat faktur.');
        }

        // Auto-reconcile / pastikan rincian bill selalu sinkron otomatis sebelum ditampilkan
        if ($invoice->reservation && $invoice->status !== InvoiceStatus::VOID && $invoice->status !== InvoiceStatus::PAID) {
            app(GenerateReservationInvoiceAction::class)->execute($invoice->reservation, auth()->id(), true);
            $invoice->refresh();
        }

        $invoice->load([
            'items',
            'payments.paymentMethod',
            'payments.receiver',
            'payments.voider',
            'reservation.primaryGuest',
            'reservation.rooms.room',
            'creator',
            'voider',
        ]);

        $paymentMethods = PaymentMethod::where('is_active', true)->orderBy('name')->get();

        return view('pages.billing.invoices.show', compact('invoice', 'paymentMethods'));
    }

    /**
     * Format cetak resmi faktur tagihan tamu.
     */
    public function print(Invoice $invoice): View
    {
        if (auth()->check() && ! auth()->user()->can('billing.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mencetak faktur.');
        }

        // Auto-reconcile / pastikan rincian bill selalu sinkron otomatis sebelum dicetak
        if ($invoice->reservation && $invoice->status !== InvoiceStatus::VOID && $invoice->status !== InvoiceStatus::PAID) {
            app(GenerateReservationInvoiceAction::class)->execute($invoice->reservation, auth()->id(), true);
            $invoice->refresh();
        }

        $invoice->load([
            'items',
            'payments.paymentMethod',
            'reservation.primaryGuest',
            'reservation.rooms.room',
            'creator',
        ]);

        return view('pages.billing.invoices.print', compact('invoice'));
    }

    /**
     * Membatalkan faktur (Void).
     */
    public function void(Request $request, Invoice $invoice, VoidInvoiceAction $action): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('billing.invoice.void')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membatalkan faktur.');
        }

        $request->validate([
            'void_reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $action->execute($invoice, $request->input('void_reason'), $request->user()?->id);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first());
        }

        return redirect()->route('invoices.show', $invoice)
            ->with('info', "Bill #{$invoice->invoice_number} telah dibatalkan (void).");
    }
}
