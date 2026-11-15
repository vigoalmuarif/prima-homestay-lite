<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    /**
     * Menampilkan daftar metode pembayaran.
     */
    public function index(Request $request): View
    {
        if (auth()->check() && ! auth()->user()->can('master.payment-methods.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat metode pembayaran.');
        }

        $search = $request->input('search');
        $status = $request->input('status');

        $query = PaymentMethod::withCount('payments')->orderBy('name');

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($status !== null && $status !== '') {
            $query->where('is_active', $status === '1');
        }

        $methods = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => PaymentMethod::count(),
            'active' => PaymentMethod::where('is_active', true)->count(),
            'inactive' => PaymentMethod::where('is_active', false)->count(),
        ];

        return view('pages.master.payment-methods.index', compact('methods', 'search', 'status', 'stats'));
    }

    /**
     * Menambahkan metode pembayaran baru.
     */
    public function store(Request $request): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.payment-methods.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah metode pembayaran.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:payment_methods,name'],
            'is_active' => ['required', 'in:0,1'],
        ], [
            'name.required' => 'Nama metode pembayaran wajib diisi.',
            'name.unique' => 'Nama metode pembayaran sudah terdaftar.',
            'name.max' => 'Nama metode pembayaran maksimal 100 karakter.',
            'is_active.required' => 'Pilih status keaktifan metode pembayaran.',
        ]);

        $validated['is_active'] = (bool) $validated['is_active'];

        $method = PaymentMethod::create($validated);

        return redirect()->route('master.payment-methods.index')
            ->with('success', "Metode pembayaran '{$method->name}' berhasil ditambahkan.");
    }

    /**
     * Memperbarui data metode pembayaran.
     */
    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.payment-methods.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk memperbarui metode pembayaran.');
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('payment_methods', 'name')->ignore($paymentMethod->id),
            ],
            'is_active' => ['required', 'in:0,1'],
        ], [
            'name.required' => 'Nama metode pembayaran wajib diisi.',
            'name.unique' => 'Nama metode pembayaran sudah terdaftar.',
            'name.max' => 'Nama metode pembayaran maksimal 100 karakter.',
            'is_active.required' => 'Pilih status keaktifan metode pembayaran.',
        ]);

        $validated['is_active'] = (bool) $validated['is_active'];

        $paymentMethod->update($validated);

        return redirect()->route('master.payment-methods.index')
            ->with('success', "Metode pembayaran '{$paymentMethod->name}' berhasil diperbarui.");
    }

    /**
     * Menghapus metode pembayaran jika belum ada transaksi terkait.
     */
    public function destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.payment-methods.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus metode pembayaran.');
        }

        if ($paymentMethod->payments()->exists()) {
            $count = $paymentMethod->payments()->count();

            return redirect()->route('master.payment-methods.index')
                ->with('error', "Metode pembayaran '{$paymentMethod->name}' tidak dapat dihapus karena masih memuat {$count} transaksi pembayaran tercatat. Nonaktifkan metode jika tidak digunakan lagi.");
        }

        $name = $paymentMethod->name;
        $paymentMethod->delete();

        return redirect()->route('master.payment-methods.index')
            ->with('success', "Metode pembayaran '{$name}' berhasil dihapus.");
    }
}
