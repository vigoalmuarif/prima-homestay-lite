@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6" x-data="{
        showCreateModal: false,
        showEditModal: false,
        showDeleteModal: false,
        editGuest: {
            id: null,
            name: '',
            phone: '',
            email: '',
            identity_type: 'KTP',
            identity_number: '',
            address: '',
            notes: ''
        },
        deleteGuest: {
            id: null,
            name: ''
        },
        openEdit(guest) {
            this.editGuest = {
                id: guest.id,
                name: guest.name || '',
                phone: guest.phone || '',
                email: guest.email || '',
                identity_type: guest.identity_type || 'KTP',
                identity_number: guest.identity_number || '',
                address: guest.address || '',
                notes: guest.notes || ''
            };
            this.showEditModal = true;
        },
        openDelete(id, name) {
            this.deleteGuest = { id: id, name: name };
            this.showDeleteModal = true;
        }
    }">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                    Buku Tamu Homestay
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Kelola database identitas, kontak, dan riwayat seluruh tamu yang menginap.
                </p>
            </div>
            <div class="flex items-center gap-2.5">
                <button type="button" @click="showCreateModal = true"
                    class="px-4 py-2.5 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl transition inline-flex items-center gap-1.5 shadow-theme-xs">
                    <x-svg.plus class="w-4 h-4" />
                    Tambah Tamu Baru
                </button>
                <a href="{{ route('reservations.create') }}"
                    class="px-4 py-2.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 rounded-xl transition inline-flex items-center gap-1.5">
                    Buat Reservasi
                </a>
            </div>
        </div>

        <!-- Alert Notifikasi Flash -->
        @if (session('success'))
            <div
                class="mb-5 p-4 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:border-emerald-900/50 dark:text-emerald-300 flex items-center gap-3">
                <x-svg.check-circle class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" />
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div
                class="mb-5 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-950/40 dark:border-red-900/50 dark:text-red-300 flex items-center gap-3">
                <x-svg.alert class="w-5 h-5 text-red-600 dark:text-red-400 shrink-0" />
                <span class="text-sm font-medium">{{ session('error') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div
                class="mb-5 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-950/40 dark:border-red-900/50 dark:text-red-300">
                <div class="flex items-center gap-2 font-semibold text-sm">
                    <x-svg.alert class="w-5 h-5 text-red-600 dark:text-red-400 shrink-0" />
                    <span>Terjadi kesalahan pengisian form data tamu:</span>
                </div>
                <ul class="mt-2 list-disc list-inside text-xs space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Filter / Search Box -->
        <div
            class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-white/[0.03] mb-6 shadow-theme-xs">
            <form action="{{ route('master.guests.index') }}" method="GET" class="flex flex-wrap gap-3 items-center">
                <div class="relative w-full max-w-md">
                    <span class="absolute inset-y-0 start-0 flex items-center ps-3.5 pointer-events-none text-gray-400">
                        <x-svg.search class="w-4 h-4" />
                    </span>
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Cari nama tamu, no telepon, no identitas..."
                        class="h-10 w-full rounded-xl border border-gray-300 bg-white ps-10 pe-4 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>
                <button type="submit"
                    class="h-10 px-5 text-xs font-semibold text-white bg-gray-900 dark:bg-gray-700 hover:bg-black dark:hover:bg-gray-600 rounded-xl transition shadow-theme-xs">
                    Cari Tamu
                </button>
                @if (request('search'))
                    <a href="{{ route('master.guests.index') }}"
                        class="h-10 px-3 inline-flex items-center text-xs text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Tabel Data Tamu -->
        <div
            class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-100 dark:divide-gray-800">
                    <thead class="bg-gray-50/75 dark:bg-gray-800/40">
                        <tr>
                            <th class="px-6 py-4 text-start text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Nama Tamu</th>
                            <th class="px-6 py-4 text-start text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Kontak</th>
                            {{-- <th class="px-6 py-4 text-start text-xs font-semibold uppercase tracking-wider text-gray-500">Email</th> --}}
                            <th class="px-6 py-4 text-start text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Identitas</th>
                            <th class="px-6 py-4 text-start text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Alamat Domisili</th>
                            <th class="px-6 py-4 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Riwayat Reservasi</th>
                            <th class="px-6 py-4 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                                Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($guests as $g)
                            <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="font-bold text-gray-900 dark:text-white text-sm">
                                        {{ $g->name }}
                                    </div>
                                    @if ($g->notes)
                                        <div class="text-[11px] text-gray-400 italic mt-0.5 line-clamp-1 max-w-[200px]"
                                            title="{{ $g->notes }}">
                                            Catatan: {{ $g->notes }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 dark:text-gray-300">
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $g->phone) }}" target="_blank"
                                        class="hover:text-brand-500 hover:underline font-medium inline-flex items-center gap-1">
                                        {{ $g->phone }}
                                    </a>
                                </td>
                                {{-- <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500 dark:text-gray-400">
                                    {{ $g->email ?? '-' }}
                                </td> --}}
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-700 dark:text-gray-300">
                                    @if ($g->identity_number)
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200 mr-1">
                                            {{ $g->identity_type }}
                                        </span>
                                        <span class="font-mono">{{ $g->identity_number }}</span>
                                    @else
                                        <span class="text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 text-xs text-gray-600 dark:text-gray-400 max-w-xs truncate"
                                    title="{{ $g->address }}">
                                    {{ $g->address ?? '-' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    @if ($g->reservations_count > 0)
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-700 dark:bg-brand-500/15 dark:text-brand-400">
                                            {{ $g->reservations_count }} Reservasi
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium text-gray-400 bg-gray-50 dark:bg-gray-800">
                                            Belum ada
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center text-xs">
                                    <div class="inline-flex items-center gap-1.5">
                                        <!-- Tombol Edit -->
                                        <button type="button" @click="openEdit({{ json_encode($g) }})"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition font-medium">
                                            <x-svg.pencil class="size-3.5" />
                                            <span>Edit</span>
                                        </button>

                                        <!-- Tombol Hapus -->
                                        @if ($g->reservations_count === 0)
                                            <button type="button"
                                                @click="openDelete({{ $g->id }}, '{{ addslashes($g->name) }}')"
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-400 dark:hover:bg-rose-950/30 transition font-medium">
                                                <x-svg.trash-bin class="size-3.5" />
                                                <span>Hapus</span>
                                            </button>
                                        @else
                                            <span
                                                class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg border border-gray-100 text-gray-300 dark:border-gray-800 dark:text-gray-600 cursor-not-allowed font-medium"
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
                                        <x-svg.user class="w-10 h-10 text-gray-300 dark:text-gray-600 mb-2" />
                                        <p class="font-medium">Belum ada data tamu yang tersimpan.</p>
                                        <p class="text-xs text-gray-400 mt-1">Klik "Tambah Tamu Baru" untuk mendaftarkan
                                            tamu ke database.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($guests->hasPages())
                <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-800">
                    {{ $guests->links() }}
                </div>
            @endif
        </div>

        <!-- Modal Tambah Tamu Baru (Strictly using x-ui.select & @click.self) -->
        <div x-show="showCreateModal" x-cloak @click.self="showCreateModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div
                class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/50 dark:text-brand-400">
                            <x-svg.plus class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Tambah Tamu Baru
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Daftarkan identitas tamu ke buku tamu</p>
                        </div>
                    </div>
                    <button type="button" @click="showCreateModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form action="{{ route('master.guests.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Nama Lengkap Tamu <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                            placeholder="Cth: Budi Santoso"
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label
                                class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                No. Telepon / WhatsApp <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="phone" value="{{ old('phone') }}" required
                                placeholder="Cth: 081234567890"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>
                        <div>
                            <label
                                class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Email (Opsional)
                            </label>
                            <input type="email" name="email" value="{{ old('email') }}"
                                placeholder="budi@example.com"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label
                                class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Jenis Identitas <span class="text-rose-500">*</span>
                            </label>
                            <x-ui.select name="identity_type" :defaultValue="old('identity_type', 'KTP')">
                                <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                    <x-ui.select.value placeholder="Pilih Identitas" />
                                </x-ui.select.trigger>
                                <x-ui.select.content>
                                    <x-ui.select.item value="KTP">KTP</x-ui.select.item>
                                    <x-ui.select.item value="SIM">SIM</x-ui.select.item>
                                    <x-ui.select.item value="Passport">Passport</x-ui.select.item>
                                </x-ui.select.content>
                            </x-ui.select>
                        </div>
                        <div>
                            <label
                                class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Nomor Identitas (NIK/No SIM)
                            </label>
                            <input type="text" name="identity_number" value="{{ old('identity_number') }}"
                                placeholder="Cth: 3201012345670001"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Alamat Domisili (Opsional)
                        </label>
                        <textarea name="address" rows="2" placeholder="Alamat asal tamu..."
                            class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('address') }}</textarea>
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Catatan Khusus Tamu (Opsional)
                        </label>
                        <input type="text" name="notes" value="{{ old('notes') }}"
                            placeholder="Cth: Tamu langganan, preferensi khusus..."
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showCreateModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs">
                            Simpan Data Tamu
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Data Tamu (Strictly using x-ui.select & @click.self) -->
        <div x-show="showEditModal" x-cloak @click.self="showEditModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div
                class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/50 dark:text-brand-400">
                            <x-svg.pencil class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Edit Data Tamu
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Perbarui informasi kontak atau identitas
                                tamu</p>
                        </div>
                    </div>
                    <button type="button" @click="showEditModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/master/guests/' + editGuest.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Nama Lengkap Tamu <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" x-model="editGuest.name" required
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label
                                class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                No. Telepon / WhatsApp <span class="text-rose-500">*</span>
                            </label>
                            <input type="text" name="phone" x-model="editGuest.phone" required
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>
                        <div>
                            <label
                                class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Email (Opsional)
                            </label>
                            <input type="email" name="email" x-model="editGuest.email"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label
                                class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Jenis Identitas <span class="text-rose-500">*</span>
                            </label>
                            <x-ui.select name="identity_type" :defaultValue="'KTP'">
                                <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                    <x-ui.select.value placeholder="Pilih Identitas" />
                                </x-ui.select.trigger>
                                <x-ui.select.content>
                                    <x-ui.select.item value="KTP">KTP</x-ui.select.item>
                                    <x-ui.select.item value="SIM">SIM</x-ui.select.item>
                                    <x-ui.select.item value="Passport">Passport</x-ui.select.item>
                                </x-ui.select.content>
                            </x-ui.select>
                        </div>
                        <div>
                            <label
                                class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Nomor Identitas (NIK/No SIM)
                            </label>
                            <input type="text" name="identity_number" x-model="editGuest.identity_number"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Alamat Domisili (Opsional)
                        </label>
                        <textarea name="address" rows="2" x-model="editGuest.address"
                            class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                    </div>

                    <div>
                        <label
                            class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Catatan Khusus Tamu (Opsional)
                        </label>
                        <input type="text" name="notes" x-model="editGuest.notes"
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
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

        <!-- Modal Konfirmasi Hapus Tamu -->
        <div x-show="showDeleteModal" x-cloak @click.self="showDeleteModal = false"
            class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div
                class="w-full max-w-md rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400">
                            <x-svg.alert class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Hapus Data Tamu
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Tindakan ini tidak dapat dibatalkan</p>
                        </div>
                    </div>
                    <button type="button" @click="showDeleteModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/master/guests/' + deleteGuest.id" method="POST" class="space-y-4">
                    @csrf
                    @method('DELETE')

                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Apakah Anda yakin ingin menghapus data tamu <strong class="text-gray-900 dark:text-white"
                            x-text="deleteGuest.name"></strong>?
                    </p>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showDeleteModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-rose-600 text-xs font-semibold text-white hover:bg-rose-700 transition shadow-theme-xs">
                            Ya, Hapus Tamu
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
