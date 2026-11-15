<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuestController extends Controller
{
    /**
     * Menampilkan daftar buku tamu dengan filter pencarian & paginasi.
     */
    public function index(Request $request): View
    {
        if (auth()->check() && ! auth()->user()->can('master.guests.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat buku tamu.');
        }

        $search = trim((string) $request->input('search', ''));
        $query = Guest::query()->withCount('reservations')->latest('id');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('identity_number', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $guests = $query->paginate(15)->withQueryString();

        return view('pages.master.guests.index', compact('guests', 'search'));
    }

    /**
     * Endpoint Select2 AJAX untuk pencarian tamu server-side.
     */
    public function select2(Request $request): JsonResponse
    {
        $search = trim((string) $request->input('q', ''));
        $page = (int) $request->input('page', 1);
        $perPage = 15;

        $query = Guest::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('identity_number', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $paginator = $query->orderBy('name')->paginate($perPage, ['*'], 'page', $page);

        $results = $paginator->getCollection()->map(function (Guest $guest) {
            $idInfo = $guest->identity_number ? " [{$guest->identity_type}: {$guest->identity_number}]" : '';
            return [
                'id' => (string) $guest->id,
                'text' => "{$guest->name} ({$guest->phone}){$idInfo}",
                'name' => $guest->name,
                'phone' => $guest->phone,
                'email' => $guest->email,
                'identity_type' => $guest->identity_type,
                'identity_number' => $guest->identity_number,
            ];
        })->values()->all();

        return response()->json([
            'results' => $results,
            'pagination' => [
                'more' => $paginator->hasMorePages(),
            ],
        ]);
    }

    /**
     * Simpan tamu baru (Web form & Quick Store modal).
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.guests.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah tamu.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'identity_type' => ['required', 'string', 'in:KTP,SIM,Passport'],
            'identity_number' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama tamu wajib diisi.',
            'phone.required' => 'Nomor telepon / WhatsApp wajib diisi.',
            'identity_type.required' => 'Pilih jenis identitas.',
            'identity_type.in' => 'Jenis identitas harus KTP, SIM, atau Passport.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $guest = Guest::create($validated);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Data tamu berhasil disimpan.',
                'guest' => [
                    'id' => $guest->id,
                    'text' => "{$guest->name} ({$guest->phone})",
                    'name' => $guest->name,
                    'phone' => $guest->phone,
                    'email' => $guest->email,
                    'identity_type' => $guest->identity_type,
                    'identity_number' => $guest->identity_number,
                ],
            ]);
        }

        return redirect()->route('master.guests.index')
            ->with('success', "Data tamu '{$guest->name}' berhasil ditambahkan ke buku tamu.");
    }

    /**
     * Memperbarui data tamu yang sudah ada.
     */
    public function update(Request $request, Guest $guest): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.guests.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah data tamu.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'identity_type' => ['required', 'string', 'in:KTP,SIM,Passport'],
            'identity_number' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'name.required' => 'Nama tamu wajib diisi.',
            'phone.required' => 'Nomor telepon / WhatsApp wajib diisi.',
            'identity_type.required' => 'Pilih jenis identitas.',
            'identity_type.in' => 'Jenis identitas harus KTP, SIM, atau Passport.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $guest->update($validated);

        return redirect()->route('master.guests.index')
            ->with('success', "Data tamu '{$guest->name}' berhasil diperbarui.");
    }

    /**
     * Menghapus data tamu jika belum memiliki riwayat reservasi.
     */
    public function destroy(Guest $guest): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.guests.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus data tamu.');
        }

        if ($guest->reservations()->exists()) {
            return redirect()->route('master.guests.index')
                ->with('error', "Tamu '{$guest->name}' tidak dapat dihapus karena memiliki riwayat reservasi yang terhubung.");
        }

        $name = $guest->name;
        $guest->delete();

        return redirect()->route('master.guests.index')
            ->with('success', "Data tamu '{$name}' berhasil dihapus.");
    }
}
