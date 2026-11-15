<?php

namespace App\Http\Controllers\Master;

use App\Enums\RoomOperationalStatus;
use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    /**
     * Menampilkan daftar kamar homestay dan status kesiapan operasional.
     */
    public function index(Request $request): View
    {
        if (auth()->check() && ! auth()->user()->can('master.rooms.view')) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat daftar kamar.');
        }

        $status = $request->input('operational_status');
        $roomTypeId = $request->input('room_type_id');

        $query = Room::with('roomType')->withCount('reservationRooms')->orderBy('room_number');

        if ($status) {
            $query->where('operational_status', $status);
        }

        if ($roomTypeId) {
            $query->where('room_type_id', $roomTypeId);
        }

        $rooms = $query->paginate(20)->withQueryString();
        $roomTypes = RoomType::where('is_active', true)->orderBy('name')->get();
        $statuses = RoomOperationalStatus::cases();

        return view('pages.master.rooms.index', compact('rooms', 'roomTypes', 'statuses', 'status', 'roomTypeId'));
    }

    /**
     * Menambahkan kamar homestay baru.
     */
    public function store(Request $request): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.rooms.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menambah kamar.');
        }

        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:50', 'unique:rooms,room_number'],
            'room_type_id' => ['required', 'exists:room_types,id'],
            'floor' => ['nullable', 'string', 'max:50'],
            'operational_status' => ['required', 'string', 'in:clean,dirty,maintenance'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'room_number.required' => 'Nomor kamar wajib diisi.',
            'room_number.unique' => 'Nomor kamar sudah terdaftar.',
            'room_type_id.required' => 'Pilih tipe kamar.',
            'room_type_id.exists' => 'Tipe kamar yang dipilih tidak valid.',
            'operational_status.required' => 'Pilih status operasional kamar.',
            'operational_status.in' => 'Status operasional tidak valid.',
        ]);

        $room = Room::create($validated);

        return redirect()->route('master.rooms.index')
            ->with('success', "Kamar {$room->room_number} berhasil ditambahkan.");
    }

    /**
     * Memperbarui data kamar homestay.
     */
    public function update(Request $request, Room $room): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.rooms.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah kamar.');
        }

        $validated = $request->validate([
            'room_number' => ['required', 'string', 'max:50', Rule::unique('rooms', 'room_number')->ignore($room->id)],
            'room_type_id' => ['required', 'exists:room_types,id'],
            'floor' => ['nullable', 'string', 'max:50'],
            'operational_status' => ['required', 'string', 'in:clean,dirty,maintenance'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'room_number.required' => 'Nomor kamar wajib diisi.',
            'room_number.unique' => 'Nomor kamar sudah terdaftar.',
            'room_type_id.required' => 'Pilih tipe kamar.',
            'room_type_id.exists' => 'Tipe kamar yang dipilih tidak valid.',
            'operational_status.required' => 'Pilih status operasional kamar.',
            'operational_status.in' => 'Status operasional tidak valid.',
        ]);

        $room->update($validated);

        return redirect()->route('master.rooms.index')
            ->with('success', "Data Kamar {$room->room_number} berhasil diperbarui.");
    }

    /**
     * Mengubah status operasional kamar (clean / dirty / maintenance).
     */
    public function updateStatus(Request $request, Room $room): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.rooms.update-status') && ! auth()->user()->can('master.rooms.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengubah status kamar.');
        }

        $validated = $request->validate([
            'operational_status' => ['required', 'string', 'in:clean,dirty,maintenance'],
        ]);

        $room->update($validated);

        return back()->with('success', "Status operasional Kamar {$room->room_number} berhasil diperbarui.");
    }

    /**
     * Menghapus kamar jika belum memiliki riwayat reservasi.
     */
    public function destroy(Room $room): RedirectResponse
    {
        if (auth()->check() && ! auth()->user()->can('master.rooms.manage')) {
            abort(403, 'Anda tidak memiliki hak akses untuk menghapus kamar.');
        }

        if ($room->reservationRooms()->exists()) {
            return redirect()->route('master.rooms.index')
                ->with('error', "Kamar {$room->room_number} tidak dapat dihapus karena memiliki riwayat reservasi yang terhubung.");
        }

        $number = $room->room_number;
        $room->delete();

        return redirect()->route('master.rooms.index')
            ->with('success', "Kamar {$number} berhasil dihapus.");
    }
}
