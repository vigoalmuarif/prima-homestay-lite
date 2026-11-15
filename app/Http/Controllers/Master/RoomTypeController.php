<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomTypeController extends Controller
{
    /**
     * Menampilkan daftar tipe kamar beserta tarif, kapasitas, dan pagu makan.
     */
    public function index(): View
    {
        if (auth()->check() && ! auth()->user()->can('master.room-types.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat tipe kamar.');
        }

        $roomTypes = RoomType::withCount('rooms')->orderBy('base_price')->get();

        return view('pages.master.room-types.index', compact('roomTypes'));
    }

    /**
     * Menambahkan tipe kamar baru.
     */
    public function store(Request $request): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.room-types.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah tipe kamar.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:room_types,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'base_price' => ['required', 'numeric', 'min:1'],
            'meal_allowance' => ['required', 'numeric', 'min:0'],
            'max_occupants' => ['required', 'integer', 'min:1', 'max:20'],
            'is_active' => ['required', 'in:0,1'],
        ], [
            'name.required' => 'Nama tipe kamar wajib diisi.',
            'name.unique' => 'Nama tipe kamar sudah terdaftar.',
            'base_price.required' => 'Tarif dasar per malam wajib diisi.',
            'base_price.min' => 'Tarif dasar per malam minimal Rp 1.',
            'meal_allowance.required' => 'Jatah makan per orang wajib diisi.',
            'meal_allowance.min' => 'Jatah makan tidak boleh negatif.',
            'max_occupants.required' => 'Kapasitas maksimal tamu wajib diisi.',
            'max_occupants.min' => 'Kapasitas minimal 1 orang.',
            'is_active.required' => 'Pilih status keaktifan tipe kamar.',
        ]);

        $validated['base_price'] = (int) $validated['base_price'];
        $validated['meal_allowance'] = (int) $validated['meal_allowance'];
        $validated['is_active'] = (bool) $validated['is_active'];

        $roomType = RoomType::create($validated);

        return redirect()->route('master.room-types.index')
            ->with('success', "Tipe kamar '{$roomType->name}' berhasil ditambahkan.");
    }

    /**
     * Memperbarui data tipe kamar.
     */
    public function update(Request $request, RoomType $roomType): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.room-types.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah tipe kamar.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('room_types', 'name')->ignore($roomType->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'base_price' => ['required', 'numeric', 'min:1'],
            'meal_allowance' => ['required', 'numeric', 'min:0'],
            'max_occupants' => ['required', 'integer', 'min:1', 'max:20'],
            'is_active' => ['required', 'in:0,1'],
        ], [
            'name.required' => 'Nama tipe kamar wajib diisi.',
            'name.unique' => 'Nama tipe kamar sudah terdaftar.',
            'base_price.required' => 'Tarif dasar per malam wajib diisi.',
            'base_price.min' => 'Tarif dasar per malam minimal Rp 1.',
            'meal_allowance.required' => 'Jatah makan per orang wajib diisi.',
            'meal_allowance.min' => 'Jatah makan tidak boleh negatif.',
            'max_occupants.required' => 'Kapasitas maksimal tamu wajib diisi.',
            'max_occupants.min' => 'Kapasitas minimal 1 orang.',
            'is_active.required' => 'Pilih status keaktifan tipe kamar.',
        ]);

        $validated['base_price'] = (int) $validated['base_price'];
        $validated['meal_allowance'] = (int) $validated['meal_allowance'];
        $validated['is_active'] = (bool) $validated['is_active'];

        $roomType->update($validated);

        return redirect()->route('master.room-types.index')
            ->with('success', "Data tipe kamar '{$roomType->name}' berhasil diperbarui.");
    }

    /**
     * Menghapus tipe kamar jika belum digunakan oleh unit kamar manapun.
     */
    public function destroy(RoomType $roomType): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.room-types.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus tipe kamar.');
        }

        if ($roomType->rooms()->exists()) {
            return redirect()->route('master.room-types.index')
                ->with('error', "Tipe kamar '{$roomType->name}' tidak dapat dihapus karena masih digunakan oleh {$roomType->rooms()->count()} unit kamar.");
        }

        $name = $roomType->name;
        $roomType->delete();

        return redirect()->route('master.room-types.index')
            ->with('success', "Tipe kamar '{$name}' berhasil dihapus.");
    }
}
