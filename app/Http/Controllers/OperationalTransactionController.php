<?php

namespace App\Http\Controllers;

use App\Actions\Operations\RecordOperationalTransactionAction;
use App\Actions\Operations\VoidOperationalTransactionAction;
use App\Http\Requests\StoreOperationalTransactionRequest;
use App\Models\OperationalCategory;
use App\Models\OperationalTransaction;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OperationalTransactionController extends Controller
{
    /**
     * Menampilkan riwayat transaksi kas operasional dan ringkasan arus kas.
     */
    public function index(Request $request): View
    {
        if (auth()->check() && ! auth()->user()->can('operations.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat kas operasional.');
        }

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $type = $request->input('transaction_type');
        $categoryId = $request->input('category_id');
        $status = $request->input('status', 'all');

        $query = OperationalTransaction::with(['category', 'creator', 'voider']);

        if ($startDate) {
            $query->whereDate('transaction_date', '>=', $startDate);
        }

        if ($endDate) {
            $query->whereDate('transaction_date', '<=', $endDate);
        }

        if ($type && in_array($type, ['income', 'expense'], true)) {
            $query->where('transaction_type', $type);
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        // Hitung ringkasan kas berdasarkan filter periode/kategori (hanya yang berstatus 'completed')
        $summaryQuery = clone $query;
        // Jika filter status saat ini adalah voided, summary untuk kas aktif tetap dari transaksi completed
        $activeSummaryQuery = OperationalTransaction::where('status', 'completed');
        if ($startDate) {
            $activeSummaryQuery->whereDate('transaction_date', '>=', $startDate);
        }
        if ($endDate) {
            $activeSummaryQuery->whereDate('transaction_date', '<=', $endDate);
        }
        if ($categoryId) {
            $activeSummaryQuery->where('category_id', $categoryId);
        }

        $totalIncome = (clone $activeSummaryQuery)->where('transaction_type', 'income')->sum('amount');
        $totalExpense = (clone $activeSummaryQuery)->where('transaction_type', 'expense')->sum('amount');
        $netBalance = $totalIncome - $totalExpense;

        $transactions = $query->orderByDesc('transaction_date')->orderByDesc('id')->paginate(15)->withQueryString();
        $categories = OperationalCategory::where('is_active', true)->orderBy('name')->get();

        return view('pages.operations.cash.index', compact(
            'transactions',
            'categories',
            'totalIncome',
            'totalExpense',
            'netBalance',
            'startDate',
            'endDate',
            'type',
            'categoryId',
            'status'
        ));
    }

    /**
     * Menyimpan transaksi kas operasional baru (Pemasukan / Pengeluaran).
     */
    public function store(StoreOperationalTransactionRequest $request, RecordOperationalTransactionAction $action): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->hasFile('attachment')) {
            $path = $request->file('attachment')->store('operational-receipts', 'public');
            $validated['attachment_path'] = $path;
        }

        try {
            $transaction = $action->execute($validated, $request->user()?->id);
        } catch (ValidationException $e) {
            return redirect()->back()
                ->withErrors($e->validator)
                ->withInput();
        }

        $typeLabel = $transaction->isIncome() ? 'Pemasukan' : 'Pengeluaran';

        return redirect()->route('operations.cash.index')
            ->with('success', "Transaksi {$typeLabel} kas sebesar Rp " . number_format($transaction->amount, 0, ',', '.') . " berhasil dicatat ({$transaction->transaction_number}).");
    }

    /**
     * Membatalkan transaksi kas operasional (Void).
     */
    public function void(Request $request, OperationalTransaction $transaction, VoidOperationalTransactionAction $action): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('operations.void')) {
            abort(403, 'Anda tidak memiliki hak akses untuk membatalkan transaksi kas.');
        }

        $request->validate([
            'void_reason' => ['required', 'string', 'max:500'],
        ], [
            'void_reason.required' => 'Alasan pembatalan (void) transaksi kas wajib diisi.',
            'void_reason.max' => 'Alasan pembatalan maksimal 500 karakter.',
        ]);

        try {
            $action->execute($transaction, $request->input('void_reason'), $request->user()?->id);
        } catch (ValidationException $e) {
            return redirect()->back()->with('error', $e->validator->errors()->first());
        }

        return redirect()->route('operations.cash.index')
            ->with('info', "Transaksi kas {$transaction->transaction_number} telah berhasil dibatalkan (void).");
    }
}
