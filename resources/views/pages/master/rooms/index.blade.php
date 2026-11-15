@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6" x-data="{
        showCreateModal: false,
        showEditModal: false,
        showDeleteModal: false,
        editRoom: {
            id: null,
            room_number: '',
            room_type_id: '',
            floor: '1',
            operational_status: 'clean',
            notes: ''
        },
        deleteRoom: {
            id: null,
            room_number: ''
        },
        openEdit(room) {
            this.editRoom = {
                id: room.id,
                room_number: room.room_number || '',
                room_type_id: String(room.room_type_id || ''),
                floor: room.floor || '1',
                operational_status: room.operational_status || 'clean',
                notes: room.notes || ''
            };
            this.$dispatch('set-edit-room-type', String(room.room_type_id || ''));
            this.$dispatch('set-edit-room-status', room.operational_status || 'clean');
            this.showEditModal = true;
        },
        openDelete(id, number) {
            this.deleteRoom = { id: id, room_number: number };
            this.showDeleteModal = true;
        }
    }">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                    Daftar Kamar Homestay
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Kelola data fisik unit kamar, lantai, tipe, dan status kesiapan operasional homestay.
                </p>
            </div>
            <div class="flex items-center gap-2.5">
                <button type="button" @click="showCreateModal = true"
                    class="px-4 py-2.5 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl transition inline-flex items-center gap-1.5 shadow-theme-xs">
                    <x-svg.plus class="w-4 h-4" />
                    Tambah Kamar Baru
                </button>
                <a href="{{ route('master.room-types.index') }}"
                    class="px-4 py-2.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 rounded-xl transition">
                    Kelola Tipe Kamar
                </a>
            </div>
        </div>

        <!-- Alert Notifikasi Flash -->
        @if (session('success'))
            <div class="mb-5 p-4 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:border-emerald-900/50 dark:text-emerald-300 flex items-center gap-3">
                <x-svg.check-circle class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" />
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-5 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-950/40 dark:border-red-900/50 dark:text-red-300 flex items-center gap-3">
                <x-svg.alert class="w-5 h-5 text-red-600 dark:text-red-400 shrink-0" />
                <span class="text-sm font-medium">{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-5 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-950/40 dark:border-red-900/50 dark:text-red-300">
                <div class="flex items-center gap-2 font-semibold text-sm">
                    <x-svg.alert class="w-5 h-5 text-red-600 dark:text-red-400 shrink-0" />
                    <span>Terjadi kesalahan pengisian form data kamar:</span>
                </div>
                <ul class="mt-2 list-disc list-inside text-xs space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Filter Bar -->
        <div class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] mb-6 shadow-theme-xs">
            <form action="{{ route('master.rooms.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
                <div class="w-56">
                    <x-ui.select name="operational_status" :defaultValue="request('operational_status', '')">
                        <x-ui.select.trigger size="sm">
                            <x-ui.select.value placeholder="Semua Status Operasional" />
                        </x-ui.select.trigger>
                        <x-ui.select.content>
                            <x-ui.select.item value="">Semua Status Operasional</x-ui.select.item>
                            @foreach ($statuses as $st)
                                <x-ui.select.item value="{{ $st->value }}">
                                    {{ $st->label() }}
                                </x-ui.select.item>
                            @endforeach
                        </x-ui.select.content>
                    </x-ui.select>
                </div>
                <div class="w-56">
                    <x-ui.select name="room_type_id" :defaultValue="request('room_type_id', '')">
                        <x-ui.select.trigger size="sm">
                            <x-ui.select.value placeholder="Semua Tipe Kamar" />
                        </x-ui.select.trigger>
                        <x-ui.select.content>
                            <x-ui.select.item value="">Semua Tipe Kamar</x-ui.select.item>
                            @foreach ($roomTypes as $rt)
                                <x-ui.select.item value="{{ $rt->id }}">
                                    {{ $rt->name }}
                                </x-ui.select.item>
                            @endforeach
                        </x-ui.select.content>
                    </x-ui.select>
                </div>
                <button type="submit"
                    class="h-10 px-4 inline-flex items-center gap-1.5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs shrink-0">
                    <x-svg.search class="w-4 h-4" />
                    <span>Filter</span>
                </button>
                @if (request()->hasAny(['operational_status', 'room_type_id']))
                    <a href="{{ route('master.rooms.index') }}"
                        class="h-10 px-3 inline-flex items-center gap-1 rounded-xl border border-gray-300 bg-white text-xs font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 transition shadow-theme-xs shrink-0">
                        <x-svg.x class="w-3.5 h-3.5" />
                        <span>Reset</span>
                    </a>
                @endif
            </form>
        </div>

        <!-- Tabel Kamar -->
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-800">
                    <thead class="bg-gray-50/75 dark:bg-gray-800/40">
                        <tr>
                            <th class="px-6 py-4 text-start text-xs font-semibold uppercase tracking-wider text-gray-500">Nomor Kamar</th>
                            <th class="px-6 py-4 text-start text-xs font-semibold uppercase tracking-wider text-gray-500">Tipe & Tarif</th>
                            <th class="px-6 py-4 text-start text-xs font-semibold uppercase tracking-wider text-gray-500">Lantai</th>
                            <th class="px-6 py-4 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Status Kesiapan</th>
                            <th class="px-6 py-4 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Riwayat Booking</th>
                            <th class="px-6 py-4 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Cepat Ubah Status</th>
                            <th class="px-6 py-4 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($rooms as $room)
                            <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-bold text-gray-900 dark:text-white text-sm">
                                        Kamar {{ $room->room_number }}
                                    </div>
                                    @if ($room->notes)
                                        <div class="text-[11px] text-gray-400 italic mt-0.5 line-clamp-1 max-w-[180px]" title="{{ $room->notes }}">
                                            {{ $room->notes }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300">
                                    <div class="font-medium text-gray-900 dark:text-white">
                                        {{ $room->roomType->name }}
                                    </div>
                                    <div class="text-xs text-brand-600 dark:text-brand-400 font-semibold mt-0.5">
                                        Rp {{ number_format($room->roomType->base_price, 0, ',', '.') }} / malam
                                        <span class="text-gray-400 font-normal">({{ $room->roomType->max_occupants }} org)</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-600 dark:text-gray-400">
                                    Lantai {{ $room->floor ?? '1' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    @php
                                        $badgeColor = match ($room->operational_status) {
                                            'clean' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400',
                                            'dirty' => 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400',
                                            'maintenance' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400',
                                            default => 'bg-gray-100 text-gray-700'
                                        };
                                        $statusLabel = match ($room->operational_status) {
                                            'clean' => 'Bersih & Siap',
                                            'dirty' => 'Perlu Dibersihkan',
                                            'maintenance' => 'Perbaikan (Rusak)',
                                            default => $room->operational_status
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $badgeColor }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    @if ($room->reservation_rooms_count > 0)
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">
                                            {{ $room->reservation_rooms_count }} Booking
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] text-gray-400 bg-gray-50 dark:bg-gray-800">
                                            0 Booking
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-xs">
                                    <form action="{{ route('master.rooms.update-status', $room) }}" method="POST" class="inline-block w-36 text-start" x-on:change="$el.submit()">
                                        @csrf
                                        <x-ui.select name="operational_status" :defaultValue="$room->operational_status"
                                            x-on:change="$el.closest('form').submit()">
                                            <x-ui.select.trigger size="sm">
                                                <x-ui.select.value />
                                            </x-ui.select.trigger>
                                            <x-ui.select.content>
                                                <x-ui.select.item value="clean">Set Bersih</x-ui.select.item>
                                                <x-ui.select.item value="dirty">Set Perlu Bersih</x-ui.select.item>
                                                <x-ui.select.item value="maintenance">Set Perbaikan</x-ui.select.item>
                                            </x-ui.select.content>
                                        </x-ui.select>
                                    </form>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-xs">
                                    <div class="inline-flex items-center gap-1.5">
                                        <!-- Tombol Edit -->
                                        <button type="button"
                                            @click="openEdit({{ json_encode($room) }})"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition font-medium">
                                            <x-svg.pencil class="size-3.5" />
                                            <span>Edit</span>
                                        </button>

                                        <!-- Tombol Hapus -->
                                        @if ($room->reservation_rooms_count === 0)
                                            <button type="button"
                                                @click="openDelete({{ $room->id }}, '{{ addslashes($room->room_number) }}')"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-400 dark:hover:bg-rose-950/30 transition font-medium">
                                                <x-svg.trash-bin class="size-3.5" />
                                                <span>Hapus</span>
                                            </button>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-gray-100 text-gray-300 dark:border-gray-800 dark:text-gray-600 cursor-not-allowed font-medium"
                                                title="Tidak dapat dihapus karena memiliki riwayat reservasi">
                                                <x-svg.trash-bin class="size-3.5" />
                                                <span>Hapus</span>
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-gray-400 text-sm">
                                    <div class="flex flex-col items-center justify-center">
                                        <x-svg.info-circle class="w-10 h-10 text-gray-300 dark:text-gray-600 mb-2" />
                                        <p class="font-medium">Belum ada data kamar yang terdaftar.</p>
                                        <p class="text-xs text-gray-400 mt-1">Klik "Tambah Kamar Baru" untuk mendaftarkan kamar.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($rooms->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800">
                    {{ $rooms->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Tambah Kamar Baru (Strictly using x-ui.select & @click.self) -->
        <div x-show="showCreateModal" x-cloak
            @click.self="showCreateModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/50 dark:text-brand-400">
                            <x-svg.plus class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Tambah Kamar Baru
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Daftarkan unit kamar baru ke homestay</p>
                        </div>
                    </div>
                    <button type="button" @click="showCreateModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form action="{{ route('master.rooms.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Nomor Kamar <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="room_number" value="{{ old('room_number') }}" required placeholder="Cth: 104 atau A-01"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Lantai (Floor)
                            </label>
                            <input type="text" name="floor" value="{{ old('floor', '1') }}" placeholder="Cth: 1, 2, atau Dasar"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Tipe Kamar <span class="text-rose-500">*</span>
                        </label>
                        <x-ui.select name="room_type_id" :defaultValue="old('room_type_id', (string) ($roomTypes->first()?->id ?? ''))">
                            <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                <x-ui.select.value placeholder="-- Pilih Tipe Kamar --" />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                @foreach ($roomTypes as $rt)
                                    <x-ui.select.item value="{{ (string) $rt->id }}">
                                        {{ $rt->name }} (Rp {{ number_format($rt->base_price, 0, ',', '.') }} / malam)
                                    </x-ui.select.item>
                                @endforeach
                            </x-ui.select.content>
                        </x-ui.select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Status Kesiapan Operasional Awal <span class="text-rose-500">*</span>
                        </label>
                        <x-ui.select name="operational_status" :defaultValue="old('operational_status', 'clean')">
                            <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                <x-ui.select.value placeholder="Pilih Status Kesiapan" />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                <x-ui.select.item value="clean">Bersih & Siap (Clean)</x-ui.select.item>
                                <x-ui.select.item value="dirty">Perlu Dibersihkan (Dirty)</x-ui.select.item>
                                <x-ui.select.item value="maintenance">Perbaikan / Rusak (Maintenance)</x-ui.select.item>
                            </x-ui.select.content>
                        </x-ui.select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Catatan Kamar (Opsional)
                        </label>
                        <textarea name="notes" rows="2" placeholder="Cth: Menghadap taman depan, dekat lobby..."
                            class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('notes') }}</textarea>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showCreateModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs">
                            Simpan Kamar Baru
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Kamar (Strictly using x-ui.select & @click.self) -->
        <div x-show="showEditModal" x-cloak
            @click.self="showEditModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/50 dark:text-brand-400">
                            <x-svg.pencil class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Edit Data Kamar
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Perbarui nomor, tipe, lantai, atau status kamar</p>
                        </div>
                    </div>
                    <button type="button" @click="showEditModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/master/rooms/' + editRoom.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Nomor Kamar <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="room_number" x-model="editRoom.room_number" required
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Lantai (Floor)
                            </label>
                            <input type="text" name="floor" x-model="editRoom.floor"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Tipe Kamar <span class="text-rose-500">*</span>
                        </label>
                        <x-ui.select name="room_type_id" :defaultValue="(string) ($roomTypes->first()?->id ?? '')"
                            x-on:set-edit-room-type.window="value = String($event.detail)">
                            <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                <x-ui.select.value placeholder="-- Pilih Tipe Kamar --" />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                @foreach ($roomTypes as $rt)
                                    <x-ui.select.item value="{{ (string) $rt->id }}">
                                        {{ $rt->name }} (Rp {{ number_format($rt->base_price, 0, ',', '.') }} / malam)
                                    </x-ui.select.item>
                                @endforeach
                            </x-ui.select.content>
                        </x-ui.select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Status Kesiapan Operasional <span class="text-rose-500">*</span>
                        </label>
                        <x-ui.select name="operational_status" :defaultValue="'clean'"
                            x-on:set-edit-room-status.window="value = String($event.detail)">
                            <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                <x-ui.select.value placeholder="Pilih Status Kesiapan" />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                <x-ui.select.item value="clean">Bersih & Siap (Clean)</x-ui.select.item>
                                <x-ui.select.item value="dirty">Perlu Dibersihkan (Dirty)</x-ui.select.item>
                                <x-ui.select.item value="maintenance">Perbaikan / Rusak (Maintenance)</x-ui.select.item>
                            </x-ui.select.content>
                        </x-ui.select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Catatan Kamar (Opsional)
                        </label>
                        <textarea name="notes" rows="2" x-model="editRoom.notes"
                            class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showEditModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Hapus Kamar -->
        <div x-show="showDeleteModal" x-cloak
            @click.self="showDeleteModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400">
                            <x-svg.alert class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Hapus Kamar Homestay
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Tindakan ini tidak dapat dibatalkan</p>
                        </div>
                    </div>
                    <button type="button" @click="showDeleteModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/master/rooms/' + deleteRoom.id" method="POST" class="space-y-4">
                    @csrf
                    @method('DELETE')

                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Apakah Anda yakin ingin menghapus <strong class="text-gray-900 dark:text-white">Kamar <span x-text="deleteRoom.room_number"></span></strong>?
                    </p>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showDeleteModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-rose-600 text-xs font-semibold text-white hover:bg-rose-700 transition shadow-theme-xs">
                            Ya, Hapus Kamar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
