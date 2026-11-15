@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6" 
        x-data="{ hasVehicleRental: {{ old('vehicle_rental.service_id') ? 'true' : 'false' }} }">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mb-1">
                    <a href="{{ route('reservations.index') }}" class="hover:text-brand-500">Reservasi</a>
                    <span>/</span>
                    <span class="text-gray-800 dark:text-white font-medium">Buat Baru</span>
                </div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                    Form Reservasi Homestay
                </h2>
            </div>
            <div>
                <a href="{{ route('reservations.index') }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 transition">
                    Kembali ke Daftar
                </a>
            </div>
        </div>

        @if ($errors->any())
            <div class="mb-6 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400">
                <div class="flex items-center gap-2 font-semibold text-sm mb-1">
                    <x-svg.octagon-alert class="w-5 h-5 text-red-600 shrink-0" />
                    <span>Mohon periksa kembali inputan Anda:</span>
                </div>
                <ul class="list-disc list-inside text-xs space-y-1 ms-6">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('reservations.store') }}" method="POST" id="reservationForm">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Kolom Kiri: Form Data Tamu, Kamar, & Kendaraan -->
                <div class="lg:col-span-8 space-y-6">

                    <!-- Kartu 1: Data Tamu Utama -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-4 mb-5">
                            <h3 class="text-base font-semibold text-gray-800 dark:text-white">
                                1. Tamu Pemesan (Tamu Utama)
                            </h3>
                            <button type="button" id="btnOpenNewGuestModal"
                                class="inline-flex items-center gap-1.5 text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">
                                <x-svg.plus class="w-3.5 h-3.5" />
                                Tambah Tamu Baru
                            </button>
                        </div>

                        <div class="space-y-4">
                            <div id="guestSelectWrapper">
                                <label for="guestSelect" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    Cari Tamu Terdaftar <span class="text-red-500">*</span>
                                </label>
                                <select id="guestSelect" name="primary_guest_id" class="w-full" required>
                                    <option></option>
                                </select>
                                <p class="text-xs text-gray-400 mt-1.5">
                                    Pencarian langsung terhubung ke database buku tamu.
                                </p>
                            </div>

                            <!-- Card Informasi Tamu Terpilih (Clean, Elegant & Profesional) -->
                            <div id="selectedGuestCard" class="hidden p-4 rounded-xl border border-brand-100 bg-brand-50/40 dark:border-brand-900/40 dark:bg-brand-950/20 transition-all duration-200">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <div class="size-11 rounded-full bg-brand-100 dark:bg-brand-900/60 flex items-center justify-center text-brand-600 dark:text-brand-300 font-bold text-sm shadow-xs shrink-0" id="guestAvatarInitial">
                                            <x-svg.user class="size-5" />
                                        </div>
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h4 id="guestCardName" class="font-bold text-sm text-gray-900 dark:text-white">
                                                    Nama Tamu
                                                </h4>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-400">
                                                    <x-svg.check-circle class="size-3" />
                                                    Tamu Terdaftar
                                                </span>
                                            </div>
                                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">Tamu Pemesan Utama Reservasi</p>
                                        </div>
                                    </div>
                                    <button type="button" id="btnClearSelectedGuest" class="text-xs text-gray-400 hover:text-red-500 transition-colors p-1" title="Hapus Pilihan Tamu">
                                        <x-svg.x class="size-4" />
                                    </button>
                                </div>

                                <div class="mt-3.5 pt-3 border-t border-brand-100 dark:border-brand-900/30 grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div class="flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300">
                                        <span class="p-1.5 rounded-lg bg-white dark:bg-gray-800 text-brand-600 dark:text-brand-400 border border-brand-100/60 dark:border-brand-900/40 shrink-0">
                                            <x-svg.chat class="size-3.5" />
                                        </span>
                                        <div class="min-w-0">
                                            <span class="block text-[10px] text-gray-400 font-medium uppercase tracking-wider">Telepon / WA</span>
                                            <span id="guestCardPhone" class="font-semibold text-gray-900 dark:text-white truncate block">-</span>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300">
                                        <span class="p-1.5 rounded-lg bg-white dark:bg-gray-800 text-blue-600 dark:text-blue-400 border border-blue-100/60 dark:border-blue-900/40 shrink-0">
                                            <x-svg.envelope class="size-3.5" />
                                        </span>
                                        <div class="min-w-0">
                                            <span class="block text-[10px] text-gray-400 font-medium uppercase tracking-wider">Email</span>
                                            <span id="guestCardEmail" class="font-semibold text-gray-900 dark:text-white truncate block">-</span>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 text-xs text-gray-700 dark:text-gray-300">
                                        <span class="p-1.5 rounded-lg bg-white dark:bg-gray-800 text-purple-600 dark:text-purple-400 border border-purple-100/60 dark:border-purple-900/40 shrink-0">
                                            <x-svg.file class="size-3.5" />
                                        </span>
                                        <div class="min-w-0">
                                            <span class="block text-[10px] text-gray-400 font-medium uppercase tracking-wider" id="guestCardIdType">Identitas</span>
                                            <span id="guestCardIdNumber" class="font-semibold text-gray-900 dark:text-white truncate block">-</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">
                                    Catatan / Permintaan Khusus Tamu
                                </label>
                                <textarea name="notes" rows="2" placeholder="Contoh: Tamu butuh jemputan di bandara, request lantai bawah, dsb."
                                    class="w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">{{ old('notes') }}</textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Kartu 2: Alokasi Kamar (Dukungan Multi-Kamar) -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-4 mb-5">
                            <div>
                                <h3 class="text-base font-semibold text-gray-800 dark:text-white">
                                    2. Alokasi Kamar Menginap
                                </h3>
                                <p class="text-xs text-gray-400 mt-0.5">
                                    Satu reservasi dapat memuat beberapa kamar dengan tanggal check-in/out masing-masing.
                                </p>
                            </div>
                            <button type="button" id="btnAddRoomRow"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-gray-800 hover:bg-gray-900 dark:bg-gray-700 dark:hover:bg-gray-600 rounded-lg transition">
                                <x-svg.plus class="w-3.5 h-3.5" />
                                Tambah Kamar
                            </button>
                        </div>

                        <!-- Container Baris Kamar -->
                        <div id="roomRowsContainer" class="space-y-4">
                            <!-- Template Baris Kamar Pertama (Index 0) -->
                            <div class="room-row rounded-xl border border-gray-200 bg-gray-50/50 p-4 dark:border-gray-700 dark:bg-white/[0.02] relative"
                                data-index="0">
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-start">
                                    <!-- Pilih Kamar (Select2 Client-side) -->
                                    <div class="md:col-span-4">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                            Pilih Kamar <span class="text-red-500">*</span>
                                        </label>
                                        <select name="rooms[0][room_id]" class="room-select select2-room w-full" required>
                                            <option value="">-- Cari / Pilih Kamar --</option>
                                            @foreach ($rooms as $r)
                                                <option value="{{ $r->id }}"
                                                    data-price="{{ $r->roomType->base_price }}"
                                                    data-allowance="{{ $r->roomType->meal_allowance }}"
                                                    data-capacity="{{ $r->roomType->max_occupants }}"
                                                    data-type="{{ $r->roomType->name }}">
                                                    Kamar {{ $r->room_number }} ({{ $r->roomType->name }} - Rp {{ number_format($r->roomType->base_price, 0, ',', '.') }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="room-availability-status mt-1.5"></div>
                                    </div>

                                    <!-- Waktu Check-in -->
                                    <div class="md:col-span-3">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                            Waktu Check-in <span class="text-red-500">*</span>
                                        </label>
                                        <input type="datetime-local" name="rooms[0][check_in_date]"
                                            value="{{ date('Y-m-d\T14:00') }}"
                                            class="checkin-input h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" required />
                                    </div>

                                    <!-- Waktu Check-out -->
                                    <div class="md:col-span-3">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                            Waktu Check-out <span class="text-red-500">*</span>
                                        </label>
                                        <input type="datetime-local" name="rooms[0][check_out_date]"
                                            value="{{ date('Y-m-d\T12:00', strtotime('+1 day')) }}"
                                            class="checkout-input h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" required />
                                    </div>

                                    <!-- Jumlah Tamu & Hapus -->
                                    <div class="md:col-span-2 flex items-end gap-2">
                                        <div class="w-full">
                                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                                Jml Tamu <span class="text-red-500">*</span>
                                            </label>
                                            <input type="number" name="rooms[0][guest_count]" value="1" min="1" max="10"
                                                class="guest-count-input h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-800 text-center dark:border-gray-700 dark:bg-gray-900 dark:text-white" required />
                                        </div>
                                        <button type="button" class="btn-remove-room h-10 px-2.5 text-gray-400 hover:text-red-500 rounded-lg transition" title="Hapus Kamar" style="display: none;">
                                            <x-svg.trash-bin class="w-4 h-4" />
                                        </button>
                                    </div>
                                </div>

                                <!-- Card Informasi Kamar Terpilih (Clean, Elegant & Profesional) -->
                                <div class="room-info-card hidden mt-3.5 p-3.5 rounded-xl border border-gray-200/90 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900/90 transition-all duration-200">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-2.5 border-b border-gray-100 dark:border-gray-800">
                                        <div class="flex items-center gap-2.5">
                                            <div class="p-2 rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-950/60 dark:text-brand-400 shrink-0">
                                                <x-svg.aspect-square class="size-4" />
                                            </div>
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <span class="room-card-number font-bold text-sm text-gray-900 dark:text-white">Kamar -</span>
                                                    <span class="room-card-badge inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300">-</span>
                                                </div>
                                                <p class="room-card-desc text-xs text-gray-400 mt-0.5">Kamar prima homestay siap huni</p>
                                            </div>
                                        </div>
                                        <div class="text-left sm:text-right">
                                            <span class="block text-[10px] uppercase tracking-wider text-gray-400 font-medium">Tarif Menginap</span>
                                            <span class="room-card-price text-sm font-bold text-brand-600 dark:text-brand-400">Rp 0 <span class="text-xs font-normal text-gray-400">/ malam</span></span>
                                        </div>
                                    </div>

                                    <div class="mt-2.5 grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs text-gray-600 dark:text-gray-300">
                                        <div class="flex items-center gap-2 p-2 rounded-lg bg-gray-50/80 dark:bg-gray-800/50">
                                            <x-svg.users class="size-4 text-gray-400 shrink-0" />
                                            <div>
                                                <span class="block text-[10px] text-gray-400 font-medium">Kapasitas Maksimal</span>
                                                <span class="room-card-capacity font-semibold text-gray-800 dark:text-gray-200">- Orang</span>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2 p-2 rounded-lg bg-gray-50/80 dark:bg-gray-800/50">
                                            <x-svg.box class="size-4 text-brand-500 shrink-0" />
                                            <div>
                                                <span class="block text-[10px] text-gray-400 font-medium">Pagu Uang Makan</span>
                                                <span class="room-card-allowance font-semibold text-brand-600 dark:text-brand-400">Rp 0 / org / hari</span>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2 p-2 rounded-lg bg-gray-50/80 dark:bg-gray-800/50">
                                            <div class="room-card-status-icon shrink-0">
                                                <span class="inline-block size-2 rounded-full bg-gray-400"></span>
                                            </div>
                                            <div>
                                                <span class="block text-[10px] text-gray-400 font-medium">Status Ketersediaan</span>
                                                <span class="room-card-availability font-semibold text-gray-600 dark:text-gray-300">Menunggu Jadwal</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Alert Extra Charge Early Check-in di Card Kamar -->
                                    <div class="room-card-early-alert hidden mt-2.5 pt-2 border-t border-amber-200/60 dark:border-amber-900/40 flex items-center justify-between text-xs text-amber-800 dark:text-amber-200 bg-amber-50/70 dark:bg-amber-950/30 p-2 rounded-lg">
                                        <div class="flex items-center gap-1.5 font-medium">
                                            <x-svg.time class="size-3.5 text-amber-600 dark:text-amber-400 shrink-0" />
                                            <span>Kena Extra Charge Early Check-in (&lt; 08:00):</span>
                                        </div>
                                        <span class="font-bold text-amber-900 dark:text-amber-100 room-card-early-amount">+Rp 0 (50%)</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Template HTML untuk Baris Kamar Tambahan -->
                        <template id="roomRowTemplate">
                            <div class="room-row rounded-xl border border-gray-200 bg-gray-50/50 p-4 dark:border-gray-700 dark:bg-white/[0.02] relative"
                                data-index="__INDEX__">
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-start">
                                    <!-- Pilih Kamar (Select2 Client-side) -->
                                    <div class="md:col-span-4">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                            Pilih Kamar <span class="text-red-500">*</span>
                                        </label>
                                        <select name="rooms[__INDEX__][room_id]" class="room-select select2-room w-full" required>
                                            <option value="">-- Cari / Pilih Kamar --</option>
                                            @foreach ($rooms as $r)
                                                <option value="{{ $r->id }}"
                                                    data-price="{{ $r->roomType->base_price }}"
                                                    data-allowance="{{ $r->roomType->meal_allowance }}"
                                                    data-capacity="{{ $r->roomType->max_occupants }}"
                                                    data-type="{{ $r->roomType->name }}">
                                                    Kamar {{ $r->room_number }} ({{ $r->roomType->name }} - Rp {{ number_format($r->roomType->base_price, 0, ',', '.') }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <div class="room-availability-status mt-1.5"></div>
                                    </div>

                                    <!-- Waktu Check-in -->
                                    <div class="md:col-span-3">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                            Waktu Check-in <span class="text-red-500">*</span>
                                        </label>
                                        <input type="datetime-local" name="rooms[__INDEX__][check_in_date]"
                                            value="{{ date('Y-m-d\T14:00') }}"
                                            class="checkin-input h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" required />
                                    </div>

                                    <!-- Waktu Check-out -->
                                    <div class="md:col-span-3">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                            Waktu Check-out <span class="text-red-500">*</span>
                                        </label>
                                        <input type="datetime-local" name="rooms[__INDEX__][check_out_date]"
                                            value="{{ date('Y-m-d\T12:00', strtotime('+1 day')) }}"
                                            class="checkout-input h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" required />
                                    </div>

                                    <!-- Jumlah Tamu & Hapus -->
                                    <div class="md:col-span-2 flex items-end gap-2">
                                        <div class="w-full">
                                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                                Jml Tamu <span class="text-red-500">*</span>
                                            </label>
                                            <input type="number" name="rooms[__INDEX__][guest_count]" value="1" min="1" max="10"
                                                class="guest-count-input h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-800 text-center dark:border-gray-700 dark:bg-gray-900 dark:text-white" required />
                                        </div>
                                        <button type="button" class="btn-remove-room h-10 px-2.5 text-gray-400 hover:text-red-500 rounded-lg transition" title="Hapus Kamar">
                                            <x-svg.trash-bin class="w-4 h-4" />
                                        </button>
                                    </div>
                                </div>

                                <!-- Card Informasi Kamar Terpilih (Clean, Elegant & Profesional) -->
                                <div class="room-info-card hidden mt-3.5 p-3.5 rounded-xl border border-gray-200/90 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900/90 transition-all duration-200">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-2.5 border-b border-gray-100 dark:border-gray-800">
                                        <div class="flex items-center gap-2.5">
                                            <div class="p-2 rounded-lg bg-brand-50 text-brand-600 dark:bg-brand-950/60 dark:text-brand-400 shrink-0">
                                                <x-svg.aspect-square class="size-4" />
                                            </div>
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <span class="room-card-number font-bold text-sm text-gray-900 dark:text-white">Kamar -</span>
                                                    <span class="room-card-badge inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300">-</span>
                                                </div>
                                                <p class="room-card-desc text-xs text-gray-400 mt-0.5">Kamar prima homestay siap huni</p>
                                            </div>
                                        </div>
                                        <div class="text-left sm:text-right">
                                            <span class="block text-[10px] uppercase tracking-wider text-gray-400 font-medium">Tarif Menginap</span>
                                            <span class="room-card-price text-sm font-bold text-brand-600 dark:text-brand-400">Rp 0 <span class="text-xs font-normal text-gray-400">/ malam</span></span>
                                        </div>
                                    </div>

                                    <div class="mt-2.5 grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-xs text-gray-600 dark:text-gray-300">
                                        <div class="flex items-center gap-2 p-2 rounded-lg bg-gray-50/80 dark:bg-gray-800/50">
                                            <x-svg.users class="size-4 text-gray-400 shrink-0" />
                                            <div>
                                                <span class="block text-[10px] text-gray-400 font-medium">Kapasitas Maksimal</span>
                                                <span class="room-card-capacity font-semibold text-gray-800 dark:text-gray-200">- Orang</span>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2 p-2 rounded-lg bg-gray-50/80 dark:bg-gray-800/50">
                                            <x-svg.box class="size-4 text-brand-500 shrink-0" />
                                            <div>
                                                <span class="block text-[10px] text-gray-400 font-medium">Pagu Uang Makan</span>
                                                <span class="room-card-allowance font-semibold text-brand-600 dark:text-brand-400">Rp 0 / org / hari</span>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2 p-2 rounded-lg bg-gray-50/80 dark:bg-gray-800/50">
                                            <div class="room-card-status-icon shrink-0">
                                                <span class="inline-block size-2 rounded-full bg-gray-400"></span>
                                            </div>
                                            <div>
                                                <span class="block text-[10px] text-gray-400 font-medium">Status Ketersediaan</span>
                                                <span class="room-card-availability font-semibold text-gray-600 dark:text-gray-300">Menunggu Jadwal</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Alert Extra Charge Early Check-in di Card Kamar -->
                                    <div class="room-card-early-alert hidden mt-2.5 pt-2 border-t border-amber-200/60 dark:border-amber-900/40 flex items-center justify-between text-xs text-amber-800 dark:text-amber-200 bg-amber-50/70 dark:bg-amber-950/30 p-2 rounded-lg">
                                        <div class="flex items-center gap-1.5 font-medium">
                                            <x-svg.time class="size-3.5 text-amber-600 dark:text-amber-400 shrink-0" />
                                            <span>Kena Extra Charge Early Check-in (&lt; 08:00):</span>
                                        </div>
                                        <span class="font-bold text-amber-900 dark:text-amber-100 room-card-early-amount">+Rp 0 (50%)</span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Kartu 3: Sewa Kendaraan Homestay (Diambil dari Master Services & Mempunyai Stok) -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-4 mb-4">
                            <div>
                                <h3 class="text-base font-semibold text-gray-800 dark:text-white">
                                    3. Sewa Kendaraan Homestay (Opsional)
                                </h3>
                                <p class="text-xs text-gray-400 mt-0.5">
                                    Disediakan langsung oleh homestay dengan kontrol stok unit &amp; tarif harian resmi.
                                </p>
                            </div>
                            <label class="relative inline-flex items-center cursor-pointer" title="Aktifkan/Nonaktifkan Sewa Kendaraan">
                                <input type="checkbox" id="hasVehicleRentalToggle" x-model="hasVehicleRental" {{ (old('vehicle_rentals') || old('vehicle_rental.service_id')) ? 'checked' : '' }} class="sr-only peer">
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-brand-500"></div>
                            </label>
                        </div>

                        <!-- Form Detail Kendaraan (Muncul saat switch aktif) -->
                        <div id="vehicleRentalSection" x-show="hasVehicleRental" x-transition class="space-y-4">
                            <div id="vehicleRowsContainer" class="space-y-4">
                                <!-- Baris Kendaraan Pertama (Index 0) -->
                                <div class="vehicle-row rounded-xl border border-gray-200/80 bg-gray-50/50 p-4 dark:border-gray-800 dark:bg-white/[0.02]" data-vindex="0">
                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-start">
                                        <div class="md:col-span-5">
                                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                                Pilih Unit Kendaraan Homestay <span class="text-red-500">*</span>
                                            </label>
                                            <select name="vehicle_rentals[0][service_id]" class="vehicle-select select2-vehicle w-full">
                                                <option value="">-- Cari / Pilih Kendaraan Homestay --</option>
                                                @foreach ($vehicleServices as $vs)
                                                    <option value="{{ $vs->id }}"
                                                        data-price="{{ (int) $vs->price }}"
                                                        data-stock="{{ (int) ($vs->stock ?? 1) }}"
                                                        data-name="{{ $vs->name }}">
                                                        {{ $vs->name }} (Rp {{ number_format($vs->price, 0, ',', '.') }}/hari - Stok: {{ $vs->stock ?? 1 }} unit)
                                                    </option>
                                                @endforeach
                                            </select>
                                            <input type="hidden" name="vehicle_rentals[0][daily_rate_snapshot]" class="vehicle-daily-rate" value="0">
                                            <div class="vehicle-stock-meta text-[11px] text-gray-400 mt-1">Stok unit homestay: -</div>
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                                Jml Unit <span class="text-red-500">*</span>
                                            </label>
                                            <input type="number" name="vehicle_rentals[0][quantity]" value="1" min="1" max="10"
                                                class="vehicle-qty h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-800 text-center dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                                Durasi (Hari) <span class="text-red-500">*</span>
                                            </label>
                                            <input type="number" name="vehicle_rentals[0][rental_days]" value="1" min="1"
                                                class="vehicle-days h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-800 text-center dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                                        </div>
                                        <div class="md:col-span-3 flex items-end gap-2">
                                            <div class="w-full">
                                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                                    Subtotal Biaya Sewa
                                                </label>
                                                <input type="hidden" name="vehicle_rentals[0][agreed_price]" class="vehicle-agreed-price" value="0" />
                                                <div class="vehicle-subtotal-display h-10 flex items-center px-3 rounded-lg bg-gray-100 dark:bg-gray-800 text-xs font-bold text-gray-900 dark:text-white">
                                                    Rp 0
                                                </div>
                                            </div>
                                            <button type="button" class="btn-remove-vehicle h-10 px-2.5 text-gray-400 hover:text-red-500 rounded-lg transition" title="Hapus Kendaraan" style="display: none;">
                                                <x-svg.trash-bin class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 pt-3 mt-3 border-t border-gray-100 dark:border-gray-800/80 items-center">
                                        <div class="md:col-span-4">
                                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">
                                                Waktu Mulai Sewa
                                            </label>
                                            <input type="datetime-local" name="vehicle_rentals[0][rental_start_at]"
                                                value="{{ date('Y-m-d\T14:00') }}"
                                                class="vehicle-start-date h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                                        </div>
                                        <div class="md:col-span-4">
                                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">
                                                Waktu Selesai Sewa
                                            </label>
                                            <input type="datetime-local" name="vehicle_rentals[0][rental_end_at]"
                                                value="{{ date('Y-m-d\T12:00', strtotime('+1 day')) }}"
                                                class="vehicle-end-date h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                                        </div>
                                        <div class="md:col-span-4">
                                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">
                                                Catatan / Request
                                            </label>
                                            <input type="text" name="vehicle_rentals[0][notes]" placeholder="Contoh: Helm 2 buah, plat genap, dsb."
                                                class="h-9 w-full rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                                        </div>
                                    </div>

                                    <!-- Card Informasi Kendaraan Terpilih (Clean, Elegant & Profesional) -->
                                    <div class="vehicle-info-card hidden mt-3 p-3 rounded-xl border border-gray-200/90 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900/90 transition-all">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                            <div class="flex items-center gap-2.5">
                                                <div class="p-2 rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400 shrink-0">
                                                    <x-svg.check-circle class="size-4" />
                                                </div>
                                                <div>
                                                    <div class="flex items-center gap-2">
                                                        <span class="vehicle-card-name font-bold text-sm text-gray-900 dark:text-white">-</span>
                                                        <span class="vehicle-card-stock inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">Stok Tersedia</span>
                                                    </div>
                                                    <p class="vehicle-card-calc text-xs text-gray-400 mt-0.5">Tarif: Rp 0 / hari</p>
                                                </div>
                                            </div>
                                            <div class="text-left sm:text-right">
                                                <span class="block text-[10px] uppercase tracking-wider text-gray-400 font-medium">Subtotal Sewa</span>
                                                <span class="vehicle-card-subtotal text-sm font-bold text-emerald-600 dark:text-emerald-400">Rp 0</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tombol Tambah Kendaraan (Clean, Elegant & Ergonomis di Bawah List Kendaraan) -->
                            <div class="pt-1">
                                <button type="button" id="btnAddVehicleRow"
                                    class="w-full py-2.5 px-4 rounded-xl border border-dashed border-gray-300 dark:border-gray-700 bg-white hover:bg-brand-50/40 hover:border-brand-400 dark:bg-gray-900/40 dark:hover:bg-brand-950/20 dark:hover:border-brand-500 text-xs font-semibold text-gray-700 hover:text-brand-600 dark:text-gray-300 dark:hover:text-brand-400 inline-flex items-center justify-center gap-2 transition-all shadow-theme-xs group">
                                    <span class="p-1 rounded-md bg-gray-100 group-hover:bg-brand-100 text-gray-600 group-hover:text-brand-600 dark:bg-gray-800 dark:group-hover:bg-brand-900/60 dark:text-gray-400 dark:group-hover:text-brand-400 transition-colors">
                                        <x-svg.plus class="size-3.5" />
                                    </span>
                                    <span>Tambah Unit / Tipe Kendaraan Lain</span>
                                </button>
                            </div>
                        </div>

                        <!-- Template HTML untuk Baris Kendaraan Tambahan -->
                        <template id="vehicleRowTemplate">
                            <div class="vehicle-row rounded-xl border border-gray-200/80 bg-gray-50/50 p-4 dark:border-gray-800 dark:bg-white/[0.02]" data-vindex="__VINDEX__">
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-start">
                                    <div class="md:col-span-5">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                            Pilih Unit Kendaraan Homestay <span class="text-red-500">*</span>
                                        </label>
                                        <select name="vehicle_rentals[__VINDEX__][service_id]" class="vehicle-select select2-vehicle w-full">
                                            <option value="">-- Cari / Pilih Kendaraan Homestay --</option>
                                            @foreach ($vehicleServices as $vs)
                                                <option value="{{ $vs->id }}"
                                                    data-price="{{ (int) $vs->price }}"
                                                    data-stock="{{ (int) ($vs->stock ?? 1) }}"
                                                    data-name="{{ $vs->name }}">
                                                    {{ $vs->name }} (Rp {{ number_format($vs->price, 0, ',', '.') }}/hari - Stok: {{ $vs->stock ?? 1 }} unit)
                                                </option>
                                            @endforeach
                                        </select>
                                        <input type="hidden" name="vehicle_rentals[__VINDEX__][daily_rate_snapshot]" class="vehicle-daily-rate" value="0">
                                        <div class="vehicle-stock-meta text-[11px] text-gray-400 mt-1">Stok unit homestay: -</div>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                            Jml Unit <span class="text-red-500">*</span>
                                        </label>
                                        <input type="number" name="vehicle_rentals[__VINDEX__][quantity]" value="1" min="1" max="10"
                                            class="vehicle-qty h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-800 text-center dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                            Durasi (Hari) <span class="text-red-500">*</span>
                                        </label>
                                        <input type="number" name="vehicle_rentals[__VINDEX__][rental_days]" value="1" min="1"
                                            class="vehicle-days h-10 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-800 text-center dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                                    </div>
                                    <div class="md:col-span-3 flex items-end gap-2">
                                        <div class="w-full">
                                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">
                                                Subtotal Biaya Sewa
                                            </label>
                                            <input type="hidden" name="vehicle_rentals[__VINDEX__][agreed_price]" class="vehicle-agreed-price" value="0" />
                                            <div class="vehicle-subtotal-display h-10 flex items-center px-3 rounded-lg bg-gray-100 dark:bg-gray-800 text-xs font-bold text-gray-900 dark:text-white">
                                                Rp 0
                                            </div>
                                        </div>
                                        <button type="button" class="btn-remove-vehicle h-10 px-2.5 text-gray-400 hover:text-red-500 rounded-lg transition" title="Hapus Kendaraan">
                                            <x-svg.trash-bin class="w-4 h-4" />
                                        </button>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 pt-3 mt-3 border-t border-gray-100 dark:border-gray-800/80 items-center">
                                    <div class="md:col-span-4">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">
                                            Waktu Mulai Sewa
                                        </label>
                                        <input type="datetime-local" name="vehicle_rentals[__VINDEX__][rental_start_at]"
                                            value="{{ date('Y-m-d\T14:00') }}"
                                            class="vehicle-start-date h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                                    </div>
                                    <div class="md:col-span-4">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">
                                            Waktu Selesai Sewa
                                        </label>
                                        <input type="datetime-local" name="vehicle_rentals[__VINDEX__][rental_end_at]"
                                            value="{{ date('Y-m-d\T12:00', strtotime('+1 day')) }}"
                                            class="vehicle-end-date h-9 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                                    </div>
                                    <div class="md:col-span-4">
                                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">
                                            Catatan / Request
                                        </label>
                                        <input type="text" name="vehicle_rentals[__VINDEX__][notes]" placeholder="Contoh: Helm 2 buah, plat genap, dsb."
                                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-3 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                                    </div>
                                </div>

                                <!-- Card Informasi Kendaraan Terpilih (Clean, Elegant & Profesional) -->
                                <div class="vehicle-info-card hidden mt-3 p-3 rounded-xl border border-gray-200/90 bg-white shadow-xs dark:border-gray-800 dark:bg-gray-900/90 transition-all">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                        <div class="flex items-center gap-2.5">
                                            <div class="p-2 rounded-lg bg-emerald-50 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400 shrink-0">
                                                <x-svg.check-circle class="size-4" />
                                            </div>
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <span class="vehicle-card-name font-bold text-sm text-gray-900 dark:text-white">-</span>
                                                    <span class="vehicle-card-stock inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-medium bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-300">Stok Tersedia</span>
                                                </div>
                                                <p class="vehicle-card-calc text-xs text-gray-400 mt-0.5">Tarif: Rp 0 / hari</p>
                                            </div>
                                        </div>
                                        <div class="text-left sm:text-right">
                                            <span class="block text-[10px] uppercase tracking-wider text-gray-400 font-medium">Subtotal Sewa</span>
                                            <span class="vehicle-card-subtotal text-sm font-bold text-emerald-600 dark:text-emerald-400">Rp 0</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Kolom Kanan: Ringkasan Kalkulasi Live & Tombol Submit -->
                <div class="lg:col-span-4 space-y-6 lg:sticky lg:top-6">
                    <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                        <h3 class="text-base font-semibold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                            Ringkasan Estimasi Booking
                        </h3>

                        <div class="space-y-3.5 text-sm">
                            <div class="flex justify-between items-center text-gray-600 dark:text-gray-400">
                                <span>Jumlah Kamar:</span>
                                <span id="summaryTotalRooms" class="font-medium text-gray-800 dark:text-white">1 Kamar</span>
                            </div>

                            <div class="flex justify-between items-center text-gray-600 dark:text-gray-400">
                                <span>Total Tamu:</span>
                                <span id="summaryTotalGuests" class="font-medium text-gray-800 dark:text-white">1 Orang</span>
                            </div>

                            <div class="flex justify-between items-center text-gray-600 dark:text-gray-400">
                                <span>Total Sewa Kamar:</span>
                                <span id="summaryRoomCharge" class="font-semibold text-gray-900 dark:text-white">Rp 0</span>
                            </div>

                            <div class="flex justify-between items-center text-gray-600 dark:text-gray-400">
                                <span>Early Check-in Surcharge:</span>
                                <span id="summaryEarlySurcharge" class="font-medium text-brand-600 dark:text-brand-400">Rp 0</span>
                            </div>
                            <div id="summaryEarlyNotice" class="hidden p-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900/40 text-xs text-amber-800 dark:text-amber-300 leading-relaxed">
                                <div class="flex items-center gap-1.5 font-bold mb-0.5">
                                    <x-svg.time class="size-3.5 text-amber-600 dark:text-amber-400" />
                                    <span>Extra Charge Early Check-in</span>
                                </div>
                                Check-in sebelum pukul 08:00 dikenakan biaya tambahan 50% dari tarif dasar kamar (BR-RES-09).
                            </div>

                            <div class="flex justify-between items-center text-gray-600 dark:text-gray-400">
                                <span>Sewa Kendaraan:</span>
                                <span id="summaryVehiclePrice" class="font-medium text-gray-800 dark:text-white">Rp 0</span>
                            </div>

                            <div class="border-t border-dashed border-gray-200 dark:border-gray-700 pt-3 flex justify-between items-center text-base">
                                <span class="font-bold text-gray-800 dark:text-white">Total Estimasi:</span>
                                <span id="summaryGrandTotal" class="font-bold text-brand-600 dark:text-brand-400 text-lg">Rp 0</span>
                            </div>

                            <!-- Pagu Uang Makan Homestay Card (ADR 0002) -->
                            <div class="p-3.5 rounded-xl border border-brand-200 bg-brand-50/50 dark:border-brand-900/40 dark:bg-brand-950/20 text-xs mt-3">
                                <div class="flex items-center gap-1.5 font-bold text-brand-700 dark:text-brand-300 mb-1.5">
                                    <x-svg.box class="w-4 h-4 text-brand-600 dark:text-brand-400 shrink-0" />
                                    Pagu Jatah Makan Homestay
                                </div>
                                <div class="flex justify-between items-center text-gray-700 dark:text-gray-300">
                                    <span>Pagu Harian:</span>
                                    <span id="summaryMealAllowanceDaily" class="font-bold">Rp 0 / hari</span>
                                </div>
                                <div class="flex justify-between items-center text-gray-700 dark:text-gray-300 mt-1">
                                    <span>Total Pagu Menginap:</span>
                                    <span id="summaryMealAllowanceTotal" class="font-bold text-brand-600 dark:text-brand-400">Rp 0</span>
                                </div>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-2 border-t border-brand-100 dark:border-brand-900/30 pt-1.5 leading-relaxed">
                                    *Jatah makan dihitung per orang per hari. Pagu harian hangus jika tidak dipakai, dan kelebihan konsumsi makanan/minuman otomatis ditagihkan ke invoice saat check-out (ADR 0002).
                                </p>
                            </div>
                        </div>

                        <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-800">
                            <div id="formAvailabilityWarning" class="hidden mb-3 p-3 rounded-xl bg-red-50 border border-red-200 text-red-700 dark:bg-red-950/40 dark:border-red-900 dark:text-red-300 text-xs font-medium leading-relaxed">
                                ⚠ Terdapat kamar yang tidak tersedia pada jadwal yang dipilih atau dipilih ganda. Harap sesuaikan kamar atau rentang tanggal menginap.
                            </div>
                            <button type="submit" id="btnSubmitReservation"
                                class="w-full inline-flex items-center justify-center gap-2 py-3 px-4 font-semibold text-sm text-white bg-brand-500 hover:bg-brand-600 rounded-xl shadow-theme-xs transition">
                                <x-svg.check-circle class="w-4 h-4" />
                                Konfirmasi & Buat Reservasi
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- Quick Modal Tambah Tamu Baru -->
    <div id="newGuestModal" class="fixed inset-0 z-99999 hidden overflow-y-auto bg-gray-900/50 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
            <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                <h3 class="text-base font-semibold text-gray-800 dark:text-white">
                    Pendaftaran Tamu Cepat
                </h3>
                <button type="button" id="btnCloseGuestModal" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                    <x-svg.x class="w-5 h-5" />
                </button>
            </div>

            <form id="quickGuestForm" class="space-y-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Nomor HP / WhatsApp <span class="text-red-500">*</span></label>
                        <input type="text" name="phone" required placeholder="0812..." class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Email (Opsional)</label>
                        <input type="email" name="email" class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Tipe ID</label>
                        <x-ui.select name="identity_type" defaultValue="KTP">
                            <x-ui.select.trigger size="sm">
                                <x-ui.select.value />
                            </x-ui.select.trigger>
                            <x-ui.select.content>
                                <x-ui.select.item value="KTP">KTP</x-ui.select.item>
                                <x-ui.select.item value="SIM">SIM</x-ui.select.item>
                                <x-ui.select.item value="Passport">Passport</x-ui.select.item>
                            </x-ui.select.content>
                        </x-ui.select>
                    </div>
                    <div class="col-span-2">
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Nomor Identitas</label>
                        <input type="text" name="identity_number" placeholder="Nomor KTP/Paspor..." class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1">Alamat Domisili</label>
                    <textarea name="address" rows="2" class="w-full rounded-lg border border-gray-300 bg-white p-2.5 text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <button type="button" id="btnCancelGuestModal" class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800 rounded-lg">
                        Batal
                    </button>
                    <button type="submit" id="btnSaveGuest" class="px-4 py-2 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-lg">
                        Simpan & Pilih Tamu
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Script jQuery Interaktif Bersih Sesuai Pedoman Arsitektur -->
    <script type="module">
        $(function () {
            let roomRowCount = 1;

            // Mapping Master Kamar Homestay
            const roomsMap = {
                @foreach ($rooms as $r)
                    {{ $r->id }}: {
                        id: {{ $r->id }},
                        number: @json($r->room_number),
                        name: @json($r->room_number . ' - ' . $r->roomType->name),
                        typeName: @json($r->roomType->name),
                        price: {{ (int) $r->roomType->base_price }},
                        allowance: {{ (int) $r->roomType->meal_allowance }},
                        capacity: {{ (int) $r->roomType->max_occupants }}
                    },
                @endforeach
            };

            // Mapping Master Layanan Kendaraan Homestay
            const vehicleServicesMap = {};
            @foreach ($vehicleServices as $vs)
                vehicleServicesMap[{{ $vs->id }}] = {
                    id: {{ $vs->id }},
                    name: @json($vs->name),
                    price: {{ (int) $vs->price }},
                    stock: {{ (int) ($vs->stock ?? 1) }}
                };
            @endforeach

            // Cache data tamu dari Select2
            const guestCacheMap = {};

            function updateGuestCard(guest) {
                const $card = $('#selectedGuestCard');
                if (!guest || !guest.id) {
                    $card.addClass('hidden');
                    return;
                }

                $('#guestCardName').text(guest.name || '-');
                $('#guestCardPhone').text(guest.phone || '-');
                $('#guestCardEmail').text(guest.email || 'Tidak dicantumkan');
                
                const idType = guest.identity_type || 'ID';
                $('#guestCardIdType').text(`Identitas (${idType})`);
                $('#guestCardIdNumber').text(guest.identity_number || '-');

                // Avatar Initial
                const initial = (guest.name || 'T').trim().charAt(0).toUpperCase();
                $('#guestAvatarInitial').text(initial);

                $card.removeClass('hidden');
            }

            // 1. Inisialisasi Select2 AJAX Tamu
            const $guestSelect = $('#guestSelect');
            $guestSelect.select2({
                placeholder: 'Ketik nama, no HP, atau nomor identitas tamu...',
                allowClear: true,
                width: '100%',
                minimumInputLength: 0,
                ajax: {
                    url: '{{ route('guests.select2') }}',
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            q: params.term || '',
                            page: params.page || 1
                        };
                    },
                    processResults: function (data) {
                        if (data.results) {
                            data.results.forEach(g => {
                                guestCacheMap[g.id] = g;
                            });
                        }
                        return {
                            results: data.results || [],
                            pagination: {
                                more: !!(data.pagination && data.pagination.more)
                            }
                        };
                    },
                    cache: true
                },
                templateResult: function (item) {
                    if (item.loading) return item.text || 'Mencari tamu...';
                    if (!item.id) return item.text;
                    const name = item.name || item.text || '';
                    const phone = item.phone ? `📞 ${item.phone}` : '';
                    const idInfo = item.identity_number ? ` • ${(item.identity_type || 'ID')}: ${item.identity_number}` : '';
                    return `
                        <div class="py-1">
                            <div class="font-semibold text-gray-900 dark:text-white">${name}</div>
                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">${phone}${idInfo}</div>
                        </div>
                    `;
                },
                templateSelection: function (item) {
                    if (!item.id) return item.text;
                    return item.name ? `${item.name} (${item.phone})` : (item.text || item.id);
                },
                escapeMarkup: function (markup) {
                    return markup;
                }
            });

            // Saat tamu dipilih di Select2
            $guestSelect.on('select2:select change', function () {
                const guestId = $(this).val();
                if (!guestId) {
                    updateGuestCard(null);
                    return;
                }
                const selectedData = $guestSelect.select2('data')[0] || guestCacheMap[guestId];
                if (selectedData) {
                    guestCacheMap[guestId] = selectedData;
                    updateGuestCard(selectedData);
                }
            });

            // Tombol hapus pilihan tamu
            $('#btnClearSelectedGuest').on('click', function () {
                $guestSelect.val(null).trigger('change');
                updateGuestCard(null);
            });

            // 2. Inisialisasi Select2 Client-side Kamar & Kendaraan
            function initRoomSelect2($element) {
                $element.select2({
                    placeholder: '-- Cari / Pilih Kamar --',
                    width: '100%',
                    allowClear: true
                });
            }

            initRoomSelect2($('.select2-room'));

            let vehicleRowCount = 1;

            function initVehicleSelect2($element) {
                $element.select2({
                    placeholder: '-- Cari / Pilih Kendaraan Homestay --',
                    width: '100%',
                    allowClear: true
                });
            }

            initVehicleSelect2($('.select2-vehicle'));

            function updateVehicleRemoveButtons() {
                const totalRows = $('.vehicle-row').length;
                $('.btn-remove-vehicle').toggle(totalRows > 1);
            }

            // Tambah Baris Kendaraan Dinamis
            $('#btnAddVehicleRow').on('click', function () {
                const nextIndex = vehicleRowCount++;
                const templateHtml = $('#vehicleRowTemplate').html().replace(/__VINDEX__/g, nextIndex);
                const $newRow = $(templateHtml);
                $('#vehicleRowsContainer').append($newRow);
                initVehicleSelect2($newRow.find('.select2-vehicle'));
                updateVehicleRemoveButtons();
                calculateSummary();
            });

            // Delegated Event untuk Hapus Baris Kendaraan
            $('#vehicleRowsContainer').on('click', '.btn-remove-vehicle', function () {
                $(this).closest('.vehicle-row').remove();
                updateVehicleRemoveButtons();
                calculateSummary();
            });

            // 3. Quick Guest Modal Handling
            const $guestModal = $('#newGuestModal');
            $('#btnOpenNewGuestModal').on('click', function () {
                $guestModal.removeClass('hidden');
            });

            $('#btnCloseGuestModal, #btnCancelGuestModal').on('click', function () {
                $guestModal.addClass('hidden');
            });

            $('#quickGuestForm').on('submit', function (e) {
                e.preventDefault();
                const $btn = $('#btnSaveGuest');
                $btn.prop('disabled', true).text('Menyimpan...');

                $.ajax({
                    url: '{{ route('guests.quick-store', [], false) }}',
                    type: 'POST',
                    data: $(this).serialize(),
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (res) {
                        if (res.success && res.guest) {
                            guestCacheMap[res.guest.id] = res.guest;
                            const newOption = new Option(res.guest.text, res.guest.id, true, true);
                            $guestSelect.append(newOption).trigger('change');
                            updateGuestCard(res.guest);
                            $guestModal.addClass('hidden');
                            $('#quickGuestForm')[0].reset();
                        }
                    },
                    error: function (xhr) {
                        alert('Gagal menyimpan tamu. Periksa kembali inputan Anda.');
                    },
                    complete: function () {
                        $btn.prop('disabled', false).text('Simpan & Pilih Tamu');
                    }
                });
            });

            // 4. Tambah Baris Kamar Dinamis (Menggunakan Template Select2 Client-side)
            $('#btnAddRoomRow').on('click', function () {
                const nextIndex = roomRowCount++;
                const templateHtml = $('#roomRowTemplate').html().replace(/__INDEX__/g, nextIndex);
                const $newRow = $(templateHtml);
                $('#roomRowsContainer').append($newRow);
                initRoomSelect2($newRow.find('.select2-room'));
                updateRemoveButtons();
                calculateSummary();
            });

            // 5. Delegated Event untuk Hapus Baris Kamar
            $('#roomRowsContainer').on('click', '.btn-remove-room', function () {
                $(this).closest('.room-row').remove();
                updateRemoveButtons();
                calculateSummary();
                validateAllRoomsAvailability();
            });

            function updateRemoveButtons() {
                const totalRows = $('.room-row').length;
                $('.btn-remove-room').toggle(totalRows > 1);
            }

            // Fungsi Update Card Informasi Kamar
            function updateRoomCard($row) {
                const $select = $row.find('.room-select');
                const roomId = $select.val();
                const $card = $row.find('.room-info-card');
                const room = roomsMap[roomId];

                if (!roomId || !room) {
                    $card.addClass('hidden');
                    return;
                }

                $card.find('.room-card-number').text(`Kamar ${room.number}`);
                $card.find('.room-card-badge').text(room.typeName);
                $card.find('.room-card-price').html(`${formatRupiah(room.price)} <span class="text-xs font-normal text-gray-400">/ malam</span>`);
                $card.find('.room-card-capacity').text(`${room.capacity} Orang`);
                $card.find('.room-card-allowance').text(`${formatRupiah(room.allowance)} / org / hari`);

                $card.removeClass('hidden');
            }

            // 6. Kalkulasi Ringkasan Biaya Realtime
            function formatRupiah(num) {
                return 'Rp ' + (num || 0).toLocaleString('id-ID');
            }

            function calculateVehicleRental() {
                const isVehicleEnabled = $('#hasVehicleRentalToggle').is(':checked');
                if (!isVehicleEnabled) {
                    $('.vehicle-row').each(function () {
                        const $row = $(this);
                        $row.find('.vehicle-daily-rate').val(0);
                        $row.find('.vehicle-agreed-price').val(0);
                        $row.find('.vehicle-subtotal-display').text('Rp 0');
                        $row.find('.vehicle-stock-meta').text('Stok unit homestay: -');
                        $row.find('.vehicle-info-card').addClass('hidden');
                    });
                    return 0;
                }

                let totalVehiclePrice = 0;

                $('.vehicle-row').each(function () {
                    const $row = $(this);
                    const $select = $row.find('.vehicle-select');
                    const serviceId = $select.val();
                    const $selectedOpt = $select.find('option:selected');
                    const $card = $row.find('.vehicle-info-card');

                    const price = parseInt($selectedOpt.data('price')) || (vehicleServicesMap[serviceId] ? vehicleServicesMap[serviceId].price : 0);
                    const stock = parseInt($selectedOpt.data('stock')) || (vehicleServicesMap[serviceId] ? vehicleServicesMap[serviceId].stock : 1);
                    const name = $selectedOpt.data('name') || (vehicleServicesMap[serviceId] ? vehicleServicesMap[serviceId].name : '');

                    if (!serviceId) {
                        $row.find('.vehicle-daily-rate').val(0);
                        $row.find('.vehicle-agreed-price').val(0);
                        $row.find('.vehicle-subtotal-display').text('Rp 0');
                        $row.find('.vehicle-stock-meta').text('Stok unit homestay: -');
                        $card.addClass('hidden');
                        return;
                    }

                    $row.find('.vehicle-daily-rate').val(price);
                    $row.find('.vehicle-stock-meta').text(`Stok unit homestay: ${stock} unit tersedia`);
                    $row.find('.vehicle-qty').attr('max', stock);

                    const qty = parseInt($row.find('.vehicle-qty').val()) || 1;
                    const days = parseInt($row.find('.vehicle-days').val()) || 1;
                    const subtotal = price * qty * days;

                    $row.find('.vehicle-agreed-price').val(subtotal);
                    $row.find('.vehicle-subtotal-display').text(formatRupiah(subtotal));

                    // Update Card Kendaraan Terpilih
                    $card.find('.vehicle-card-name').text(name);
                    $card.find('.vehicle-card-stock').text(`Stok: ${stock} Unit`);
                    $card.find('.vehicle-card-calc').text(`${formatRupiah(price)}/hari × ${qty} unit × ${days} hari`);
                    $card.find('.vehicle-card-subtotal').text(formatRupiah(subtotal));
                    $card.removeClass('hidden');

                    totalVehiclePrice += subtotal;
                });

                return totalVehiclePrice;
            }

            // 7. Cek & Validasi Ketersediaan Kamar Interaktif
            function checkRoomAvailability($row) {
                const $select = $row.find('.room-select');
                const roomId = $select.val();
                const inVal = $row.find('.checkin-input').val();
                const outVal = $row.find('.checkout-input').val();
                const $statusDiv = $row.find('.room-availability-status');
                const $card = $row.find('.room-info-card');
                const rowIndex = $row.data('index');

                updateRoomCard($row);

                if (!roomId) {
                    $statusDiv.empty();
                    $row.data('available', true);
                    updateSubmitButtonState();
                    return;
                }

                if (!inVal || !outVal) {
                    $statusDiv.empty();
                    $card.find('.room-card-availability').text('Pilih jadwal menginap').removeClass('text-emerald-600 dark:text-emerald-400 text-red-600').addClass('text-amber-600 dark:text-amber-400');
                    $card.find('.room-card-status-icon').html('<span class="inline-block size-2.5 rounded-full bg-amber-500 ring-2 ring-amber-500/20"></span>');
                    $row.data('available', true);
                    updateSubmitButtonState();
                    return;
                }

                if (new Date(outVal) <= new Date(inVal)) {
                    $statusDiv.empty();
                    $card.find('.room-card-availability').text('Waktu check-out tidak valid').removeClass('text-emerald-600 dark:text-emerald-400 text-amber-600').addClass('text-red-600 dark:text-red-400');
                    $card.find('.room-card-status-icon').html('<span class="inline-block size-2.5 rounded-full bg-red-500 ring-2 ring-red-500/20"></span>');
                    $row.data('available', false);
                    updateSubmitButtonState();
                    return;
                }

                // 7a. Validasi bentrok antar baris kamar pada form yang sama
                let isDuplicateInForm = false;
                $('.room-row').each(function () {
                    const $otherRow = $(this);
                    if ($otherRow.data('index') === rowIndex) return;
                    const otherRoomId = $otherRow.find('.room-select').val();
                    if (otherRoomId && otherRoomId === roomId) {
                        const otherIn = $otherRow.find('.checkin-input').val();
                        const otherOut = $otherRow.find('.checkout-input').val();
                        if (otherIn && otherOut) {
                            if (new Date(inVal) < new Date(otherOut) && new Date(outVal) > new Date(otherIn)) {
                                isDuplicateInForm = true;
                                return false;
                            }
                        }
                    }
                });

                if (isDuplicateInForm) {
                    $statusDiv.empty();
                    $card.find('.room-card-availability').text('Bentrok dengan Baris Kamar Lain').removeClass('text-emerald-600 dark:text-emerald-400 text-red-600').addClass('text-amber-600 dark:text-amber-400');
                    $card.find('.room-card-status-icon').html('<span class="inline-block size-2.5 rounded-full bg-amber-500 ring-2 ring-amber-500/20"></span>');
                    $row.data('available', false);
                    updateSubmitButtonState();
                    return;
                }

                // 7b. Pengecekan server-side AJAX (Hanya tampilkan loading saat memeriksa)
                $statusDiv.html(`
                    <span class="inline-flex items-center gap-1.5 text-[11px] text-blue-600 dark:text-blue-400">
                        <span class="inline-block size-2.5 rounded-full border-2 border-current border-t-transparent animate-spin"></span>
                        Memeriksa ketersediaan kamar...
                    </span>
                `);
                $card.find('.room-card-availability').text('Memeriksa ketersediaan...').removeClass('text-emerald-600 text-red-600 text-amber-600').addClass('text-blue-600 dark:text-blue-400');
                $card.find('.room-card-status-icon').html('<span class="inline-block size-2.5 rounded-full bg-blue-500 animate-ping"></span>');

                $.ajax({
                    url: '{{ route('reservations.availability.check') }}',
                    data: {
                        room_id: roomId,
                        check_in_date: inVal,
                        check_out_date: outVal
                    },
                    success: function (res) {
                        // Setelah selesai cek, bersihkan teks di bawah select2 karena sudah ada pada card kamar
                        $statusDiv.empty();

                        if (res.is_available) {
                            $card.find('.room-card-availability').text('Siap Dipesan (Tersedia)').removeClass('text-red-600 dark:text-red-400 text-amber-600 text-blue-600').addClass('text-emerald-600 dark:text-emerald-400');
                            $card.find('.room-card-status-icon').html('<span class="inline-block size-2.5 rounded-full bg-emerald-500 ring-2 ring-emerald-500/20"></span>');
                            $row.data('available', true);
                        } else {
                            $card.find('.room-card-availability').text('Kamar Tidak Tersedia (Sudah Terisi)').removeClass('text-emerald-600 dark:text-emerald-400 text-amber-600 text-blue-600').addClass('text-red-600 dark:text-red-400');
                            $card.find('.room-card-status-icon').html('<span class="inline-block size-2.5 rounded-full bg-red-500 ring-2 ring-red-500/20"></span>');
                            $row.data('available', false);
                        }
                        updateSubmitButtonState();
                    },
                    error: function () {
                        $statusDiv.empty();
                        $row.data('available', true);
                        updateSubmitButtonState();
                    }
                });
            }

            function validateAllRoomsAvailability() {
                $('.room-row').each(function () {
                    checkRoomAvailability($(this));
                });
            }

            function updateSubmitButtonState() {
                let hasUnavailable = false;
                $('.room-row').each(function () {
                    if ($(this).data('available') === false) {
                        hasUnavailable = true;
                        return false;
                    }
                });

                const $btnSubmit = $('#btnSubmitReservation');
                const $warning = $('#formAvailabilityWarning');
                if (hasUnavailable) {
                    $btnSubmit.prop('disabled', true).addClass('opacity-50 cursor-not-allowed');
                    $warning.removeClass('hidden');
                } else {
                    $btnSubmit.prop('disabled', false).removeClass('opacity-50 cursor-not-allowed');
                    $warning.addClass('hidden');
                }
            }

            function calculateSummary() {
                let totalRooms = 0;
                let totalGuests = 0;
                let totalRoomCharge = 0;
                let totalEarlySurcharge = 0;
                let totalDailyMealAllowance = 0;
                let totalStayMealAllowance = 0;

                $('.room-row').each(function () {
                    totalRooms++;
                    const $row = $(this);
                    const $select = $row.find('.room-select');
                    const roomId = $select.val();
                    const $selectedOpt = $select.find('option:selected');

                    const basePrice = parseInt($selectedOpt.data('price')) || (roomsMap[roomId] ? roomsMap[roomId].price : 0);
                    const allowancePerPerson = parseInt($selectedOpt.data('allowance')) || (roomsMap[roomId] ? roomsMap[roomId].allowance : 0);
                    const maxCap = parseInt($selectedOpt.data('capacity')) || (roomsMap[roomId] ? roomsMap[roomId].capacity : 0);

                    const guests = parseInt($row.find('.guest-count-input').val()) || 1;
                    totalGuests += guests;

                    const roomDailyAllowance = allowancePerPerson * guests;
                    totalDailyMealAllowance += roomDailyAllowance;

                    const inVal = $row.find('.checkin-input').val();
                    const outVal = $row.find('.checkout-input').val();

                    if (inVal && outVal) {
                        const inDate = new Date(inVal);
                        const outDate = new Date(outVal);

                        // Evaluasi Early Check-in (< 08:00)
                        const inHours = inDate.getHours();
                        const isEarly = (inHours < 8);
                        const roomEarlySurcharge = (isEarly && basePrice > 0) ? Math.round(basePrice * 0.5) : 0;

                        if (isEarly && basePrice > 0) {
                            totalEarlySurcharge += roomEarlySurcharge;
                            $row.find('.room-card-early-alert').removeClass('hidden');
                            $row.find('.room-card-early-amount').text(`+${formatRupiah(roomEarlySurcharge)} (50%)`);
                        } else {
                            $row.find('.room-card-early-alert').addClass('hidden');
                        }

                        // Hitung jumlah malam (minimal 1)
                        const inDay = new Date(inDate.getFullYear(), inDate.getMonth(), inDate.getDate());
                        const outDay = new Date(outDate.getFullYear(), outDate.getMonth(), outDate.getDate());
                        let diffDays = Math.round((outDay - inDay) / (1000 * 60 * 60 * 24));
                        if (diffDays < 1) diffDays = 1;

                        totalRoomCharge += (basePrice * diffDays);
                        totalStayMealAllowance += (roomDailyAllowance * diffDays);
                    } else {
                        $row.find('.room-card-early-alert').addClass('hidden');
                    }
                });

                const vehiclePrice = calculateVehicleRental();
                const grandTotal = totalRoomCharge + totalEarlySurcharge + vehiclePrice;

                $('#summaryTotalRooms').text(totalRooms + ' Kamar');
                $('#summaryTotalGuests').text(totalGuests + ' Orang');
                $('#summaryRoomCharge').text(formatRupiah(totalRoomCharge));
                $('#summaryEarlySurcharge').text(formatRupiah(totalEarlySurcharge));
                if (totalEarlySurcharge > 0) {
                    $('#summaryEarlySurcharge').removeClass('text-brand-600 dark:text-brand-400').addClass('text-amber-600 dark:text-amber-400 font-bold');
                    $('#summaryEarlyNotice').removeClass('hidden');
                } else {
                    $('#summaryEarlySurcharge').removeClass('text-amber-600 dark:text-amber-400 font-bold').addClass('text-brand-600 dark:text-brand-400');
                    $('#summaryEarlyNotice').addClass('hidden');
                }
                $('#summaryVehiclePrice').text(formatRupiah(vehiclePrice));
                $('#summaryGrandTotal').text(formatRupiah(grandTotal));

                // Tampilkan Pagu Uang Makan
                $('#summaryMealAllowanceDaily').text(formatRupiah(totalDailyMealAllowance) + ' / hari');
                $('#summaryMealAllowanceTotal').text(formatRupiah(totalStayMealAllowance));
            }

            // Bind change events untuk alokasi kamar & validasi ketersediaan
            $('#roomRowsContainer').on('change', '.room-select', function () {
                const $row = $(this).closest('.room-row');
                checkRoomAvailability($row);
                calculateSummary();
            });

            $('#roomRowsContainer').on('change input', '.checkin-input, .checkout-input', function () {
                const $row = $(this).closest('.room-row');
                checkRoomAvailability($row);
                calculateSummary();
            });

            $('#roomRowsContainer').on('input change', '.guest-count-input', calculateSummary);
            
            // Bind change events untuk sewa kendaraan multi-unit
            $('#vehicleRowsContainer').on('change', '.vehicle-select', calculateSummary);
            $('#vehicleRowsContainer').on('input change', '.vehicle-qty, .vehicle-days', calculateSummary);

            // Handler toggle switch sewa kendaraan homestay
            $('#hasVehicleRentalToggle').on('change', function () {
                const isEnabled = $(this).is(':checked');
                if (!isEnabled) {
                    $('.vehicle-row').each(function () {
                        const $row = $(this);
                        $row.find('.vehicle-select').val(null).trigger('change');
                        $row.find('.vehicle-qty').val(1);
                        $row.find('.vehicle-days').val(1);
                        $row.find('.vehicle-agreed-price').val(0);
                        $row.find('.vehicle-daily-rate').val(0);
                        $row.find('.vehicle-subtotal-display').text('Rp 0');
                        $row.find('.vehicle-info-card').addClass('hidden');
                    });
                    $('#vehicleRentalSection').find(':input').prop('disabled', true);
                } else {
                    $('#vehicleRentalSection').find(':input').prop('disabled', false);
                    if ($('.vehicle-row').length === 0) {
                        $('#btnAddVehicleRow').trigger('click');
                    }
                }
                calculateSummary();
            });

            // Set state input sewa kendaraan saat halaman pertama kali dibuka
            if (!$('#hasVehicleRentalToggle').is(':checked')) {
                $('#vehicleRentalSection').find(':input').prop('disabled', true);
            }

            // Cegah form submit jika ada kamar tidak tersedia & pastikan disable sewa kendaraan jika switch mati
            $('#reservationForm').on('submit', function (e) {
                if (!$('#hasVehicleRentalToggle').is(':checked')) {
                    $('#vehicleRentalSection').find(':input').prop('disabled', true);
                }

                let hasUnavailable = false;
                $('.room-row').each(function () {
                    if ($(this).data('available') === false) {
                        hasUnavailable = true;
                        return false;
                    }
                });

                if (hasUnavailable) {
                    e.preventDefault();
                    if ($('#hasVehicleRentalToggle').is(':checked')) {
                        $('#vehicleRentalSection').find(':input').prop('disabled', false);
                    }
                    alert('Mohon periksa kembali pilihan kamar Anda. Terdapat kamar yang tidak tersedia pada rentang waktu yang dipilih.');
                }
            });

            // Initial calculation & initial availability check
            calculateSummary();
            validateAllRoomsAvailability();
        });
    </script>
@endsection

