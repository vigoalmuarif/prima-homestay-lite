@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6" x-data="{ showCancelModal: false, showCheckInModal: false, showCheckOutModal: false, showRescheduleModal: false, showServiceOrderModal: false, showQuickPaymentModal: false, showVehicleRentalModal: false }">
        <!-- Breadcrumb & Top Bar -->
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400 mb-1">
                    <a href="{{ route('reservations.index') }}" class="hover:text-brand-500">Reservasi</a>
                    <span>/</span>
                    <span class="text-gray-800 dark:text-white font-medium">{{ $reservation->reservation_number }}</span>
                </div>
                <div class="flex items-center gap-3">
                    <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                        Detail Reservasi #{{ $reservation->reservation_number }}
                    </h2>
                    <span
                        class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $reservation->status->badgeClass() }}">
                        {{ $reservation->status->label() }}
                    </span>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('reservations.index') }}"
                    class="inline-flex items-center px-3.5 py-2 text-xs font-medium text-gray-700 bg-white border border-gray-300 rounded-xl hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 transition">
                    ← Kembali
                </a>

                @if ($reservation->status->value === 'confirmed' || $reservation->status->value === 'pending')
                    <button type="button"
                        @click="showRescheduleModal = true; $nextTick(() => window.dispatchEvent(new CustomEvent('reschedule-modal-opened')))"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-400 rounded-xl transition">
                        <x-svg.calendar class="w-4 h-4" />
                        Reschedule Jadwal
                    </button>

                    <button type="button" @click="showCheckInModal = true"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-theme-xs transition">
                        <x-svg.check class="w-4 h-4" />
                        Check-in Tamu
                    </button>

                    <button type="button" @click="showCancelModal = true"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-red-600 bg-red-50 hover:bg-red-100 dark:bg-red-500/10 dark:text-red-400 rounded-xl transition">
                        <x-svg.x class="w-4 h-4" />
                        Batalkan Reservasi
                    </button>
                @elseif ($reservation->status->value === 'checked_in')
                    <button type="button" @click="showCheckOutModal = true"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl shadow-theme-xs transition">
                        <x-svg.check-circle class="w-4 h-4" />
                        Proses Check-out
                    </button>
                @endif
            </div>
        </div>

        <!-- Flash Message -->
        @if (session('success'))
            <div
                class="mb-6 p-4 rounded-xl border border-success-200 bg-success-50 text-success-800 dark:bg-success-500/10 dark:border-success-500/20 dark:text-success-400 flex items-center gap-3">
                <x-svg.check-circle class="w-5 h-5 text-success-600 shrink-0" />
                <span class="text-sm font-medium">{{ session('success') }}</span>
            </div>
        @endif

        @if (session('error'))
            <div
                class="mb-6 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400 flex items-center gap-3">
                <x-svg.alert class="w-5 h-5 text-red-600 shrink-0" />
                <span class="text-sm font-medium">{{ session('error') }}</span>
            </div>
        @endif

        @if (isset($errors) && $errors->any())
            <div
                class="mb-6 p-4 rounded-xl border border-red-200 bg-red-50 text-red-800 dark:bg-red-500/10 dark:border-red-500/20 dark:text-red-400">
                <div class="flex items-center gap-2 mb-1">
                    <x-svg.alert class="w-5 h-5 text-red-600 shrink-0" />
                    <span class="text-sm font-bold">Terjadi Kesalahan Validasi:</span>
                </div>
                <ul class="list-disc list-inside text-xs space-y-1 ml-6">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (session('info'))
            <div
                class="mb-6 p-4 rounded-xl border border-blue-200 bg-blue-50 text-blue-800 dark:bg-blue-500/10 dark:border-blue-500/20 dark:text-blue-400 flex items-center gap-3">
                <x-svg.info-circle class="w-5 h-5 text-blue-600 shrink-0" />
                <span class="text-sm font-medium">{{ session('info') }}</span>
            </div>
        @endif

        @if ($reservation->status->value === 'expired')
            <div
                class="mb-6 p-4 rounded-xl border border-amber-300 bg-amber-50 text-amber-900 dark:bg-amber-950/30 dark:border-amber-700/50 dark:text-amber-200 flex items-start gap-3">
                <x-svg.alert class="w-5 h-5 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
                <div>
                    <span class="text-sm font-bold">Reservasi Hangus (No-Show)</span>
                    <p class="text-xs text-amber-800 dark:text-amber-300 mt-1 leading-relaxed">
                        Reservasi ini otomatis dinyatakan hangus karena waktu saat ini telah melewati batas jadwal check-out
                        (<strong>{{ $reservation->check_out_date->format('d M Y, H:i') }} WIB</strong>) tanpa
                        kedatangan/check-in dari tamu. Alokasi kamar telah dibebaskan kembali ke kalender ketersediaan.
                    </p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Kolom Utama: Rincian Kamar & Kendaraan -->
            <div class="lg:col-span-8 space-y-6">

                <!-- Tabel Kamar yang Dipesan -->
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    <h3
                        class="text-base font-semibold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                        Kamar yang Dialokasikan ({{ $reservation->rooms->count() }} Kamar)
                    </h3>

                    <div class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach ($reservation->rooms as $alloc)
                            <div class="py-4 first:pt-0 last:pb-0">
                                <div class="flex flex-wrap items-start justify-between gap-3 mb-2">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-lg font-bold text-gray-900 dark:text-white">
                                                Kamar {{ $alloc->room->room_number }}
                                            </span>
                                            <span
                                                class="px-2 py-0.5 text-xs font-medium rounded-md bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                                {{ $alloc->room_type_name_snapshot }}
                                            </span>
                                            <span class="text-xs text-gray-500">
                                                (Lantai {{ $alloc->room->floor ?? '1' }})
                                            </span>
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 flex items-center gap-2">
                                            <span>Kapasitas: {{ $alloc->max_occupants_snapshot }} orang</span>
                                            <span>•</span>
                                            <span class="font-medium text-gray-800 dark:text-gray-200">Jumlah Tamu:
                                                {{ $alloc->guest_count }} orang</span>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="text-sm font-bold text-gray-900 dark:text-white">
                                            Rp {{ number_format($alloc->total_charge, 0, ',', '.') }}
                                        </div>
                                        <div class="text-xs text-gray-400">
                                            Rp {{ number_format($alloc->room_price_snapshot, 0, ',', '.') }} ×
                                            {{ $alloc->nights }} malam
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="bg-gray-50 dark:bg-gray-800/40 rounded-xl p-3 text-xs text-gray-600 dark:text-gray-300 grid grid-cols-1 md:grid-cols-3 gap-2">
                                    <div>
                                        <span class="text-gray-400 block text-[11px]">Waktu Check-in:</span>
                                        <span class="font-semibold">{{ $alloc->check_in_date->format('d M Y, H:i') }}
                                            WIB</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400 block text-[11px]">Waktu Check-out:</span>
                                        <span class="font-semibold">{{ $alloc->check_out_date->format('d M Y, H:i') }}
                                            WIB</span>
                                    </div>
                                    <div>
                                        <span class="text-gray-400 block text-[11px]">Jatah Makan Kamar:</span>
                                        <span class="font-semibold text-brand-600 dark:text-brand-400">
                                            Rp {{ number_format($alloc->daily_meal_allowance, 0, ',', '.') }} / hari
                                        </span>
                                    </div>
                                </div>

                                <!-- Status Operasional Fisik Kamar & Alur Pembersihan (Housekeeping) -->
                                <div
                                    class="mt-3 pt-3 border-t border-gray-100 dark:border-gray-800/80 flex flex-wrap items-center justify-between gap-2.5">
                                    <div class="flex items-center gap-2 text-xs">
                                        <span class="text-gray-400">Kondisi Kamar:</span>
                                        @php
                                            $roomOpStatus = $alloc->room->operational_status ?? 'clean';
                                            $badgeClass = match ($roomOpStatus) {
                                                'clean'
                                                    => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border-emerald-200/60 dark:border-emerald-800/60',
                                                'dirty'
                                                    => 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300 border-amber-200/60 dark:border-amber-800/60',
                                                'maintenance'
                                                    => 'bg-red-50 text-red-700 dark:bg-red-950/40 dark:text-red-300 border-red-200/60 dark:border-red-800/60',
                                                default => 'bg-gray-100 text-gray-700',
                                            };
                                            $labelOp = match ($roomOpStatus) {
                                                'clean' => '✓ Bersih & Siap Huni',
                                                'dirty' => '🧹 Perlu Dibersihkan (Dirty)',
                                                'maintenance' => '🔧 Perbaikan (Maintenance)',
                                                default => $roomOpStatus,
                                            };
                                        @endphp
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $badgeClass }}">
                                            {{ $labelOp }}
                                        </span>
                                    </div>

                                    @if ($alloc->room->operational_status === 'dirty')
                                        <form action="{{ route('master.rooms.update-status', $alloc->room) }}"
                                            method="POST" class="inline">
                                            @csrf
                                            <input type="hidden" name="operational_status" value="clean">
                                            <button type="submit"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/50 dark:text-emerald-300 dark:hover:bg-emerald-900/60 border border-emerald-300/80 dark:border-emerald-700 rounded-lg shadow-2xs transition">
                                                <x-svg.check class="size-3.5" />
                                                Tandai Kamar Selesai Dibersihkan (Set Bersih)
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                @if ($alloc->early_checkin_surcharge > 0)
                                    <div
                                        class="mt-2.5 flex items-center gap-2 p-2.5 rounded-lg bg-brand-50 text-brand-800 dark:bg-brand-500/10 dark:text-brand-300 text-xs">
                                        <x-svg.time class="w-4 h-4 shrink-0" />
                                        <span>Dikenakan <strong>Early Check-in Surcharge (50%)</strong>: Rp
                                            {{ number_format($alloc->early_checkin_surcharge, 0, ',', '.') }} (karena waktu
                                            check-in sebelum 08:00 WIB).</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Layanan & Fasilitas Tambahan (Terpadu: Sewa Kendaraan + Pesanan Layanan & Produk) -->
                @php
                    $rentals = $reservation->vehicleRentals->isNotEmpty()
                        ? $reservation->vehicleRentals
                        : ($reservation->vehicleRental
                            ? collect([$reservation->vehicleRental])
                            : collect());

                    $chargeToRoomRentals = $rentals->where('billing_type', '!=', 'paid_direct');
                    $paidDirectRentals = $rentals->where('billing_type', 'paid_direct');
                @endphp
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    <!-- Header Kartu Terpadu -->
                    <div
                        class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 dark:border-gray-800 pb-4 mb-5">
                        <div>
                            <h3 class="text-base font-semibold text-gray-800 dark:text-white flex items-center gap-2">
                                <x-svg.box class="w-5 h-5 text-brand-500" />
                                Layanan &amp; Fasilitas Tambahan
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                Rincian sewa kendaraan homestay serta pesanan produk &amp; layanan kamar selama masa
                                menginap.
                            </p>
                        </div>
                        @if (in_array($reservation->status->value, ['pending', 'confirmed', 'checked_in']))
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button"
                                    @click="showVehicleRentalModal = true; $nextTick(() => window.dispatchEvent(new CustomEvent('vehicle-modal-opened')))"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-blue-700 bg-blue-50 hover:bg-blue-100 border border-blue-200 dark:bg-blue-500/15 dark:text-blue-300 dark:border-blue-500/30 rounded-xl shadow-theme-xs transition">
                                    <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M8 7h8m-8 4h8m-8 4h8M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z" />
                                    </svg>
                                    Tambah Sewa Kendaraan
                                </button>
                                <button type="button"
                                    @click="showServiceOrderModal = true; $nextTick(() => window.dispatchEvent(new CustomEvent('service-modal-opened')))"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl shadow-theme-xs transition">
                                    <x-svg.plus class="w-4 h-4" />
                                    Tambah Pesanan Kamar
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="space-y-6">
                        @php
                            $chargeToRoomTrx = $reservation->serviceTransactions->where(
                                'billing_type',
                                'charge_to_room',
                            );
                            $paidDirectTrx = $reservation->serviceTransactions->where('billing_type', 'paid_direct');

                            $vehicleRentalsTotal = $chargeToRoomRentals
                                ->where('status', '!=', 'cancelled')
                                ->sum('agreed_price');
                            $chargeToRoomTotal = $chargeToRoomTrx->where('status', 'completed')->sum('total_amount');
                            $totalBilledToRoom = $vehicleRentalsTotal + $chargeToRoomTotal;

                            $paidDirectRentalsTotal = $paidDirectRentals
                                ->where('status', '!=', 'cancelled')
                                ->sum('agreed_price');
                            $paidDirectTrxTotal = $paidDirectTrx->where('status', 'completed')->sum('total_amount');
                            $totalPaidDirect = $paidDirectRentalsTotal + $paidDirectTrxTotal;
                        @endphp

                        <!-- ============================================================== -->
                        <!-- KELOMPOK 1: FASILITAS & LAYANAN DITAGIHKAN KE KAMAR (MASUK BILL) -->
                        <!-- ============================================================== -->
                        <div
                            class="rounded-2xl border border-blue-200 bg-blue-50/20 dark:border-blue-900/40 dark:bg-blue-950/10 p-4 sm:p-6 space-y-5">
                            <!-- Header Kelompok Ditagihkan -->
                            <div
                                class="flex flex-wrap items-center justify-between gap-3 border-b border-blue-100 dark:border-blue-900/30 pb-4">
                                <div class="flex items-start gap-3">
                                    <div
                                        class="p-2 rounded-xl bg-blue-100 text-blue-700 dark:bg-blue-500/20 dark:text-blue-300 shrink-0 mt-0.5">
                                        <x-svg.page class="w-5 h-5" />
                                    </div>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4
                                                class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-wider">
                                                Ditagihkan ke Kamar (Masuk Bill Check-out)
                                            </h4>
                                            <span
                                                class="px-2.5 py-0.5 text-[10px] font-bold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-500/25 dark:text-blue-300 border border-blue-200 dark:border-blue-500/30">
                                                {{ ($chargeToRoomRentals->isNotEmpty() ? $chargeToRoomRentals->count() : 0) + $chargeToRoomTrx->count() }}
                                                Item/Pesanan
                                            </span>
                                        </div>
                                        <p class="text-xs text-blue-700 dark:text-blue-300 mt-1 leading-relaxed">
                                            Sewa kendaraan serta pesanan layanan/produk yang otomatis diakumulasikan ke
                                            dalam bill pelunasan saat tamu check-out.
                                        </p>
                                    </div>
                                </div>
                                <div class="text-start sm:text-end">
                                    <span class="text-[11px] text-gray-500 dark:text-gray-400 block font-medium">Subtotal
                                        Masuk Bill:</span>
                                    <span class="text-base font-extrabold text-blue-700 dark:text-blue-400">
                                        Rp {{ number_format($totalBilledToRoom, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>

                            @if ($chargeToRoomRentals->isEmpty() && $chargeToRoomTrx->isEmpty())
                                <div
                                    class="py-6 text-center text-xs text-gray-400 italic bg-white/50 dark:bg-gray-900/40 rounded-xl border border-dashed border-blue-100 dark:border-blue-900/30">
                                    Tidak ada sewa kendaraan maupun pesanan layanan yang dibebankan ke kamar.
                                </div>
                            @else
                                <!-- 1A. Sub-blok: Sewa Kendaraan Homestay (Jika Ada) -->
                                @if ($chargeToRoomRentals->isNotEmpty())
                                    <div class="space-y-3">
                                        <div class="flex items-center justify-between pb-1">
                                            <h5
                                                class="text-xs font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider flex items-center gap-1.5">
                                                <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M8 7h8m-8 4h8m-8 4h8M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z" />
                                                </svg>
                                                Sewa Kendaraan Homestay ({{ $chargeToRoomRentals->count() }} Unit/Tipe)
                                            </h5>
                                            <span class="text-xs font-bold text-blue-700 dark:text-blue-400">
                                                Rp {{ number_format($vehicleRentalsTotal, 0, ',', '.') }}
                                            </span>
                                        </div>

                                        <div class="space-y-3">
                                            @foreach ($chargeToRoomRentals as $rental)
                                                <div
                                                    class="rounded-xl border border-blue-200/70 bg-white dark:border-blue-900/30 dark:bg-gray-900 p-4 shadow-xs">
                                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                                                        <div>
                                                            <div class="flex items-center gap-2 mb-1">
                                                                <span
                                                                    class="px-2 py-0.5 text-[10px] font-bold rounded-md bg-blue-100 text-blue-800 dark:bg-blue-500/20 dark:text-blue-300">
                                                                    SEWA KENDARAAN
                                                                </span>
                                                                <span class="font-bold text-gray-800 dark:text-white">
                                                                    {{ $rental->vehicle_name_snapshot ?? $rental->vehicle_description }}
                                                                </span>
                                                            </div>
                                                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                                                {{ $rental->quantity }} Unit • {{ $rental->rental_days }}
                                                                Hari Sewa
                                                                @if ($rental->daily_rate_snapshot > 0)
                                                                    (Rp
                                                                    {{ number_format($rental->daily_rate_snapshot, 0, ',', '.') }}
                                                                    / hari)
                                                                @endif
                                                            </div>
                                                            @if ($rental->notes)
                                                                <div class="text-xs text-gray-400 mt-1 italic">Catatan:
                                                                    {{ $rental->notes }}</div>
                                                            @endif
                                                        </div>
                                                        <div class="md:text-end">
                                                            <div class="flex flex-wrap md:justify-end items-center gap-2">
                                                                <span
                                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $rental->status === 'active' ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400' }}">
                                                                    {{ $rental->status === 'active' ? 'Aktif' : 'Dibatalkan' }}
                                                                </span>
                                                                <span
                                                                    class="font-bold text-blue-700 dark:text-blue-400 text-base">
                                                                    Rp
                                                                    {{ number_format($rental->agreed_price, 0, ',', '.') }}
                                                                </span>
                                                                @if ($rental->status === 'active' && in_array($reservation->status->value, ['pending', 'confirmed', 'checked_in']))
                                                                    <form
                                                                        action="{{ route('reservations.vehicle-rentals.cancel', [$reservation, $rental]) }}"
                                                                        method="POST" class="inline"
                                                                        onsubmit="return confirm('Batalkan pesanan sewa kendaraan {{ $rental->vehicle_name_snapshot }}? Stok kendaraan akan otomatis dikembalikan.');">
                                                                        @csrf
                                                                        <input type="hidden" name="cancellation_reason"
                                                                            value="Dibatalkan oleh staf via detail reservasi">
                                                                        <button type="submit"
                                                                            class="text-xs text-red-500 hover:text-red-700 dark:text-red-400 hover:underline">
                                                                            Batal
                                                                        </button>
                                                                    </form>
                                                                @endif
                                                            </div>
                                                            <div
                                                                class="text-[11px] text-blue-600 dark:text-blue-400 mt-0.5">
                                                                Ditagihkan ke invoice homestay (ADR 0004).
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div
                                                        class="mt-3 pt-2.5 border-t border-gray-100 dark:border-gray-800 flex items-center gap-3 text-xs text-gray-500">
                                                        <div>Mulai: <strong
                                                                class="text-gray-700 dark:text-gray-300">{{ $rental->rental_start_at?->format('d M Y, H:i') ?? '-' }}</strong>
                                                        </div>
                                                        <div>→</div>
                                                        <div>Selesai: <strong
                                                                class="text-gray-700 dark:text-gray-300">{{ $rental->rental_end_at?->format('d M Y, H:i') ?? '-' }}</strong>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <!-- 1B. Sub-blok: Pesanan Layanan & Produk Kamar (Charge to Room) -->
                                <div
                                    class="space-y-3 {{ $chargeToRoomRentals->isNotEmpty() ? 'pt-4 border-t border-blue-100 dark:border-blue-900/30' : '' }}">
                                    <div class="flex items-center justify-between pb-1">
                                        <h5
                                            class="text-xs font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider flex items-center gap-1.5">
                                            <x-svg.list class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                                            Pesanan Layanan &amp; Produk Kamar ({{ $chargeToRoomTrx->count() }})
                                        </h5>
                                        <span class="text-xs font-bold text-blue-700 dark:text-blue-400">
                                            Rp {{ number_format($chargeToRoomTotal, 0, ',', '.') }}
                                        </span>
                                    </div>

                                    @if ($chargeToRoomTrx->isEmpty())
                                        <div
                                            class="py-4 text-center text-xs text-gray-400 italic bg-white/40 dark:bg-gray-900/30 rounded-xl border border-dashed border-blue-100 dark:border-blue-900/20">
                                            Belum ada pesanan layanan atau produk yang dibebankan ke kamar.
                                        </div>
                                    @else
                                        <div class="space-y-3">
                                            @foreach ($chargeToRoomTrx as $trx)
                                                <div
                                                    class="rounded-xl border border-blue-200/70 bg-white dark:border-blue-900/30 dark:bg-gray-900 p-3.5 space-y-2.5 shadow-xs">
                                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                                        <div class="flex flex-wrap items-center gap-2">
                                                            <span class="font-bold text-xs text-gray-900 dark:text-white">
                                                                #{{ $trx->transaction_number }}
                                                            </span>
                                                            @if ($trx->room)
                                                                <span
                                                                    class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                                                    Kamar {{ $trx->room->room_number }}
                                                                </span>
                                                            @endif
                                                            <span class="text-[11px] text-gray-400">
                                                                {{ $trx->transaction_date->format('d M Y, H:i') }} WIB
                                                            </span>
                                                        </div>
                                                        <div class="flex items-center gap-2">
                                                            <span
                                                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $trx->status === 'completed' ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400' }}">
                                                                {{ $trx->status === 'completed' ? 'Selesai (Aktif)' : 'Dibatalkan' }}
                                                            </span>
                                                            <span
                                                                class="font-bold text-xs text-blue-700 dark:text-blue-400">
                                                                Rp {{ number_format($trx->total_amount, 0, ',', '.') }}
                                                            </span>
                                                            @if (
                                                                $trx->status === 'completed' &&
                                                                    ($reservation->status->value === 'checked_in' || $reservation->status->value === 'confirmed'))
                                                                <form
                                                                    action="{{ route('service-transactions.cancel', $trx) }}"
                                                                    method="POST" class="inline"
                                                                    onsubmit="return confirm('Batalkan transaksi pesanan #{{ $trx->transaction_number }}? Stok produk fisik akan otomatis dikembalikan.');">
                                                                    @csrf
                                                                    <input type="hidden" name="cancellation_reason"
                                                                        value="Dibatalkan oleh staf via detail reservasi">
                                                                    <button type="submit"
                                                                        class="text-xs text-red-500 hover:text-red-700 dark:text-red-400 hover:underline">
                                                                        Batal
                                                                    </button>
                                                                </form>
                                                            @endif
                                                        </div>
                                                    </div>

                                                    <!-- Rincian Item Pesanan -->
                                                    <div
                                                        class="bg-gray-50/70 dark:bg-gray-800/40 rounded-lg p-2.5 text-xs space-y-1.5 border border-gray-100 dark:border-gray-800">
                                                        @foreach ($trx->items as $item)
                                                            <div
                                                                class="flex justify-between items-center text-gray-700 dark:text-gray-300">
                                                                <div>
                                                                    <span
                                                                        class="font-medium text-gray-900 dark:text-white">{{ $item->service_name_snapshot }}</span>
                                                                    <span
                                                                        class="text-gray-400 text-[11px] ms-1">({{ $item->quantity }}
                                                                        x Rp
                                                                        {{ number_format($item->unit_price_snapshot, 0, ',', '.') }})</span>
                                                                    @if ($item->notes)
                                                                        <span
                                                                            class="text-[10px] text-gray-400 italic block">Ket:
                                                                            {{ $item->notes }}</span>
                                                                    @endif
                                                                </div>
                                                                <span
                                                                    class="font-semibold text-gray-800 dark:text-gray-200">
                                                                    Rp {{ number_format($item->line_total, 0, ',', '.') }}
                                                                </span>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    @if ($trx->notes)
                                                        <div class="text-[11px] text-gray-400 italic mt-0.5 ms-1">Catatan:
                                                            {{ $trx->notes }}</div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>

                        <!-- ============================================================== -->
                        <!-- KELOMPOK 2: LAYANAN BAYAR LANGSUNG DI KASIR (LUNAS) -->
                        <!-- ============================================================== -->
                        <div
                            class="rounded-2xl border border-emerald-200 bg-emerald-50/20 dark:border-emerald-900/40 dark:bg-emerald-950/10 p-4 sm:p-6 space-y-5">
                            <!-- Header Kelompok Bayar Langsung -->
                            <div
                                class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-100 dark:border-emerald-900/30 pb-4">
                                <div class="flex items-start gap-3">
                                    <div
                                        class="p-2 rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300 shrink-0 mt-0.5">
                                        <x-svg.check-circle class="w-5 h-5" />
                                    </div>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4
                                                class="text-sm font-bold text-gray-900 dark:text-white uppercase tracking-wider">
                                                Bayar Langsung di Kasir (Lunas)
                                            </h4>
                                            <span
                                                class="px-2.5 py-0.5 text-[10px] font-bold rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-500/25 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30">
                                                {{ ($paidDirectRentals->isNotEmpty() ? $paidDirectRentals->count() : 0) + $paidDirectTrx->count() }}
                                                Item/Pesanan
                                            </span>
                                        </div>
                                        <p class="text-xs text-emerald-700 dark:text-emerald-300 mt-1 leading-relaxed">
                                            Tamu telah membayar tunai saat pemesanan. Tidak ditagihkan lagi pada bill kamar
                                            check-out.
                                        </p>
                                    </div>
                                </div>
                                <div class="text-start sm:text-end">
                                    <span class="text-[11px] text-gray-500 dark:text-gray-400 block font-medium">Total
                                        Lunas Kasir:</span>
                                    <span class="text-base font-extrabold text-emerald-700 dark:text-emerald-400">
                                        Rp {{ number_format($totalPaidDirect, 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>

                            @if ($paidDirectRentals->isEmpty() && $paidDirectTrx->isEmpty())
                                <div
                                    class="py-6 text-center text-xs text-gray-400 italic bg-white/50 dark:bg-gray-900/40 rounded-xl border border-dashed border-emerald-100 dark:border-emerald-900/30">
                                    Tidak ada sewa kendaraan maupun pesanan layanan yang dibayar langsung di kasir.
                                </div>
                            @else
                                <!-- 2A. Sub-blok: Sewa Kendaraan Homestay (Bayar Kasir Langsung) -->
                                @if ($paidDirectRentals->isNotEmpty())
                                    <div class="space-y-3">
                                        <div class="flex items-center justify-between pb-1">
                                            <h5
                                                class="text-xs font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider flex items-center gap-1.5">
                                                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M8 7h8m-8 4h8m-8 4h8M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z" />
                                                </svg>
                                                Sewa Kendaraan (Lunas Kasir) ({{ $paidDirectRentals->count() }} Unit/Tipe)
                                            </h5>
                                            <span class="text-xs font-bold text-emerald-700 dark:text-emerald-400">
                                                Rp {{ number_format($paidDirectRentalsTotal, 0, ',', '.') }}
                                            </span>
                                        </div>

                                        <div class="space-y-3">
                                            @foreach ($paidDirectRentals as $rental)
                                                <div
                                                    class="rounded-xl border border-emerald-200/70 bg-white dark:border-emerald-900/30 dark:bg-gray-900 p-4 shadow-xs">
                                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                                                        <div>
                                                            <div class="flex items-center gap-2 mb-1">
                                                                <span
                                                                    class="px-2 py-0.5 text-[10px] font-bold rounded-md bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300">
                                                                    SEWA KENDARAAN (LUNAS)
                                                                </span>
                                                                <span class="font-bold text-gray-800 dark:text-white">
                                                                    {{ $rental->vehicle_name_snapshot ?? $rental->vehicle_description }}
                                                                </span>
                                                            </div>
                                                            <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                                                {{ $rental->quantity }} Unit • {{ $rental->rental_days }}
                                                                Hari Sewa
                                                                @if ($rental->daily_rate_snapshot > 0)
                                                                    (Rp
                                                                    {{ number_format($rental->daily_rate_snapshot, 0, ',', '.') }}
                                                                    / hari)
                                                                @endif
                                                            </div>
                                                            @if ($rental->notes)
                                                                <div class="text-xs text-gray-400 mt-1 italic">Catatan:
                                                                    {{ $rental->notes }}</div>
                                                            @endif
                                                        </div>
                                                        <div class="md:text-end">
                                                            <div class="flex flex-wrap md:justify-end items-center gap-2">
                                                                <span
                                                                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $rental->status === 'active' ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400' }}">
                                                                    {{ $rental->status === 'active' ? 'Lunas Kasir' : 'Dibatalkan' }}
                                                                </span>
                                                                <span
                                                                    class="font-bold text-emerald-700 dark:text-emerald-400 text-base">
                                                                    Rp
                                                                    {{ number_format($rental->agreed_price, 0, ',', '.') }}
                                                                </span>
                                                                @if ($rental->status === 'active' && in_array($reservation->status->value, ['pending', 'confirmed', 'checked_in']))
                                                                    <form
                                                                        action="{{ route('reservations.vehicle-rentals.cancel', [$reservation, $rental]) }}"
                                                                        method="POST" class="inline"
                                                                        onsubmit="return confirm('Batalkan pesanan sewa kendaraan {{ $rental->vehicle_name_snapshot }}? Stok kendaraan akan otomatis dikembalikan.');">
                                                                        @csrf
                                                                        <input type="hidden" name="cancellation_reason"
                                                                            value="Dibatalkan oleh staf via detail reservasi">
                                                                        <button type="submit"
                                                                            class="text-xs text-red-500 hover:text-red-700 dark:text-red-400 hover:underline">
                                                                            Batal
                                                                        </button>
                                                                    </form>
                                                                @endif
                                                            </div>
                                                            <div
                                                                class="text-[11px] text-emerald-600 dark:text-emerald-400 mt-0.5">
                                                                Dibayar tunai langsung di kasir (tidak masuk tagihan kamar).
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div
                                                        class="mt-3 pt-2.5 border-t border-gray-100 dark:border-gray-800 flex items-center gap-3 text-xs text-gray-500">
                                                        <div>Mulai: <strong
                                                                class="text-gray-700 dark:text-gray-300">{{ $rental->rental_start_at?->format('d M Y, H:i') ?? '-' }}</strong>
                                                        </div>
                                                        <div>→</div>
                                                        <div>Selesai: <strong
                                                                class="text-gray-700 dark:text-gray-300">{{ $rental->rental_end_at?->format('d M Y, H:i') ?? '-' }}</strong>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                <!-- 2B. Sub-blok: Pesanan Layanan & Produk Kamar (Lunas Kasir) -->
                                <div
                                    class="space-y-3 {{ $paidDirectRentals->isNotEmpty() ? 'pt-4 border-t border-emerald-100 dark:border-emerald-900/30' : '' }}">
                                    @if ($paidDirectRentals->isNotEmpty() && $paidDirectTrx->isNotEmpty())
                                        <div class="flex items-center justify-between pb-1">
                                            <h5
                                                class="text-xs font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider flex items-center gap-1.5">
                                                <x-svg.list class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                                                Pesanan Layanan &amp; Produk Kamar ({{ $paidDirectTrx->count() }})
                                            </h5>
                                            <span class="text-xs font-bold text-emerald-700 dark:text-emerald-400">
                                                Rp {{ number_format($paidDirectTrxTotal, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    @endif

                                    <div class="space-y-3">
                                        @foreach ($paidDirectTrx as $trx)
                                            <div
                                                class="rounded-xl border border-emerald-200/70 bg-white dark:border-emerald-900/30 dark:bg-gray-900 p-3.5 space-y-2.5 shadow-xs">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="font-bold text-xs text-gray-900 dark:text-white">
                                                            #{{ $trx->transaction_number }}
                                                        </span>
                                                        @if ($trx->room)
                                                            <span
                                                                class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                                                Kamar {{ $trx->room->room_number }}
                                                            </span>
                                                        @endif
                                                        <span class="text-[11px] text-gray-400">
                                                            {{ $trx->transaction_date->format('d M Y, H:i') }} WIB
                                                        </span>
                                                    </div>
                                                    <div class="flex items-center gap-2">
                                                        <span
                                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold {{ $trx->status === 'completed' ? 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-400' : 'bg-red-50 text-red-600 dark:bg-red-500/15 dark:text-red-400' }}">
                                                            {{ $trx->status === 'completed' ? 'Selesai (Aktif)' : 'Dibatalkan' }}
                                                        </span>
                                                        <span
                                                            class="font-bold text-xs text-emerald-700 dark:text-emerald-400">
                                                            Rp {{ number_format($trx->total_amount, 0, ',', '.') }}
                                                        </span>
                                                        @if (
                                                            $trx->status === 'completed' &&
                                                                ($reservation->status->value === 'checked_in' || $reservation->status->value === 'confirmed'))
                                                            <form
                                                                action="{{ route('service-transactions.cancel', $trx) }}"
                                                                method="POST" class="inline"
                                                                onsubmit="return confirm('Batalkan transaksi pesanan #{{ $trx->transaction_number }}? Stok produk fisik akan otomatis dikembalikan.');">
                                                                @csrf
                                                                <input type="hidden" name="cancellation_reason"
                                                                    value="Dibatalkan oleh staf via detail reservasi">
                                                                <button type="submit"
                                                                    class="text-xs text-red-500 hover:text-red-700 dark:text-red-400 hover:underline">
                                                                    Batal
                                                                </button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </div>

                                                <!-- Rincian Item Pesanan -->
                                                <div
                                                    class="bg-gray-50/70 dark:bg-gray-800/40 rounded-lg p-2.5 text-xs space-y-1.5 border border-gray-100 dark:border-gray-800">
                                                    @foreach ($trx->items as $item)
                                                        <div
                                                            class="flex justify-between items-center text-gray-700 dark:text-gray-300">
                                                            <div>
                                                                <span
                                                                    class="font-medium text-gray-900 dark:text-white">{{ $item->service_name_snapshot }}</span>
                                                                <span
                                                                    class="text-gray-400 text-[11px] ms-1">({{ $item->quantity }}
                                                                    x Rp
                                                                    {{ number_format($item->unit_price_snapshot, 0, ',', '.') }})</span>
                                                                @if ($item->notes)
                                                                    <span
                                                                        class="text-[10px] text-gray-400 italic block">Ket:
                                                                        {{ $item->notes }}</span>
                                                                @endif
                                                            </div>
                                                            <span class="font-semibold text-gray-800 dark:text-gray-200">
                                                                Rp {{ number_format($item->line_total, 0, ',', '.') }}
                                                            </span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                                @if ($trx->notes)
                                                    <div class="text-[11px] text-gray-400 italic mt-0.5 ms-1">Catatan:
                                                        {{ $trx->notes }}</div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Samping: Info Tamu, Biaya & Timeline Audit -->
            <div class="lg:col-span-4 space-y-6">

                <!-- Kartu Tamu Utama -->
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    <h3
                        class="text-sm font-semibold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3 mb-3 flex items-center gap-2">
                        <x-svg.user class="w-4 h-4 text-gray-400" />
                        Data Tamu Pemesan
                    </h3>

                    <div class="space-y-2.5 text-xs">
                        <div>
                            <span class="text-gray-400 block">Nama Lengkap:</span>
                            <span
                                class="text-sm font-bold text-gray-900 dark:text-white">{{ $reservation->primaryGuest->name }}</span>
                        </div>
                        <div>
                            <span class="text-gray-400 block">Nomor Telepon:</span>
                            <span
                                class="font-medium text-gray-800 dark:text-gray-200">{{ $reservation->primaryGuest->phone }}</span>
                        </div>
                        @if ($reservation->primaryGuest->email)
                            <div>
                                <span class="text-gray-400 block">Email:</span>
                                <span
                                    class="font-medium text-gray-800 dark:text-gray-200">{{ $reservation->primaryGuest->email }}</span>
                            </div>
                        @endif
                        @if ($reservation->primaryGuest->identity_number)
                            <div>
                                <span class="text-gray-400 block">Identitas
                                    ({{ $reservation->primaryGuest->identity_type }}):</span>
                                <span
                                    class="font-medium text-gray-800 dark:text-gray-200">{{ $reservation->primaryGuest->identity_number }}</span>
                            </div>
                        @endif
                        @if ($reservation->primaryGuest->address)
                            <div>
                                <span class="text-gray-400 block">Alamat:</span>
                                <span
                                    class="text-gray-600 dark:text-gray-300">{{ $reservation->primaryGuest->address }}</span>
                            </div>
                        @endif
                        @if ($reservation->notes)
                            <div class="pt-2 border-t border-gray-100 dark:border-gray-800">
                                <span class="text-gray-400 block">Catatan Reservasi:</span>
                                <p class="text-gray-700 dark:text-gray-300 italic mt-0.5">{{ $reservation->notes }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Kartu Ringkasan Finansial Tagihan -->
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    <h3
                        class="text-sm font-semibold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3 mb-3">
                        Ringkasan Keuangan
                    </h3>

                    <div class="space-y-2 text-xs">
                        @php
                            $roomBaseSum = $reservation->rooms->sum(fn($r) => $r->room_price_snapshot * $r->nights);
                            $earlySurchargeSum = $reservation->rooms->sum('early_checkin_surcharge');
                            $vehicleChargeToRoomSum = $chargeToRoomRentals
                                ->where('status', '!=', 'cancelled')
                                ->sum('agreed_price');
                            $vehiclePaidDirectSum = $paidDirectRentals
                                ->where('status', '!=', 'cancelled')
                                ->sum('agreed_price');
                            $servicesChargeToRoomSum = $reservation->serviceTransactions
                                ->where('status', 'completed')
                                ->where('billing_type', 'charge_to_room')
                                ->sum('total_amount');
                            $servicesPaidDirectSum = $paidDirectRentalsTotal + $paidDirectTrxTotal;
                            $grandTotalBillEst =
                                $roomBaseSum + $earlySurchargeSum + $vehicleChargeToRoomSum + $servicesChargeToRoomSum;
                        @endphp

                        <div class="flex justify-between text-gray-600 dark:text-gray-400">
                            <span>Sewa Kamar ({{ $reservation->total_nights }} malam):</span>
                            <span class="font-medium text-gray-900 dark:text-white">Rp
                                {{ number_format($roomBaseSum, 0, ',', '.') }}</span>
                        </div>

                        @if ($earlySurchargeSum > 0)
                            <div class="flex justify-between text-brand-600 dark:text-brand-400">
                                <span>Early Check-in Surcharge (50%):</span>
                                <span class="font-medium">Rp {{ number_format($earlySurchargeSum, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        @if ($vehicleChargeToRoomSum > 0)
                            <div class="flex justify-between text-gray-600 dark:text-gray-400">
                                <span>Sewa Kendaraan (Masuk Bill):</span>
                                <span class="font-medium text-gray-900 dark:text-white">Rp
                                    {{ number_format($vehicleChargeToRoomSum, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        @if ($servicesChargeToRoomSum > 0)
                            <div class="flex justify-between text-blue-600 dark:text-blue-400">
                                <span>Layanan &amp; Produk Kamar: <span class="text-[10px] font-semibold">(Beban
                                        Kamar)</span></span>
                                <span class="font-medium">Rp
                                    {{ number_format($servicesChargeToRoomSum, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        @if ($servicesPaidDirectSum > 0)
                            <div
                                class="flex justify-between text-emerald-600 dark:text-emerald-400 text-[11px] pt-1 border-t border-dashed border-gray-100 dark:border-gray-800">
                                <span>Layanan &amp; Produk: <span class="text-[10px] font-semibold">(Bayar Kasir /
                                        Lunas)</span></span>
                                <span class="font-medium">Rp
                                    {{ number_format($servicesPaidDirectSum, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        <div
                            class="border-t border-gray-100 dark:border-gray-800 pt-2.5 flex justify-between items-center text-sm">
                            <span class="font-bold text-gray-800 dark:text-white">Total Tagihan Bill Kamar:</span>
                            <span class="font-bold text-brand-600 dark:text-brand-400 text-base">
                                Rp {{ number_format($grandTotalBillEst, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Kartu Bill & Pembayaran -->
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    @php
                        $activeInv = $reservation->activeInvoice;
                        $hasVoidHistory = $reservation->invoices
                            ->where('status', \App\Enums\InvoiceStatus::VOID)
                            ->isNotEmpty();
                        $voidInv = $hasVoidHistory
                            ? $reservation->invoices->firstWhere('status', \App\Enums\InvoiceStatus::VOID)
                            : null;
                    @endphp
                    <h3
                        class="text-sm font-semibold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3 mb-3 flex items-center justify-between">
                        <span class="flex items-center gap-2">
                            <x-svg.page class="w-4 h-4 text-gray-400" />
                            Bill &amp; Pembayaran
                        </span>
                        @if ($activeInv)
                            <span
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $activeInv->status->badgeClass() }}">
                                {{ $activeInv->status->label() }}
                            </span>
                        @elseif ($hasVoidHistory)
                            <span
                                class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300">
                                Bill Dibatalkan
                            </span>
                        @endif
                    </h3>

                    @if ($activeInv)
                        <div class="space-y-2.5 text-xs">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-400">No. Bill:</span>
                                <a href="{{ route('invoices.show', $activeInv) }}"
                                    class="font-bold text-brand-600 dark:text-brand-400 hover:underline">
                                    {{ $activeInv->invoice_number }}
                                </a>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-400">Total Bill:</span>
                                <span class="font-bold text-gray-900 dark:text-white">
                                    Rp {{ number_format($activeInv->grand_total, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="flex justify-between items-center text-emerald-600 dark:text-emerald-400">
                                <span>Sudah Dibayar:</span>
                                <span class="font-bold">
                                    Rp {{ number_format($activeInv->paid_amount, 0, ',', '.') }}
                                </span>
                            </div>
                            <div
                                class="border-t border-gray-100 dark:border-gray-800 pt-2 flex justify-between items-center">
                                <span class="font-bold text-gray-800 dark:text-white">Sisa Tagihan:</span>
                                <span
                                    class="font-extrabold {{ $activeInv->outstanding_balance > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                    Rp {{ number_format($activeInv->outstanding_balance, 0, ',', '.') }}
                                </span>
                            </div>

                            <div class="pt-3 grid grid-cols-2 gap-2">
                                <a href="{{ route('invoices.show', $activeInv) }}"
                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl shadow-theme-xs transition text-center">
                                    <x-svg.eye class="w-3.5 h-3.5" />
                                    Buka Bill
                                </a>
                                {{-- <a href="{{ route('invoices.print', $activeInv) }}" target="_blank"
                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 rounded-xl transition text-center"
                                    title="Cetak Struk Thermal (80mm)">
                                    <x-svg.page class="w-3.5 h-3.5" />
                                    Struk (80mm)
                                </a> --}}
                            </div>
                        </div>
                    @else
                        <div class="text-center py-3">
                            @if ($hasVoidHistory && $voidInv)
                                <div
                                    class="mb-3 p-2.5 rounded-lg bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-900/40 text-[11px] text-red-700 dark:text-red-300 text-start space-y-1">
                                    <p class="font-semibold">Bill sebelumnya (#{{ $voidInv->invoice_number }}) telah
                                        dibatalkan (void).</p>
                                    <p class="text-[10px] text-gray-500 dark:text-gray-400">Alasan:
                                        {{ $voidInv->void_reason ?? '-' }}</p>
                                    <a href="{{ route('invoices.show', $voidInv) }}"
                                        class="underline text-red-600 dark:text-red-400 font-medium inline-block">
                                        Lihat riwayat bill void →
                                    </a>
                                </div>
                            @else
                                <p class="text-xs text-gray-400 mb-3">Bill belum diterbitkan untuk reservasi ini.</p>
                            @endif
                            <form action="{{ route('invoices.generate', $reservation) }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-xl shadow-theme-xs transition">
                                    <x-svg.plus class="w-4 h-4" />
                                    {{ $hasVoidHistory ? 'Terbitkan Bill Baru Pengganti' : 'Terbitkan Bill Tagihan' }}
                                </button>
                            </form>
                        </div>
                    @endif
                </div>

                <!-- Jejak Audit & Timeline -->
                <div
                    class="rounded-2xl border border-gray-200 bg-white p-5 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
                    <h3
                        class="text-sm font-semibold text-gray-800 dark:text-white border-b border-gray-100 dark:border-gray-800 pb-3 mb-3 flex items-center gap-2">
                        <x-svg.time class="w-4 h-4 text-gray-400" />
                        Riwayat & Jejak Audit
                    </h3>

                    <div class="space-y-3 text-xs">
                        <div class="border-l-2 border-brand-500 ps-3">
                            <div class="font-medium text-gray-800 dark:text-gray-200">Dibuat</div>
                            <div class="text-gray-400 text-[11px]">{{ $reservation->created_at->format('d M Y, H:i') }}
                                WIB</div>
                            @if ($reservation->creator)
                                <div class="text-gray-500 text-[11px]">Oleh: {{ $reservation->creator->name }}</div>
                            @endif
                        </div>

                        @if ($reservation->checked_in_at)
                            <div class="border-l-2 border-success-500 ps-3">
                                <div class="font-medium text-success-700 dark:text-success-400">Check-in Aktual</div>
                                <div class="text-gray-400 text-[11px]">
                                    {{ $reservation->checked_in_at->format('d M Y, H:i') }} WIB</div>
                                @if ($reservation->checkedInBy)
                                    <div class="text-gray-500 text-[11px]">Oleh: {{ $reservation->checkedInBy->name }}
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if ($reservation->checked_out_at)
                            <div class="border-l-2 border-gray-400 ps-3">
                                <div class="font-medium text-gray-700 dark:text-gray-300">Check-out Aktual</div>
                                <div class="text-gray-400 text-[11px]">
                                    {{ $reservation->checked_out_at->format('d M Y, H:i') }} WIB</div>
                                @if ($reservation->checkedOutBy)
                                    <div class="text-gray-500 text-[11px]">Oleh: {{ $reservation->checkedOutBy->name }}
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if ($reservation->cancelled_at)
                            <div class="border-l-2 border-red-500 ps-3">
                                <div class="font-medium text-red-600 dark:text-red-400">Dibatalkan</div>
                                <div class="text-gray-400 text-[11px]">
                                    {{ $reservation->cancelled_at->format('d M Y, H:i') }} WIB</div>
                                <div class="text-gray-600 dark:text-gray-300 text-[11px] mt-0.5">Alasan:
                                    "{{ $reservation->cancellation_reason }}"</div>
                            </div>
                        @endif

                        @if ($reservation->expired_at)
                            <div class="border-l-2 border-amber-500 ps-3">
                                <div class="font-medium text-amber-600 dark:text-amber-400">Hangus (No-Show)</div>
                                <div class="text-gray-400 text-[11px]">
                                    {{ $reservation->expired_at->format('d M Y, H:i') }} WIB</div>
                                <div class="text-gray-600 dark:text-gray-300 text-[11px] mt-0.5">Otomatis oleh sistem
                                    (melewati batas akhir waktu menginap).</div>
                            </div>
                        @endif

                        @if ($reservation->rescheduleLogs->isNotEmpty())
                            @foreach ($reservation->rescheduleLogs as $log)
                                <div class="border-l-2 border-indigo-500 ps-3">
                                    <div class="font-medium text-indigo-600 dark:text-indigo-400">Reschedule Jadwal</div>
                                    <div class="text-gray-400 text-[11px]">{{ $log->created_at->format('d M Y, H:i') }}
                                        WIB</div>
                                    <div class="text-gray-700 dark:text-gray-300 text-[11px] mt-0.5">
                                        {{ $log->old_check_in_date->format('d/m/Y') }} →
                                        <strong>{{ $log->new_check_in_date->format('d/m/Y') }}</strong>
                                    </div>
                                    <div class="text-gray-500 text-[11px] italic">"{{ $log->reason }}"</div>
                                    @if ($log->creator)
                                        <div class="text-gray-400 text-[10px]">Oleh: {{ $log->creator->name }}</div>
                                    @endif
                                </div>
                            @endforeach
                        @endif
                    </div>
                </div>

            </div>
        </div>

        <!-- Modal Konfirmasi Check-in -->
        <div x-show="showCheckInModal" x-cloak
            class="fixed inset-0 z-99999 overflow-y-auto bg-gray-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800"
                @click.away="showCheckInModal = false">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div
                            class="p-2 rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400">
                            <x-svg.check-circle class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Konfirmasi Check-in Tamu
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Reservasi
                                #{{ $reservation->reservation_number }}</p>
                        </div>
                    </div>
                    <button type="button" @click="showCheckInModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <div class="space-y-3.5 text-xs">
                    <div
                        class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Nama Tamu Utama:</span>
                            <span
                                class="font-bold text-gray-900 dark:text-white">{{ $reservation->primaryGuest->name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Nomor Kontak:</span>
                            <span
                                class="font-medium text-gray-800 dark:text-gray-200">{{ $reservation->primaryGuest->phone }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Kamar Dialokasikan:</span>
                            <span class="font-bold text-brand-600 dark:text-brand-400">
                                @foreach ($reservation->rooms as $r)
                                    Kamar {{ $r->room->room_number }} ({{ $r->room_type_name_snapshot }})@if (!$loop->last)
                                        ,
                                    @endif
                                @endforeach
                            </span>
                        </div>
                    </div>

                    @php
                        $now = now()->timezone('Asia/Jakarta');
                        $nowHour = (int) $now->format('H');
                        $firstRoom = $reservation->rooms->first();
                        $scheduledCheckInDate = $firstRoom
                            ? $firstRoom->check_in_date->toDateString()
                            : $reservation->check_in_date->toDateString();
                        $isCheckInDayOrEarlier = $now->toDateString() <= $scheduledCheckInDate;
                        $isEarlyNow = $isCheckInDayOrEarlier && $nowHour < 8;
                        $isLateArrivalDay = $now->toDateString() > $scheduledCheckInDate;
                    @endphp

                    @if ($isEarlyNow)
                        <div
                            class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-900/40 text-amber-900 dark:text-amber-200 leading-relaxed">
                            <div class="flex items-start gap-2.5">
                                <x-svg.time class="size-4 text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
                                <div>
                                    <div class="font-bold text-amber-800 dark:text-amber-300">Pemberitahuan Early Check-in
                                        (&lt; 08:00 WIB)</div>
                                    <div class="text-[11px] text-amber-700 dark:text-amber-400 mt-1">
                                        Waktu proses saat ini adalah hari pertama menginap pukul
                                        {{ $now->format('H:i') }} WIB. Berdasarkan regulasi homestay (BR-RES-09), sistem
                                        mengenakan <strong>Early Check-in Surcharge sebesar 50% tarif kamar</strong>.
                                    </div>
                                </div>
                            </div>
                        </div>
                    @elseif ($isLateArrivalDay)
                        <div
                            class="p-3.5 rounded-xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-900/40 text-blue-800 dark:text-blue-300 flex items-center gap-2.5">
                            <x-svg.info-circle class="size-4 text-blue-600 dark:text-blue-400 shrink-0" />
                            <span>Check-in dilakukan pada hari berjalan reservasi (tanggal {{ $now->format('d/m/Y') }}).
                                Bebas surcharge karena malam sebelumnya sudah termasuk masa sewa terpesan.</span>
                        </div>
                    @else
                        <div
                            class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-900/40 text-emerald-800 dark:text-emerald-300 flex items-center gap-2.5">
                            <x-svg.check-circle class="size-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
                            <span>Check-in dilakukan pada jadwal reguler (pukul
                                {{ $now->format('H:i') }} WIB, tanpa surcharge).</span>
                        </div>
                    @endif
                </div>

                <form action="{{ route('reservations.check-in', $reservation) }}" method="POST"
                    class="mt-5 pt-3 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-2.5">
                    @csrf
                    <button type="button" @click="showCheckInModal = false"
                        class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800 rounded-lg transition">
                        Batal
                    </button>
                    <button type="submit"
                        class="px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-theme-xs transition">
                        Konfirmasi &amp; Check-in Tamu
                    </button>
                </form>
            </div>
        </div>

        <!-- Modal Konfirmasi Check-out -->
        <div x-show="showCheckOutModal" x-cloak
            class="fixed inset-0 z-99999 overflow-y-auto bg-gray-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800"
                @click.away="showCheckOutModal = false">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/50 dark:text-brand-400">
                            <x-svg.check-circle class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Konfirmasi Check-out &amp; Alur Pembersihan
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Reservasi
                                #{{ $reservation->reservation_number }}</p>
                        </div>
                    </div>
                    <button type="button" @click="showCheckOutModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <div class="space-y-3.5 text-xs">
                    <div
                        class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800 space-y-2">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Nama Tamu:</span>
                            <span
                                class="font-bold text-gray-900 dark:text-white">{{ $reservation->primaryGuest->name }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Kamar yang Diserahkan:</span>
                            <span class="font-bold text-gray-900 dark:text-white">
                                @foreach ($reservation->rooms as $r)
                                    Kamar {{ $r->room->room_number }}@if (!$loop->last)
                                        ,
                                    @endif
                                @endforeach
                            </span>
                        </div>
                        <div class="flex justify-between pt-1 border-t border-gray-100 dark:border-gray-700/50">
                            <span class="text-gray-500">Jadwal Check-out:</span>
                            <span
                                class="font-medium text-gray-800 dark:text-gray-200">{{ $reservation->check_out_date->format('d M Y, H:i') }}
                                WIB</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Waktu Proses Aktual:</span>
                            <span
                                class="font-bold text-gray-900 dark:text-white">{{ now()->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                                WIB</span>
                        </div>
                    </div>

                    @if (now()->timezone('Asia/Jakarta')->greaterThan($reservation->check_out_date))
                        <div
                            class="p-3 rounded-xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-900/40 text-blue-800 dark:text-blue-300 text-[11px] leading-relaxed flex items-center gap-2">
                            <x-svg.info-circle class="size-4 text-blue-600 dark:text-blue-400 shrink-0" />
                            <span>Waktu proses saat ini melebihi jadwal check-out
                                ({{ $reservation->check_out_date->format('H:i') }} WIB). Check-out tetap diproses dan jam
                                aktual dicatat secara transparan.</span>
                        </div>
                    @endif

                    <!-- Verifikasi Status Pelunasan Tagihan (Check-out Settlement Gate) -->
                    @php
                        $inv = $reservation->activeInvoice;
                        $isSettled = $inv && $inv->outstanding_balance === 0;
                        $hasInvoice = (bool) $inv;
                        $outstanding = $inv ? $inv->outstanding_balance : 0;
                    @endphp

                    @if ($isSettled)
                        <div
                            class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/20 text-emerald-800 dark:text-emerald-400 text-xs">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <x-svg.check-circle class="w-5 h-5 text-emerald-600 shrink-0" />
                                    <div>
                                        <span class="font-bold block">Tagihan LUNAS (Rp 0)</span>
                                        <span class="text-[11px] text-emerald-700 dark:text-emerald-300">Seluruh biaya sewa
                                            kamar &amp; layanan telah diselesaikan. Tamu siap check-out.</span>
                                    </div>
                                </div>
                                <span
                                    class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">LUNAS</span>
                            </div>
                        </div>
                    @elseif ($hasInvoice && $outstanding > 0)
                        <div
                            class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 text-amber-900 dark:text-amber-200 text-xs space-y-2.5">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <x-svg.alert class="w-5 h-5 text-amber-600 shrink-0" />
                                    <span class="font-bold">Sisa Tagihan Belum Lunas</span>
                                </div>
                                <span class="font-extrabold text-sm text-amber-700 dark:text-amber-400">
                                    Rp {{ number_format($outstanding, 0, ',', '.') }}
                                </span>
                            </div>
                            <p class="text-[11px] text-amber-800 dark:text-amber-300 leading-relaxed">
                                Sesuai aturan homestay, check-out hanya dapat diselesaikan setelah seluruh tagihan dilunasi.
                            </p>
                            <button type="button" @click="showCheckOutModal = false; showQuickPaymentModal = true"
                                class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-theme-xs transition">
                                <x-svg.plus class="w-4 h-4" />
                                Catat Pelunasan Tagihan (Rp {{ number_format($outstanding, 0, ',', '.') }})
                            </button>
                        </div>
                    @else
                        <!-- Belum terbit bill tagihan -->
                        <div
                            class="p-3.5 rounded-xl bg-blue-50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/20 text-blue-900 dark:text-blue-200 text-xs space-y-2">
                            <div class="flex items-center gap-2">
                                <x-svg.info-circle class="w-5 h-5 text-blue-600 shrink-0" />
                                <span class="font-bold">Verifikasi Bill Tagihan Diperlukan</span>
                            </div>
                            <p class="text-[11px] text-blue-800 dark:text-blue-300 leading-relaxed">
                                Bill tagihan final belum diterbitkan untuk reservasi ini. Silakan terbitkan bill terlebih
                                dahulu sebelum check-out.
                            </p>
                            <form action="{{ route('invoices.generate', $reservation) }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-lg shadow-theme-xs transition">
                                    <x-svg.page class="w-4 h-4" />
                                    Terbitkan Bill Tagihan
                                </button>
                            </form>
                        </div>
                    @endif

                    <!-- Notice Alur Pembersihan Kamar (Housekeeping) -->
                    <div
                        class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-800/40 border border-gray-100 dark:border-gray-800 text-gray-700 dark:text-gray-300 leading-relaxed">
                        <div class="flex items-start gap-2.5">
                            <x-svg.info-circle class="size-4 text-gray-400 shrink-0 mt-0.5" />
                            <div>
                                <div class="font-bold text-gray-800 dark:text-white">Alur Pembersihan Kamar (Housekeeping)
                                </div>
                                <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                                    Setelah check-out diselesaikan, status operasional seluruh kamar pada reservasi ini
                                    otomatis dialihkan menjadi <strong>"Perlu Dibersihkan (Dirty)"</strong> agar dapat
                                    segera disiapkan oleh tim housekeeping homestay.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <form action="{{ route('reservations.check-out', $reservation) }}" method="POST"
                    class="mt-5 pt-3 border-t border-gray-100 dark:border-gray-800 flex justify-end gap-2.5">
                    @csrf
                    <button type="button" @click="showCheckOutModal = false"
                        class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800 rounded-lg transition">
                        Batal
                    </button>
                    @if ($isSettled)
                        <button type="submit"
                            class="px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-theme-xs transition">
                            Selesaikan Check-out
                        </button>
                    @else
                        <button type="button" disabled title="Lunasi tagihan terlebih dahulu sebelum check-out"
                            class="px-4 py-2 text-xs font-semibold text-gray-400 bg-gray-200 dark:bg-gray-800 dark:text-gray-600 rounded-lg cursor-not-allowed">
                            Selesaikan Check-out (Terkunci)
                        </button>
                    @endif
                </form>
            </div>
        </div>

        <!-- Modal Pelunasan Cepat Tagihan -->
        @if ($reservation->activeInvoice && $reservation->activeInvoice->outstanding_balance > 0)
            <div x-show="showQuickPaymentModal" x-cloak @click.self="showQuickPaymentModal = false"
                class="fixed inset-0 z-50 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
                <div
                    class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800">
                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                        <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <x-svg.plus class="w-5 h-5 text-emerald-600" />
                            Catat Pelunasan Tagihan #{{ $reservation->activeInvoice->invoice_number }}
                        </h3>
                        <button type="button" @click="showQuickPaymentModal = false"
                            class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                            <x-svg.x class="size-5" />
                        </button>
                    </div>

                    <form action="{{ route('invoices.payments.store', $reservation->activeInvoice) }}" method="POST"
                        x-data="{ amount: '{{ old('amount', $reservation->activeInvoice->outstanding_balance) }}' }">
                        @csrf
                        <div class="space-y-4 text-xs sm:text-sm">
                            <div
                                class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200 dark:border-amber-500/20 flex justify-between items-center text-xs">
                                <div>
                                    <span class="block text-amber-800 dark:text-amber-300 font-medium">Sisa Tagihan
                                        Bill:</span>
                                    <span class="text-[11px] text-amber-600 dark:text-amber-400">Total yang belum
                                        terlunasi</span>
                                </div>
                                <span class="text-base font-bold text-amber-700 dark:text-amber-400">
                                    Rp {{ number_format($reservation->activeInvoice->outstanding_balance, 0, ',', '.') }}
                                </span>
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                    Metode Pembayaran <span class="text-red-500">*</span>
                                </label>
                                <x-ui.select name="payment_method_id" :defaultValue="old('payment_method_id', (string) ($paymentMethods->first()?->id ?? ''))">
                                    <x-ui.select.trigger class="h-11 w-full rounded-xl">
                                        <x-ui.select.value placeholder="-- Pilih Metode Pembayaran --" />
                                    </x-ui.select.trigger>
                                    <x-ui.select.content>
                                        @foreach ($paymentMethods as $pm)
                                            <x-ui.select.item value="{{ (string) $pm->id }}">
                                                {{ $pm->name }} ({{ strtoupper($pm->type ?? 'Cash/Transfer') }})
                                            </x-ui.select.item>
                                        @endforeach
                                    </x-ui.select.content>
                                </x-ui.select>
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label
                                        class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider">
                                        Nominal Pembayaran <span class="text-red-500">*</span>
                                    </label>
                                    <button type="button"
                                        @click="amount = '{{ $reservation->activeInvoice->outstanding_balance }}'"
                                        class="text-xs font-semibold text-brand-600 dark:text-brand-400 hover:text-brand-700 dark:hover:text-brand-300 transition hover:underline">
                                        Bayar Penuh (Pelunasan)
                                    </button>
                                </div>
                                <div
                                    class="flex rounded-xl border border-gray-300 bg-white shadow-theme-xs transition focus-within:border-brand-500 focus-within:ring-3 focus-within:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-800">
                                    <span
                                        class="inline-flex items-center px-4 rounded-s-xl bg-gray-50 border-r border-gray-200 text-xs sm:text-sm font-bold text-gray-600 dark:bg-gray-900/50 dark:border-gray-700 dark:text-gray-400 select-none">
                                        Rp
                                    </span>
                                    <input type="number" name="amount" x-model="amount" min="1"
                                        max="{{ $reservation->activeInvoice->outstanding_balance }}" required
                                        placeholder="0"
                                        class="h-11 w-full rounded-e-xl border-none bg-transparent px-3.5 text-sm sm:text-base font-bold text-gray-900 placeholder:text-gray-400 focus:outline-none focus:ring-0 dark:text-white [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none" />
                                </div>
                                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                    Maksimal pelunasan: Rp
                                    {{ number_format($reservation->activeInvoice->outstanding_balance, 0, ',', '.') }}
                                </p>
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                    Tanggal &amp; Waktu Pembayaran <span class="text-red-500">*</span>
                                </label>
                                <input type="datetime-local" name="paid_at"
                                    value="{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}" required
                                    class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1.5">
                                    Nomor Referensi (Opsional)
                                </label>
                                <input type="text" name="reference_number" placeholder="No. slip / referensi transfer"
                                    class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs sm:text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                            </div>
                        </div>

                        <div
                            class="mt-6 flex items-center justify-end gap-3 border-t border-gray-100 dark:border-gray-800 pt-4">
                            <button type="button" @click="showQuickPaymentModal = false"
                                class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800 rounded-lg transition">
                                Batal
                            </button>
                            <button type="submit"
                                class="px-5 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-theme-xs transition">
                                Simpan Pembayaran
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <!-- Modal Konfirmasi Pembatalan -->
        <div x-show="showCancelModal" x-cloak
            class="fixed inset-0 z-99999 overflow-y-auto bg-gray-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800"
                @click.away="showCancelModal = false">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-3">
                    <div class="flex items-center gap-2">
                        <div class="p-1.5 rounded-lg bg-red-50 text-red-600 dark:bg-red-950/50 dark:text-red-400">
                            <x-svg.octagon-alert class="size-4" />
                        </div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">
                            Batalkan Reservasi #{{ $reservation->reservation_number }}
                        </h3>
                    </div>
                    <button type="button" @click="showCancelModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <p class="text-xs text-gray-500 dark:text-gray-400 mb-4 leading-relaxed">
                    Kamar yang dialokasikan akan dibebaskan kembali ke kalender ketersediaan homestay untuk tamu lain.
                </p>

                <form action="{{ route('reservations.cancel', $reservation) }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Alasan Pembatalan <span class="text-red-500">*</span>
                        </label>
                        <textarea name="cancellation_reason" rows="3" required
                            placeholder="Tuliskan alasan pembatalan reservasi secara transparan..."
                            class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                        <button type="button" @click="showCancelModal = false"
                            class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800 rounded-lg transition">
                            Batal
                        </button>
                        <button type="submit"
                            class="px-4 py-2 text-xs font-semibold text-white bg-red-600 hover:bg-red-700 rounded-lg shadow-theme-xs transition">
                            Ya, Batalkan Reservasi
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Reschedule Jadwal -->
        <div x-show="showRescheduleModal" x-cloak
            class="fixed inset-0 z-99999 overflow-y-auto bg-gray-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div id="modalRescheduleDialog"
                class="w-full max-w-2xl max-h-[90vh] flex flex-col rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800"
                @click.away="showRescheduleModal = false">
                <div
                    class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <div
                            class="p-2 rounded-xl bg-indigo-50 text-indigo-600 dark:bg-indigo-950/50 dark:text-indigo-400">
                            <x-svg.calendar class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Reschedule Jadwal Reservasi
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Pemesanan
                                #{{ $reservation->reservation_number }} • {{ $reservation->primaryGuest->name }}</p>
                        </div>
                    </div>
                    <button type="button" @click="showRescheduleModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form action="{{ route('reservations.reschedule', $reservation) }}" method="POST" id="formReschedule"
                    class="overflow-y-auto pr-1 flex-1">
                    @csrf

                    <!-- Tanggal Baru -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                Tanggal &amp; Jam Check-in Baru <span class="text-red-500">*</span>
                            </label>
                            <input type="datetime-local" name="check_in_date" id="rescheduleCheckIn" required
                                value="{{ $reservation->check_in_date->format('Y-m-d\TH:i') }}"
                                class="w-full rounded-xl border border-gray-300 bg-white p-2.5 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                Tanggal &amp; Jam Check-out Baru <span class="text-red-500">*</span>
                            </label>
                            <input type="datetime-local" name="check_out_date" id="rescheduleCheckOut" required
                                value="{{ $reservation->check_out_date->format('Y-m-d\TH:i') }}"
                                class="w-full rounded-xl border border-gray-300 bg-white p-2.5 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                    </div>

                    <!-- Peringatan Early Check-in < 08:00 WIB -->
                    <div id="rescheduleEarlyWarning"
                        class="{{ $reservation->check_in_date->format('H') < 8 ? '' : 'hidden' }} mb-4 p-3 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200/80 dark:border-amber-900/40 text-amber-800 dark:text-amber-300 text-xs flex items-center gap-2">
                        <x-svg.time class="size-4 text-amber-600 shrink-0" />
                        <span>Check-in sebelum pukul 08:00 WIB otomatis dikenakan Early Check-in Surcharge 50% tarif
                            kamar.</span>
                    </div>

                    <!-- Alokasi Kamar (Opsi 2: Tetap atau Pindah Kamar dengan Select2) -->
                    <div class="mb-4">
                        <div class="flex items-center justify-between mb-2">
                            <label class="text-xs font-semibold text-gray-800 dark:text-white">
                                Pilihan Kamar untuk Tanggal Baru
                            </label>
                            <span id="rescheduleRoomLoading" class="text-[11px] text-gray-400 hidden">
                                ⏳ Mengecek ketersediaan kamar...
                            </span>
                        </div>

                        <div class="space-y-3" id="rescheduleRoomsContainer">
                            @foreach ($reservation->rooms as $idx => $alloc)
                                <div
                                    class="p-3.5 rounded-xl border border-gray-200 bg-gray-50/60 dark:border-gray-800 dark:bg-gray-800/40 flex flex-col md:flex-row gap-3 items-start md:items-center justify-between">
                                    <div class="flex-1 w-full">
                                        <div class="text-[11px] text-gray-500 dark:text-gray-400 mb-1">
                                            Kamar #{{ $idx + 1 }} (Saat ini: Kamar {{ $alloc->room->room_number }}
                                            - {{ $alloc->room_type_name_snapshot }}):
                                        </div>
                                        <select name="rooms[{{ $idx }}][room_id]" required
                                            class="reschedule-room-select w-full" data-placeholder="Pilih Kamar...">
                                            <option value="{{ $alloc->room_id }}" selected>
                                                Kamar {{ $alloc->room->room_number }} —
                                                {{ $alloc->room_type_name_snapshot }} (Rp
                                                {{ number_format($alloc->room_price_snapshot, 0, ',', '.') }})
                                            </option>
                                        </select>
                                    </div>
                                    <div class="w-full md:w-32">
                                        <label
                                            class="text-[11px] text-gray-500 dark:text-gray-400 mb-1 block">Tamu/Kamar</label>
                                        <input type="number" min="1" max="10"
                                            name="rooms[{{ $idx }}][guest_count]"
                                            value="{{ $alloc->guest_count }}" required
                                            class="w-full rounded-xl border border-gray-300 bg-white p-2 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if ($reservation->vehicleRentals->isNotEmpty())
                        <div
                            class="mb-4 p-3 rounded-xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200/80 dark:border-blue-900/40 text-blue-800 dark:text-blue-300 text-xs flex items-center gap-2">
                            <x-svg.info-circle class="size-4 text-blue-600 shrink-0" />
                            <span>Reservasi ini mencakup <strong>{{ $reservation->vehicleRentals->count() }} unit sewa
                                    kendaraan</strong>. Tanggal sewa dan total nominalnya akan diselaraskan dengan rentang
                                baru.</span>
                        </div>
                    @endif

                    <!-- Alasan Reschedule -->
                    <div class="mb-4">
                        <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                            Alasan Penjadwalan Ulang (Reschedule) <span class="text-red-500">*</span>
                        </label>
                        <textarea name="reschedule_reason" rows="2" required
                            placeholder="Tuliskan alasan reschedule (misal: Permintaan tamu karena perubahan tiket pesawat)..."
                            class="w-full rounded-xl border border-gray-300 bg-white p-3 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white"></textarea>
                    </div>

                    <div class="flex justify-end gap-2.5 pt-3 border-t border-gray-100 dark:border-gray-800">
                        <button type="button" @click="showRescheduleModal = false"
                            class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800 rounded-lg transition">
                            Batal
                        </button>
                        <button type="submit" id="btnSubmitReschedule"
                            class="px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-theme-xs transition">
                            Simpan Perubahan Jadwal (Reschedule)
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah Pesanan Layanan & Produk -->
        <div x-show="showServiceOrderModal" x-cloak
            class="fixed inset-0 z-99999 overflow-y-auto bg-gray-900/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div id="modalOrderServiceDialog"
                class="w-full max-w-3xl max-h-[90vh] flex flex-col rounded-2xl bg-white p-6 shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800"
                @click.away="showServiceOrderModal = false">
                <!-- Header Modal (Sticky/Tetap di Atas) -->
                <div
                    class="flex items-center justify-between border-b border-gray-100 dark:border-gray-800 pb-3 mb-4 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/50 dark:text-brand-400">
                            <x-svg.box class="size-5" />
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Tambah Pesanan Layanan &amp; Produk
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Reservasi
                                #{{ $reservation->reservation_number }} • {{ $reservation->primaryGuest->name }}</p>
                        </div>
                    </div>
                    <button type="button" @click="showServiceOrderModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <!-- Form & Body Modal (Area yang Dapat Discroll) -->
                <form action="{{ route('service-transactions.store') }}" method="POST" id="formServiceOrder"
                    class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    @csrf
                    <input type="hidden" name="reservation_id" value="{{ $reservation->id }}">

                    <div class="flex-1 overflow-y-auto pr-1 md:pr-2 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <!-- Bebankan ke Kamar (Component Select UI Disabled / Readonly) -->
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                    Bebankan ke Kamar
                                </label>
                                <input type="hidden" name="room_id"
                                    value="{{ $reservation->rooms->first()?->room_id }}">
                                <x-ui.select defaultValue="{{ (string) $reservation->rooms->first()?->room_id }}">
                                    <x-ui.select.trigger size="sm" disabled
                                        class="opacity-80 cursor-not-allowed bg-gray-100 dark:bg-gray-800 pointer-events-none">
                                        <x-ui.select.value />
                                    </x-ui.select.trigger>
                                    <x-ui.select.content>
                                        @foreach ($reservation->rooms as $r)
                                            <x-ui.select.item value="{{ (string) $r->room_id }}">
                                                Kamar {{ $r->room->room_number }} ({{ $r->room_type_name_snapshot }})
                                            </x-ui.select.item>
                                        @endforeach
                                    </x-ui.select.content>
                                </x-ui.select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                    Tanggal &amp; Waktu Pesanan
                                </label>
                                <input type="datetime-local" name="transaction_date"
                                    value="{{ now()->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') }}"
                                    class="w-full rounded-xl border border-gray-300 bg-white p-2.5 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                            </div>
                        </div>

                        <!-- Pilihan Metode Penagihan (Bebankan ke Kamar vs Bayar Tunai Langsung) -->
                        <div
                            class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-800/40 border border-gray-200 dark:border-gray-700">
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-2">
                                Metode Penagihan Layanan
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <label
                                    class="flex items-start gap-2.5 p-3 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 cursor-pointer hover:border-brand-500 transition">
                                    <input type="radio" name="billing_type" value="charge_to_room" checked
                                        class="mt-0.5 text-brand-500 focus:ring-brand-500">
                                    <div>
                                        <span class="font-bold text-gray-800 dark:text-white block">Bebankan ke
                                            Kamar</span>
                                        <span class="text-[11px] text-gray-500">Ditagihkan ke invoice saat tamu
                                            check-out</span>
                                    </div>
                                </label>
                                <label
                                    class="flex items-start gap-2.5 p-3 rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 cursor-pointer hover:border-brand-500 transition">
                                    <input type="radio" name="billing_type" value="paid_direct"
                                        class="mt-0.5 text-brand-500 focus:ring-brand-500">
                                    <div>
                                        <span class="font-bold text-emerald-600 dark:text-emerald-400 block">Langsung Bayar
                                            Tunai (Lunas)</span>
                                        <span class="text-[11px] text-gray-500">Tamu bayar cash di kasir, tidak ditagih
                                            lagi saat check-out</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Dynamic Service Items Table/Rows -->
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <div>
                                    <label class="text-xs font-semibold text-gray-800 dark:text-white">
                                        Item Layanan / Produk yang Dipesan
                                    </label>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400">Pencarian server-side otomatis
                                        terhubung ke katalog homestay.</p>
                                </div>
                                <button type="button" id="btnAddServiceItemRow"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-brand-600 bg-brand-50 hover:bg-brand-100 dark:bg-brand-500/10 dark:text-brand-400 rounded-xl transition">
                                    <x-svg.plus class="w-3.5 h-3.5" />
                                    Tambah Item
                                </button>
                            </div>

                            <!-- Header Table -->
                            <div
                                class="hidden md:grid md:grid-cols-12 gap-2 px-3 py-2 rounded-lg bg-gray-100 dark:bg-gray-800/60 text-[11px] font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider mb-2">
                                <div class="col-span-5">Layanan / Produk</div>
                                <div class="col-span-2 text-right">Harga Satuan</div>
                                <div class="col-span-2 text-center">Jumlah (Qty)</div>
                                <div class="col-span-2 text-right">Subtotal</div>
                                <div class="col-span-1 text-center">Aksi</div>
                            </div>

                            <!-- Container Baris Item yang Bisa Discroll Mandiri -->
                            <div class="space-y-2.5 max-h-64 md:max-h-72 overflow-y-auto pr-1 md:pr-1.5"
                                id="serviceItemsContainer">
                                <!-- Baris Pertama (Index 0) -->
                                <div
                                    class="service-item-row p-3 rounded-xl border border-gray-200 bg-gray-50/50 dark:border-gray-800 dark:bg-gray-800/30 flex flex-col md:grid md:grid-cols-12 gap-2.5 items-start md:items-center">
                                    <div class="w-full md:col-span-5">
                                        <label
                                            class="block md:hidden text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Pilih
                                            Item:</label>
                                        <select name="items[0][service_id]" required
                                            class="service-select2 w-full"></select>
                                        <div class="item-stock-badge text-[11px] mt-1 hidden"></div>
                                    </div>
                                    <div class="w-full md:col-span-2 flex justify-between md:justify-end items-center">
                                        <span
                                            class="block md:hidden text-[11px] font-semibold text-gray-600 dark:text-gray-400">Harga
                                            Satuan:</span>
                                        <span
                                            class="item-unit-price text-xs font-semibold text-gray-800 dark:text-gray-200">Rp
                                            0</span>
                                    </div>
                                    <div
                                        class="w-full md:col-span-2 flex justify-between md:justify-center items-center gap-2">
                                        <span
                                            class="block md:hidden text-[11px] font-semibold text-gray-600 dark:text-gray-400">Jumlah:</span>
                                        <input type="number" name="items[0][quantity]" value="1" min="1"
                                            max="999" required placeholder="Qty"
                                            class="item-qty w-20 md:w-full rounded-xl border border-gray-300 bg-white p-2 text-xs text-center text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                                    </div>
                                    <div class="w-full md:col-span-2 flex justify-between md:justify-end items-center">
                                        <span
                                            class="block md:hidden text-[11px] font-semibold text-gray-600 dark:text-gray-400">Subtotal:</span>
                                        <span class="item-subtotal text-xs font-bold text-brand-600 dark:text-brand-400">Rp
                                            0</span>
                                    </div>
                                    <div class="w-full md:col-span-1 flex justify-end md:justify-center">
                                        <button type="button"
                                            class="btn-remove-item p-1.5 text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-950/40 rounded-lg transition"
                                            title="Hapus Item">
                                            <x-svg.x class="w-4 h-4" />
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Grand Total Baris Pesanan -->
                            <div
                                class="mt-3 p-3.5 rounded-xl bg-gray-100 dark:bg-gray-800/80 flex justify-between items-center text-xs">
                                <span class="font-semibold text-gray-700 dark:text-gray-300">Total Biaya Pesanan
                                    Ini:</span>
                                <span id="orderGrandTotal"
                                    class="text-base font-bold text-brand-600 dark:text-brand-400">Rp 0</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                Catatan Pesanan (Opsional)
                            </label>
                            <input type="text" name="notes"
                                placeholder="Misal: Diantar jam 7 malam, minta ekstra es..."
                                class="w-full rounded-xl border border-gray-300 bg-white p-2.5 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                        </div>
                    </div>

                    <!-- Footer Modal (Sticky/Tetap di Bawah) -->
                    <div class="flex justify-end gap-2.5 pt-3 mt-4 border-t border-gray-100 dark:border-gray-800 shrink-0">
                        <button type="button" @click="showServiceOrderModal = false"
                            class="px-4 py-2 text-xs font-medium text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800 rounded-lg transition">
                            Batal
                        </button>
                        <button type="submit" id="btnSubmitServiceOrder"
                            class="px-4 py-2 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-lg shadow-theme-xs transition">
                            Simpan &amp; Bebankan Pesanan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah Sewa Kendaraan Homestay -->
        <div x-show="showVehicleRentalModal" x-cloak
            class="fixed inset-0 z-99999 overflow-y-auto bg-gray-900/50 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
            <div id="modalVehicleRentalDialog"
                class="w-full max-w-lg rounded-2xl bg-white shadow-theme-xl dark:bg-gray-900 border border-gray-200 dark:border-gray-800 overflow-hidden"
                @click.self="showVehicleRentalModal = false" x-data="{
                    vehicleId: '',
                    vehiclePrice: 0,
                    vehicleStock: 0,
                    manageStock: false,
                    qty: 1,
                    startDateTime: '{{ now('Asia/Jakarta')->format('Y-m-d\TH:i') }}',
                    endDateTime: '{{ now('Asia/Jakarta')->addDay()->format('Y-m-d\TH:i') }}',
                    rentalDays: 1,
                    billingType: 'charge_to_room',
                    calculateDays() {
                        if (!this.startDateTime || !this.endDateTime) {
                            this.rentalDays = 1;
                            return;
                        }
                        const start = new Date(this.startDateTime);
                        const end = new Date(this.endDateTime);
                        if (end <= start) {
                            this.rentalDays = 1;
                            return;
                        }
                        const diffHours = (end - start) / (1000 * 60 * 60);
                        this.rentalDays = Math.max(1, Math.ceil(diffHours / 24));
                    },
                    get isAvailable() {
                        if (!this.vehicleId) return true;
                        if (!this.manageStock) return true;
                        return this.vehicleStock >= this.qty;
                    },
                    get totalCost() {
                        return this.vehiclePrice * this.qty * this.rentalDays;
                    }
                }" x-init="calculateDays()"
                @vehicle-selected.window="
                    vehicleId = $event.detail.id;
                    vehiclePrice = $event.detail.price;
                    vehicleStock = $event.detail.stock;
                    manageStock = $event.detail.manageStock;
                ">
                <!-- Header Modal Compact & Rapi -->
                <div class="flex items-center justify-between px-6 py-4.5 border-b border-gray-100 dark:border-gray-800">
                    <div class="flex items-center gap-3">
                        <div class="p-2.5 rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/60 dark:text-blue-400">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 7h8m-8 4h8m-8 4h8M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-gray-900 dark:text-white">
                                Tambah Sewa Kendaraan
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                Reservasi #{{ $reservation->reservation_number }} •
                                {{ $reservation->primaryGuest->name }}
                            </p>
                        </div>
                    </div>
                    <button type="button" @click="showVehicleRentalModal = false"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 transition">
                        <x-svg.x class="size-5" />
                    </button>
                </div>

                <form action="{{ route('reservations.vehicle-rentals.store', $reservation) }}" method="POST"
                    id="formVehicleRental">
                    @csrf
                    <div class="px-6 py-5 space-y-4 text-xs">
                        <!-- 1. Pilihan Unit Kendaraan (Select2) -->
                        <div>
                            <label for="vehicleRentalSelect"
                                class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                Unit Kendaraan Homestay <span class="text-red-500">*</span>
                            </label>
                            <div class="w-full">
                                <select id="vehicleRentalSelect" name="service_id" required class="w-full">
                                    <option value="">-- Pilih Unit Kendaraan --</option>
                                    @foreach ($vehicleServices as $vs)
                                        <option value="{{ $vs->id }}" data-name="{{ $vs->name }}"
                                            data-price="{{ $vs->price }}" data-stock="{{ $vs->stock }}"
                                            data-manage-stock="{{ $vs->manage_stock ? 1 : 0 }}"
                                            {{ $vs->manage_stock && $vs->stock <= 0 ? 'disabled' : '' }}>
                                            {{ $vs->name }} — Rp {{ number_format($vs->price, 0, ',', '.') }}/hari
                                            {{ $vs->manage_stock ? ($vs->stock > 0 ? " [Sisa: {$vs->stock} unit]" : ' [STOK HABIS]') : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Live Feedback Ketersediaan Stok -->
                            <template x-if="vehicleId && manageStock">
                                <div class="mt-2">
                                    <template x-if="isAvailable">
                                        <div
                                            class="flex items-center gap-2 px-3 py-2 rounded-xl bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-800/50 text-xs font-medium">
                                            <x-svg.check-circle
                                                class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" />
                                            <span>Unit tersedia siap disewa. Sisa stok fisik: <strong class="font-bold"
                                                    x-text="vehicleStock"></strong> unit.</span>
                                        </div>
                                    </template>
                                    <template x-if="!isAvailable">
                                        <div
                                            class="flex items-center gap-2 px-3 py-2 rounded-xl bg-red-50 text-red-800 dark:bg-red-950/40 dark:text-red-300 border border-red-200/70 dark:border-red-800/50 text-xs font-medium">
                                            <x-svg.alert class="w-4 h-4 text-red-600 dark:text-red-400 shrink-0" />
                                            <span>Stok fisik tidak mencukupi! Hanya tersisa <strong class="font-bold"
                                                    x-text="vehicleStock"></strong> unit.</span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <!-- 2. Jumlah Unit -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                Jumlah Unit yang Disewa <span class="text-red-500">*</span>
                            </label>
                            <input type="number" name="quantity" min="1"
                                :max="manageStock ? Math.max(1, vehicleStock) : 50" x-model.number="qty" required
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-xs sm:text-sm text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        </div>

                        <!-- 3. Pilihan Metode Penagihan -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                Metode Penagihan Biaya Sewa <span class="text-red-500">*</span>
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <label
                                    class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition select-none"
                                    :class="billingType === 'charge_to_room'
                                        ?
                                        'border-brand-500 bg-brand-50/60 dark:bg-brand-950/30 dark:border-brand-500 ring-2 ring-brand-500/15' :
                                        'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/60 hover:bg-gray-50 dark:hover:bg-gray-800'">
                                    <input type="radio" name="billing_type" value="charge_to_room"
                                        x-model="billingType" class="mt-0.5 text-brand-500 focus:ring-brand-500">
                                    <div>
                                        <span class="font-bold text-gray-900 dark:text-white text-xs block">Beban
                                            Kamar</span>
                                        <span
                                            class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 block leading-tight">Ditagihkan
                                            ke invoice saat check-out</span>
                                    </div>
                                </label>
                                <label
                                    class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition select-none"
                                    :class="billingType === 'paid_direct'
                                        ?
                                        'border-emerald-500 bg-emerald-50/60 dark:bg-emerald-950/30 dark:border-emerald-500 ring-2 ring-emerald-500/15' :
                                        'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/60 hover:bg-gray-50 dark:hover:bg-gray-800'">
                                    <input type="radio" name="billing_type" value="paid_direct" x-model="billingType"
                                        class="mt-0.5 text-emerald-600 focus:ring-emerald-500">
                                    <div>
                                        <span class="font-bold text-gray-900 dark:text-white text-xs block">Bayar
                                            Tunai</span>
                                        <span
                                            class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 block leading-tight">Lunas
                                            langsung di kasir (tidak masuk bill)</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- 4. Tanggal & Waktu Mulai s/d Selesai (Grid 2 Kolom) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                    Mulai Sewa (Tanggal &amp; Jam) <span class="text-red-500">*</span>
                                </label>
                                <input type="datetime-local" name="rental_start_at" required x-model="startDateTime"
                                    @change="calculateDays()"
                                    class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                    Selesai Sewa (Tanggal &amp; Jam) <span class="text-red-500">*</span>
                                </label>
                                <input type="datetime-local" name="rental_end_at" required x-model="endDateTime"
                                    @change="calculateDays()"
                                    class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                            </div>
                        </div>

                        <!-- 5. Catatan Sewa (Opsional) -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1.5">
                                Catatan / Detail Unit (Opsional)
                            </label>
                            <input type="text" name="notes"
                                placeholder="Contoh: Plat nomor DK 1234 XY, include 2 helm"
                                class="h-11 w-full rounded-xl border border-gray-300 bg-white px-3.5 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white" />
                        </div>

                        <!-- 6. Ringkasan Biaya Realtime (Clean Summary Banner) -->
                        <div class="p-3.5 rounded-xl border space-y-2 transition-colors duration-150"
                            :class="billingType === 'charge_to_room'
                                ?
                                'bg-brand-50/40 dark:bg-brand-950/20 border-brand-200/80 dark:border-brand-900/40' :
                                'bg-emerald-50/50 dark:bg-emerald-950/20 border-emerald-200/80 dark:border-emerald-900/40'">
                            <div class="flex justify-between items-center text-xs text-gray-600 dark:text-gray-300">
                                <span>Durasi &amp; Tarif Harian:</span>
                                <span class="font-medium text-gray-800 dark:text-gray-200">
                                    <span x-text="rentalDays"></span> Hari &times; Rp <span
                                        x-text="vehiclePrice.toLocaleString('id-ID')"></span>
                                </span>
                            </div>
                            <div
                                class="pt-2 border-t border-dashed border-gray-200 dark:border-gray-700 flex justify-between items-center">
                                <div class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                    <span>Total Biaya Sewa:</span>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-md"
                                        :class="billingType === 'charge_to_room'
                                            ?
                                            'bg-brand-100 text-brand-800 dark:bg-brand-900/50 dark:text-brand-300' :
                                            'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300'"
                                        x-text="billingType === 'charge_to_room' ? 'Masuk Bill' : 'Lunas Kasir'"></span>
                                </div>
                                <span class="text-base font-extrabold"
                                    :class="billingType === 'charge_to_room' ? 'text-brand-600 dark:text-brand-400' :
                                        'text-emerald-600 dark:text-emerald-400'">
                                    Rp <span x-text="totalCost.toLocaleString('id-ID')"></span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Modal Standar TailAdmin -->
                    <div
                        class="px-6 py-4 bg-gray-50/80 dark:bg-gray-800/40 border-t border-gray-100 dark:border-gray-800 flex items-center justify-end gap-3">
                        <button type="button" @click="showVehicleRentalModal = false"
                            class="px-4 py-2.5 text-xs font-medium text-gray-700 bg-white hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 border border-gray-300 dark:border-gray-700 rounded-xl transition">
                            Batal
                        </button>
                        <button type="submit" :disabled="manageStock && !isAvailable"
                            class="px-5 py-2.5 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl shadow-theme-xs transition flex items-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed"
                            :class="billingType === 'paid_direct' ? '!bg-emerald-600 hover:!bg-emerald-700' :
                                'bg-brand-500 hover:bg-brand-600'">
                            <x-svg.check class="w-4 h-4" />
                            <span>Simpan Sewa Kendaraan</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Template Baris Tambah Item Baru Dinamis -->
        <template id="serviceRowTemplate">
            <div
                class="service-item-row p-3 rounded-xl border border-gray-200 bg-gray-50/50 dark:border-gray-800 dark:bg-gray-800/30 flex flex-col md:grid md:grid-cols-12 gap-2.5 items-start md:items-center">
                <div class="w-full md:col-span-5">
                    <label class="block md:hidden text-[11px] font-semibold text-gray-600 dark:text-gray-400 mb-1">Pilih
                        Item:</label>
                    <select name="items[__INDEX__][service_id]" required class="service-select2 w-full"></select>
                    <div class="item-stock-badge text-[11px] mt-1 hidden"></div>
                </div>
                <div class="w-full md:col-span-2 flex justify-between md:justify-end items-center">
                    <span class="block md:hidden text-[11px] font-semibold text-gray-600 dark:text-gray-400">Harga
                        Satuan:</span>
                    <span class="item-unit-price text-xs font-semibold text-gray-800 dark:text-gray-200">Rp 0</span>
                </div>
                <div class="w-full md:col-span-2 flex justify-between md:justify-center items-center gap-2">
                    <span class="block md:hidden text-[11px] font-semibold text-gray-600 dark:text-gray-400">Jumlah:</span>
                    <input type="number" name="items[__INDEX__][quantity]" value="1" min="1"
                        max="999" required placeholder="Qty"
                        class="item-qty w-20 md:w-full rounded-xl border border-gray-300 bg-white p-2 text-xs text-center text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:text-white">
                </div>
                <div class="w-full md:col-span-2 flex justify-between md:justify-end items-center">
                    <span
                        class="block md:hidden text-[11px] font-semibold text-gray-600 dark:text-gray-400">Subtotal:</span>
                    <span class="item-subtotal text-xs font-bold text-brand-600 dark:text-brand-400">Rp 0</span>
                </div>
                <div class="w-full md:col-span-1 flex justify-end md:justify-center">
                    <button type="button"
                        class="btn-remove-item p-1.5 text-gray-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-950/40 rounded-lg transition"
                        title="Hapus Item">
                        <x-svg.x class="w-4 h-4" />
                    </button>
                </div>
            </div>
        </template>
    </div>

    @push('scripts')
        <script type="module">
            function initWhenReady(fn) {
                if (window.$ && window.$.fn && window.$.fn.select2) {
                    fn(window.$);
                } else {
                    setTimeout(() => initWhenReady(fn), 30);
                }
            }

            initWhenReady(function($) {
                $(function() {
                    // --- Inisialisasi Select2 Pilihan Kamar pada Modal Reschedule ---
                    function initRescheduleRoomSelect2() {
                        $('.reschedule-room-select').each(function() {
                            const $el = $(this);
                            if ($el.data('select2')) {
                                $el.select2('destroy');
                            }
                            $el.select2({
                                placeholder: 'Pilih Kamar...',
                                width: '100%',
                                dropdownParent: $('#modalRescheduleDialog')
                            });
                        });
                    }

                    // --- Logika Reschedule Ketersediaan Kamar ---
                    function checkRescheduleAvailability() {
                        const inVal = $('#rescheduleCheckIn').val();
                        const outVal = $('#rescheduleCheckOut').val();
                        if (!inVal || !outVal) return;

                        // Check Early Check-in < 08:00
                        const hour = inVal.includes('T') ? parseInt(inVal.split('T')[1].split(':')[0], 10) : 14;
                        if (hour < 8) {
                            $('#rescheduleEarlyWarning').removeClass('hidden');
                        } else {
                            $('#rescheduleEarlyWarning').addClass('hidden');
                        }

                        $('#rescheduleRoomLoading').removeClass('hidden');

                        $.getJSON("{{ route('reservations.reschedule.available-rooms', $reservation) }}", {
                            check_in_date: inVal,
                            check_out_date: outVal
                        }).done(function(res) {
                            $('#rescheduleRoomLoading').addClass('hidden');
                            if (res.success && res.rooms && res.rooms.length > 0) {
                                $('.reschedule-room-select').each(function() {
                                    const $select = $(this);
                                    const currentSelected = $select.val();
                                    let options = '';
                                    let foundSelected = false;

                                    res.rooms.forEach(function(room) {
                                        const isSelected = room.id == currentSelected;
                                        if (isSelected) foundSelected = true;
                                        options +=
                                            `<option value="${room.id}" ${isSelected ? 'selected' : ''}>Kamar ${room.room_number} — ${room.room_type_name} (${room.formatted_price})</option>`;
                                    });

                                    $select.html(options);
                                    if (foundSelected) {
                                        $select.val(currentSelected);
                                    } else if (res.rooms.length > 0) {
                                        $select.val(res.rooms[0].id);
                                    }
                                    $select.trigger('change.select2');
                                });
                                $('#btnSubmitReschedule').prop('disabled', false);
                            } else {
                                $('.reschedule-room-select').each(function() {
                                    const $select = $(this);
                                    $select.html(
                                        '<option value="">Tidak ada kamar yang tersedia</option>'
                                    ).trigger('change.select2');
                                });
                                $('#btnSubmitReschedule').prop('disabled', true);
                            }
                        }).fail(function() {
                            $('#rescheduleRoomLoading').addClass('hidden');
                        });
                    }

                    // Event saat modal Reschedule dibuka
                    window.addEventListener('reschedule-modal-opened', function() {
                        initRescheduleRoomSelect2();
                        checkRescheduleAvailability();
                    });

                    $('#rescheduleCheckIn, #rescheduleCheckOut').on('change', checkRescheduleAvailability);

                    // --- Logika Pesanan Layanan & Produk (Select2 Server Side) ---
                    let serviceRowIdx = 1;

                    // Mengambil daftar ID layanan yang sedang terpilih pada baris lain untuk mencegah duplikasi
                    function getSelectedServiceIds($excludeRow) {
                        const ids = [];
                        $('.service-select2').each(function() {
                            const $r = $(this).closest('.service-item-row');
                            if ($excludeRow && $r.is($excludeRow)) return;
                            const val = $(this).val();
                            if (val) ids.push(String(val));
                        });
                        return ids;
                    }

                    // Inisialisasi Select2 AJAX Server Side untuk Layanan
                    function initServiceSelect2($element) {
                        $element.select2({
                            placeholder: '-- Cari & Pilih Layanan / Produk --',
                            allowClear: true,
                            width: '100%',
                            dropdownParent: $('#modalOrderServiceDialog'),
                            ajax: {
                                url: "{{ route('service-transactions.catalog') }}",
                                dataType: 'json',
                                delay: 250,
                                data: function(params) {
                                    return {
                                        q: params.term || ''
                                    };
                                },
                                processResults: function(data) {
                                    const otherSelected = getSelectedServiceIds($element.closest(
                                        '.service-item-row'));
                                    const results = (data.results || data.services || []).map(
                                        function(item) {
                                            const isDuplicate = otherSelected.includes(String(
                                                item.id));
                                            return {
                                                id: item.id,
                                                text: item.name + ' (' + (item.category_name ||
                                                        'Layanan') + ') — ' + item
                                                    .formatted_price + (item.manage_stock ?
                                                        ' [Stok: ' + item.stock + ']' : ''),
                                                name: item.name,
                                                category_name: item.category_name,
                                                price: item.price,
                                                formatted_price: item.formatted_price,
                                                manage_stock: item.manage_stock,
                                                stock: item.stock,
                                                disabled: item.disabled || isDuplicate,
                                                is_duplicate: isDuplicate
                                            };
                                        });
                                    return {
                                        results: results
                                    };
                                },
                                cache: true
                            },
                            templateResult: function(item) {
                                if (item.loading) return item.text || 'Mencari layanan...';
                                if (!item.id) return item.text;

                                if (item.is_duplicate) {
                                    return $(`
                                        <div class="py-1 opacity-50 cursor-not-allowed">
                                            <div class="font-semibold text-gray-500">${item.name} (${item.category_name || 'Layanan'}) — ${item.formatted_price}</div>
                                            <div class="text-[11px] text-amber-600 font-medium">⚠️ Sudah dipilih pada baris lain</div>
                                        </div>
                                    `);
                                }

                                if (item.manage_stock && item.stock <= 0) {
                                    return $(`
                                        <div class="py-1 opacity-50 cursor-not-allowed">
                                            <div class="font-semibold text-gray-500">${item.name} (${item.category_name || 'Layanan'}) — ${item.formatted_price}</div>
                                            <div class="text-[11px] text-red-500 font-medium">❌ Stok fisik habis (0 unit)</div>
                                        </div>
                                    `);
                                }

                                const badge = item.manage_stock ?
                                    `<span class="text-emerald-600 font-medium">Stok: ${item.stock} unit</span>` :
                                    `<span class="text-gray-400">Layanan/Jasa</span>`;

                                return $(`
                                    <div class="py-1">
                                        <div class="font-semibold text-gray-900 dark:text-white">${item.name} (${item.category_name || 'Layanan'})</div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 flex items-center justify-between">
                                            <span class="font-bold text-brand-600">${item.formatted_price}</span>
                                            <span>${badge}</span>
                                        </div>
                                    </div>
                                `);
                            },
                            templateSelection: function(item) {
                                if (!item.id) return item.text ||
                                    '-- Cari & Pilih Layanan / Produk --';
                                return item.name ? `${item.name} (${item.formatted_price})` : item
                                    .text;
                            },
                            escapeMarkup: function(m) {
                                return m;
                            }
                        });
                    }

                    function updateRowCalculation($row) {
                        const $select = $row.find('.service-select2');
                        const $qty = $row.find('.item-qty');
                        const itemData = $row.data('item-data');
                        const val = $select.val();

                        if (!val || !itemData) {
                            $row.find('.item-unit-price').text('Rp 0');
                            $row.find('.item-subtotal').text('Rp 0');
                            $row.find('.item-stock-badge').addClass('hidden').empty();
                            return 0;
                        }

                        const price = parseInt(itemData.price || 0, 10);
                        const manageStock = itemData.manage_stock === true;
                        const stock = parseInt(itemData.stock || 0, 10);

                        if (manageStock) {
                            if (stock <= 0) {
                                alert('Maaf, produk ini sedang habis stok fisik (0 unit)!');
                                $select.val(null).trigger('change');
                                $row.removeData('item-data');
                                $row.find('.item-unit-price').text('Rp 0');
                                $row.find('.item-subtotal').text('Rp 0');
                                $row.find('.item-stock-badge').addClass('hidden').empty();
                                return 0;
                            }

                            $row.find('.item-stock-badge')
                                .removeClass('hidden')
                                .html(
                                    '<span class="text-emerald-600 dark:text-emerald-400 font-medium">✓ Sisa stok: ' +
                                    stock + ' unit</span>');

                            let currentQty = parseInt($qty.val(), 10) || 1;
                            if (currentQty > stock) {
                                alert('Jumlah pesanan (' + currentQty + ') melebihi stok yang tersedia (' +
                                    stock + ' unit)!');
                                currentQty = stock;
                                $qty.val(stock);
                            }
                        } else {
                            $row.find('.item-stock-badge')
                                .removeClass('hidden')
                                .html(
                                    '<span class="text-gray-500 dark:text-gray-400">Layanan/Jasa (Non-stok)</span>'
                                );
                        }

                        let qty = parseInt($qty.val(), 10);
                        if (isNaN(qty) || qty < 1) {
                            qty = 1;
                            $qty.val(1);
                        }

                        const subtotal = price * qty;
                        $row.find('.item-unit-price').text('Rp ' + price.toLocaleString('id-ID'));
                        $row.find('.item-subtotal').text('Rp ' + subtotal.toLocaleString('id-ID'));
                        return subtotal;
                    }

                    function calculateServiceOrderTotal() {
                        let grandTotal = 0;
                        $('.service-item-row').each(function() {
                            grandTotal += updateRowCalculation($(this));
                        });
                        $('#orderGrandTotal').text('Rp ' + grandTotal.toLocaleString('id-ID'));
                    }

                    // Saat item dipilih di Select2
                    $(document).on('select2:select', '.service-select2', function(e) {
                        const data = e.params.data;
                        const $row = $(this).closest('.service-item-row');
                        const selectedId = String(data.id);
                        const otherSelected = getSelectedServiceIds($row);

                        // Aturan: Dilarang menambahkan item yang double
                        if (otherSelected.includes(selectedId)) {
                            alert('Item "' + data.name +
                                '" sudah dipilih pada baris lain! Dilarang menambahkan item ganda. Silakan naikkan kuantitas (Qty) pada baris yang sudah ada.'
                            );
                            $(this).val(null).trigger('change');
                            $row.removeData('item-data');
                            updateRowCalculation($row);
                            calculateServiceOrderTotal();
                            return;
                        }

                        $row.data('item-data', data);
                        updateRowCalculation($row);
                        calculateServiceOrderTotal();
                    });

                    // Saat item dibersihkan
                    $(document).on('select2:clear', '.service-select2', function() {
                        const $row = $(this).closest('.service-item-row');
                        $row.removeData('item-data');
                        updateRowCalculation($row);
                        calculateServiceOrderTotal();
                    });

                    // Saat kuantitas diubah
                    $(document).on('input change', '.item-qty', function() {
                        const $row = $(this).closest('.service-item-row');
                        updateRowCalculation($row);
                        calculateServiceOrderTotal();
                    });

                    // Tombol Tambah Item Baru Dinamis
                    $('#btnAddServiceItemRow').on('click', function(e) {
                        e.preventDefault();
                        const nextIndex = serviceRowIdx++;
                        const templateHtml = $('#serviceRowTemplate').html().replace(/__INDEX__/g,
                            nextIndex);
                        const $newRow = $(templateHtml);

                        $('#serviceItemsContainer').append($newRow);
                        initServiceSelect2($newRow.find('.service-select2'));
                        calculateServiceOrderTotal();

                        // Auto-scroll ke baris yang baru ditambahkan
                        setTimeout(function() {
                            if ($newRow[0]) {
                                $newRow[0].scrollIntoView({
                                    behavior: 'smooth',
                                    block: 'nearest'
                                });
                            }
                        }, 20);
                    });

                    // Hapus Baris Item
                    $(document).on('click', '.btn-remove-item', function(e) {
                        e.preventDefault();
                        const $rows = $('.service-item-row');
                        if ($rows.length > 1) {
                            $(this).closest('.service-item-row').remove();
                        } else {
                            const $row = $(this).closest('.service-item-row');
                            $row.find('.service-select2').val(null).trigger('change');
                            $row.removeData('item-data');
                            $row.find('.item-qty').val(1);
                            $row.find('.item-unit-price').text('Rp 0');
                            $row.find('.item-subtotal').text('Rp 0');
                            $row.find('.item-stock-badge').addClass('hidden').empty();
                        }
                        calculateServiceOrderTotal();
                    });

                    // Validasi saat form dikirim
                    $('#formServiceOrder').on('submit', function(e) {
                        const selectedIds = [];
                        let hasDuplicate = false;
                        let hasValidItem = false;

                        $('.service-select2').each(function() {
                            const val = $(this).val();
                            if (val) {
                                hasValidItem = true;
                                if (selectedIds.includes(String(val))) {
                                    hasDuplicate = true;
                                }
                                selectedIds.push(String(val));
                            }
                        });

                        if (!hasValidItem) {
                            e.preventDefault();
                            alert(
                                'Silakan pilih minimal satu layanan atau produk sebelum menyimpan pesanan!'
                            );
                            return false;
                        }

                        if (hasDuplicate) {
                            e.preventDefault();
                            alert(
                                'Terdapat produk/layanan yang duplikat pada pesanan! Dilarang menambahkan item yang sama. Silakan hapus atau gabungkan kuantitas pada satu baris.'
                            );
                            return false;
                        }
                    });

                    // Inisialisasi Select2 untuk baris pertama
                    initServiceSelect2($('.service-select2'));

                    // Inisialisasi Select2 untuk Modal Sewa Kendaraan
                    function initVehicleSelect2() {
                        const $select = $('#vehicleRentalSelect');
                        if (!$select.length) return;
                        if ($select.data('select2')) {
                            $select.select2('destroy');
                        }
                        $select.select2({
                            placeholder: '-- Pilih Unit Kendaraan --',
                            width: '100%',
                            dropdownParent: $('#modalVehicleRentalDialog'),
                            templateResult: function(item) {
                                if (!item.id) return item.text;
                                const $opt = $(item.element);
                                const price = parseInt($opt.data('price') || 0, 10);
                                const stock = parseInt($opt.data('stock') || 0, 10);
                                const manageStock = $opt.data('manage-stock') == 1;

                                if (manageStock && stock <= 0) {
                                    return $(`
                                        <div class="py-1 opacity-50 cursor-not-allowed">
                                            <div class="font-semibold text-gray-500">${$opt.data('name') || item.text}</div>
                                            <div class="text-[11px] text-red-500 font-medium">❌ Stok fisik habis (0 unit)</div>
                                        </div>
                                    `);
                                }

                                const badge = manageStock ?
                                    `<span class="text-emerald-600 font-medium text-[11px]">✓ Sisa: ${stock} unit</span>` :
                                    `<span class="text-gray-400 text-[11px]">Bebas Stok</span>`;

                                return $(`
                                    <div class="py-1">
                                        <div class="flex items-center justify-between">
                                            <span class="font-semibold text-gray-900 dark:text-white">${$opt.data('name') || item.text}</span>
                                            ${badge}
                                        </div>
                                        <div class="text-[11px] text-brand-600 font-bold mt-0.5">
                                            Rp ${price.toLocaleString('id-ID')} / hari
                                        </div>
                                    </div>
                                `);
                            },
                            templateSelection: function(item) {
                                if (!item.id) return item.text || '-- Pilih Unit Kendaraan --';
                                const $opt = $(item.element);
                                const price = parseInt($opt.data('price') || 0, 10);
                                return ($opt.data('name') || item.text) + ' — Rp ' + price
                                    .toLocaleString('id-ID') + '/hari';
                            },
                            escapeMarkup: function(m) {
                                return m;
                            }
                        });

                        $select.off('change.vehicle').on('change.vehicle', function() {
                            const val = $(this).val();
                            const $opt = $(this).find(':selected');
                            const price = parseInt($opt.data('price') || 0, 10);
                            const stock = parseInt($opt.data('stock') || 0, 10);
                            const manageStock = $opt.data('manage-stock') == 1;
                            const name = $opt.data('name') || '';

                            window.dispatchEvent(new CustomEvent('vehicle-selected', {
                                detail: {
                                    id: val || '',
                                    name: name,
                                    price: price,
                                    stock: stock,
                                    manageStock: manageStock
                                }
                            }));
                        });
                    }

                    // Re-inisialisasi / sesuaikan Select2 saat modal dibuka
                    window.addEventListener('service-modal-opened', function() {
                        $('.service-select2').each(function() {
                            if (!$(this).data('select2')) {
                                initServiceSelect2($(this));
                            }
                        });
                    });

                    window.addEventListener('vehicle-modal-opened', function() {
                        initVehicleSelect2();
                    });
                });
            });
        </script>
    @endpush
@endsection
