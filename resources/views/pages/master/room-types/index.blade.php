@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6" x-data="{
        showCreateModal: false,
        showEditModal: false,
        showDeleteModal: false,
        editType: {
            id: null,
            name: '',
            base_price: '',
            meal_allowance: '',
            max_occupants: 2,
            is_active: '1',
            description: ''
        },
        deleteType: {
            id: null,
            name: ''
        },
        openEdit(type) {
            this.editType = {
                id: type.id,
                name: type.name || '',
                base_price: type.base_price || 0,
                meal_allowance: type.meal_allowance || 0,
                max_occupants: type.max_occupants || 2,
                is_active: type.is_active ? '1' : '0',
                description: type.description || ''
            };
            this.showEditModal = true;
        },
        openDelete(id, name) {
            this.deleteType = { id: id, name: name };
            this.showDeleteModal = true;
        }
    }">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                    Tipe Kamar & Konfigurasi Tarif
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Aturan tarif dasar per malam, kapasitas maksimal tamu, dan jatah pagu uang makan per orang.
                </p>
            </div>
            <div class="flex items-center gap-2.5">
                <button type="button" @click="showCreateModal = true"
                    class="px-4 py-2.5 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl transition inline-flex items-center gap-1.5 shadow-theme-xs">
                    <x-svg.plus class="w-4 h-4" />
                    Tambah Tipe Kamar
                </button>
                <a href="{{ route('master.rooms.index') }}"
                    class="px-4 py-2.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 rounded-xl transition inline-flex items-center gap-1.5">
                    ← Kembali ke Daftar Kamar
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
                    <span>Terjadi kesalahan pengisian form tipe kamar:</span>
                </div>
                <ul class="mt-2 list-disc list-inside text-xs space-y-1">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Grid Kartu Tipe Kamar -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @forelse ($roomTypes as $type)
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] flex flex-col justify-between">
                    <div>
                        <div class="flex items-start justify-between gap-4 mb-4">
                            <div>
                                <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                                    {{ $type->name }}
                                </h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    {{ $type->description ?: 'Belum ada keterangan tambahan.' }}
                                </p>
                            </div>
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold {{ $type->is_active ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                {{ $type->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 gap-4 pt-4 border-t border-gray-100 dark:border-gray-800 text-sm">
                            <div>
                                <span class="text-xs text-gray-400 block">Tarif Dasar / Malam:</span>
                                <span class="text-base font-bold text-gray-900 dark:text-white">
                                    Rp {{ number_format($type->base_price, 0, ',', '.') }}
                                </span>
                            </div>
                            <div>
                                <span class="text-xs text-gray-400 block">Kapasitas Maksimal:</span>
                                <span class="text-base font-bold text-gray-900 dark:text-white">
                                    {{ $type->max_occupants }} Orang
                                </span>
                            </div>
                            <div>
                                <span class="text-xs text-gray-400 block">Jatah Makan (Pagu / Org / Hari):</span>
                                <span class="text-sm font-semibold text-brand-600 dark:text-brand-400">
                                    Rp {{ number_format($type->meal_allowance, 0, ',', '.') }}
                                </span>
                            </div>
                            <div>
                                <span class="text-xs text-gray-400 block">Jumlah Kamar Terdaftar:</span>
                                <span class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                                    {{ $type->rooms_count }} Unit Kamar
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Aksi di bagian bawah kartu -->
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-2">
                        <button type="button"
                            @click="openEdit({{ json_encode($type) }})"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200 text-gray-700 hover:bg-gray-100 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 text-xs font-medium transition">
                            <x-svg.pencil class="size-3.5" />
                            <span>Edit Tipe Kamar</span>
                        </button>

                        @if ($type->rooms_count === 0)
                            <button type="button"
                                @click="openDelete({{ $type->id }}, '{{ addslashes($type->name) }}')"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 dark:border-rose-900/50 dark:text-rose-400 dark:hover:bg-rose-950/30 text-xs font-medium transition">
                                <x-svg.trash-bin class="size-3.5" />
                                <span>Hapus</span>
                            </button>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-100 text-gray-300 dark:border-gray-800 dark:text-gray-600 text-xs font-medium cursor-not-allowed"
                                title="Tidak dapat dihapus karena masih digunakan oleh {{ $type->rooms_count }} kamar">
                                <x-svg.trash-bin class="size-3.5" />
                                <span>Hapus</span>
                            </span>
                        @endif
                    </div>
                </div>
            @empty
                <div class="col-span-2 rounded-2xl border border-gray-200 bg-white p-12 text-center text-gray-400 dark:border-gray-800 dark:bg-white/[0.03]">
                    <x-svg.info-circle class="w-10 h-10 text-gray-300 dark:text-gray-600 mb-2 mx-auto" />
                    <p class="font-medium text-sm">Belum ada tipe kamar yang terdaftar.</p>
                    <p class="text-xs text-gray-400 mt-1">Klik "Tambah Tipe Kamar" untuk menambahkan tipe kamar baru.</p>
                </div>
            @endforelse
        </div>

        <!-- Modal Tambah Tipe Kamar (Strictly using x-ui.select & @click.self) -->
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
                                Tambah Tipe Kamar Baru
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Konfigurasi tarif, kapasitas, dan jatah makan</p>
                        </div>
                    </div>
                    <button type="button" @click="showCreateModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form action="{{ route('master.room-types.store') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Nama Tipe Kamar <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" value="{{ old('name') }}" required placeholder="Cth: Deluxe Family Room"
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Tarif Dasar / Malam (Rp) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" name="base_price" value="{{ old('base_price') }}" min="1" step="1000" required placeholder="Cth: 350000"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Jatah Makan (Rp/Org/Hari) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" name="meal_allowance" value="{{ old('meal_allowance', 0) }}" min="0" step="1000" required placeholder="Cth: 20000"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Kapasitas Maksimal (Orang) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" name="max_occupants" value="{{ old('max_occupants', 2) }}" min="1" max="20" required placeholder="Cth: 2"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Status Keaktifan <span class="text-rose-500">*</span>
                            </label>
                            <x-ui.select name="is_active" :defaultValue="old('is_active', '1')">
                                <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                    <x-ui.select.value placeholder="Pilih Status" />
                                </x-ui.select.trigger>
                                <x-ui.select.content>
                                    <x-ui.select.item value="1">Aktif (Dapat Dipesan)</x-ui.select.item>
                                    <x-ui.select.item value="0">Nonaktif</x-ui.select.item>
                                </x-ui.select.content>
                            </x-ui.select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Deskripsi & Fasilitas Kamar (Opsional)
                        </label>
                        <textarea name="description" rows="3" placeholder="Rincian fasilitas, tipe bed, view kamar, dll..."
                            class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('description') }}</textarea>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showCreateModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-brand-500 text-xs font-semibold text-white hover:bg-brand-600 transition shadow-theme-xs">
                            Simpan Tipe Kamar
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Tipe Kamar (Strictly using x-ui.select & @click.self) -->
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
                                Edit Tipe Kamar
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Perbarui tarif, kapasitas, atau deskripsi</p>
                        </div>
                    </div>
                    <button type="button" @click="showEditModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/master/room-types/' + editType.id" method="POST" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Nama Tipe Kamar <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="name" x-model="editType.name" required
                            class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Tarif Dasar / Malam (Rp) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" name="base_price" x-model="editType.base_price" min="1" step="1000" required
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Jatah Makan (Rp/Org/Hari) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" name="meal_allowance" x-model="editType.meal_allowance" min="0" step="1000" required
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Kapasitas Maksimal (Orang) <span class="text-rose-500">*</span>
                            </label>
                            <input type="number" name="max_occupants" x-model="editType.max_occupants" min="1" max="20" required
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                Status Keaktifan <span class="text-rose-500">*</span>
                            </label>
                            <x-ui.select name="is_active" :defaultValue="'1'">
                                <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                    <x-ui.select.value placeholder="Pilih Status" />
                                </x-ui.select.trigger>
                                <x-ui.select.content>
                                    <x-ui.select.item value="1">Aktif (Dapat Dipesan)</x-ui.select.item>
                                    <x-ui.select.item value="0">Nonaktif</x-ui.select.item>
                                </x-ui.select.content>
                            </x-ui.select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                            Deskripsi & Fasilitas Kamar (Opsional)
                        </label>
                        <textarea name="description" rows="3" x-model="editType.description"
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

        <!-- Modal Konfirmasi Hapus Tipe Kamar -->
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
                                Hapus Tipe Kamar
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Tindakan ini tidak dapat dibatalkan</p>
                        </div>
                    </div>
                    <button type="button" @click="showDeleteModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form :action="'/master/room-types/' + deleteType.id" method="POST" class="space-y-4">
                    @csrf
                    @method('DELETE')

                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        Apakah Anda yakin ingin menghapus tipe kamar <strong class="text-gray-900 dark:text-white" x-text="deleteType.name"></strong>?
                    </p>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showDeleteModal = false"
                            class="px-4 py-2.5 rounded-xl border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-800 transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-5 py-2.5 rounded-xl bg-rose-600 text-xs font-semibold text-white hover:bg-rose-700 transition shadow-theme-xs">
                            Ya, Hapus Tipe Kamar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
