@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6 space-y-6">
        <!-- Hero & Welcome Bar (Clean Style) -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 md:p-6 shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800/50">
                            <span class="size-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            Operasional Aktif
                        </span>
                        <span class="text-xs text-gray-400 dark:text-gray-500">•</span>
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
                            {{ \Carbon\Carbon::now()->isoFormat('dddd, D MMMM Y') }}
                        </span>
                    </div>
                    <h1 class="text-xl md:text-2xl font-bold mt-2 text-gray-900 dark:text-white">
                        Dashboard Operasional Homestay
                    </h1>
                    <p class="text-xs md:text-sm text-gray-500 dark:text-gray-400 mt-1">
                        Pantau ketersediaan kamar, jadwal tamu tiba & pulang, serta arus kas harian secara real-time.
                    </p>
                </div>
                <!-- Quick Actions -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('reservations.create') }}"
                        class="px-4 py-2.5 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-xl transition inline-flex items-center gap-1.5 shadow-theme-xs">
                        <x-svg.plus class="w-4 h-4" />
                        Buat Reservasi Baru
                    </a>
                    <a href="{{ route('operations.cash.index') }}"
                        class="px-4 py-2.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 rounded-xl transition inline-flex items-center gap-1.5 shadow-theme-xs">
                        <x-svg.box class="w-4 h-4" />
                        Catat Kas Operasional
                    </a>
                    <a href="{{ route('meal-allowances.index') }}"
                        class="px-4 py-2.5 text-xs font-semibold text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 rounded-xl transition inline-flex items-center gap-1.5 shadow-theme-xs">
                        <x-svg.users class="w-4 h-4" />
                        Jatah Makan
                    </a>
                </div>
            </div>
        </div>

        <!-- 5 KPI Metrics Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <!-- 1. Okupansi Kamar -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Okupansi Kamar</span>
                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold {{ $occupancyRate > 70 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400' : 'bg-brand-50 text-brand-700 dark:bg-brand-950/50 dark:text-brand-400' }}">
                        {{ $occupancyRate }}%
                    </span>
                </div>
                <div class="mt-3 flex items-baseline gap-2">
                    <h3 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $occupiedCount }} <span class="text-xs font-normal text-gray-400">/ {{ $totalRooms }} Kamar</span></h3>
                </div>
                <div class="w-full bg-gray-100 dark:bg-gray-800 rounded-full h-2 mt-3 overflow-hidden">
                    <div class="bg-brand-500 h-2 rounded-full transition-all duration-500" style="width: {{ min(100, $occupancyRate) }}%"></div>
                </div>
                <div class="mt-2.5 flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400">
                    <span class="text-emerald-600 dark:text-emerald-400 font-medium">Siap: {{ $cleanCount }}</span>
                    <span class="text-amber-600 dark:text-amber-400 font-medium">Kotor: {{ $dirtyCount }}</span>
                    <span class="text-rose-600 dark:text-rose-400 font-medium">Rusak: {{ $maintenanceCount }}</span>
                </div>
            </div>

            <!-- 2. Kedatangan Hari Ini -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Tiba Hari Ini</span>
                    <div class="p-2 rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                        <x-svg.arrow-down class="size-4" />
                    </div>
                </div>
                <div class="mt-2">
                    <h3 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $arrivalsToday->count() }}</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Jadwal check-in hari ini</p>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800 text-[11px] text-blue-600 dark:text-blue-400 font-medium">
                    {{ $arrivalsToday->where('status', 'checked_in')->count() }} sudah check-in
                </div>
            </div>

            <!-- 3. Kepulangan Hari Ini -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Pulang Hari Ini</span>
                    <div class="p-2 rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400">
                        <x-svg.log-out class="size-4" />
                    </div>
                </div>
                <div class="mt-2">
                    <h3 class="text-2xl font-bold text-gray-800 dark:text-white">{{ $departuresToday->count() }}</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Jadwal check-out hari ini</p>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800 text-[11px] text-amber-600 dark:text-amber-400 font-medium">
                    {{ $departuresToday->where('status', 'checked_out')->count() }} sudah checkout
                </div>
            </div>

            <!-- 4. Piutang / Tagihan Belum Lunas -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Piutang Aktif</span>
                    <div class="p-2 rounded-xl bg-rose-50 text-rose-600 dark:bg-rose-950/50 dark:text-rose-400">
                        <x-svg.alert class="size-4" />
                    </div>
                </div>
                <div class="mt-2">
                    <h3 class="text-xl font-bold text-rose-600 dark:text-rose-400 truncate">
                        Rp {{ number_format($totalOutstanding, 0, ',', '.') }}
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Tagihan belum dilunasi</p>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <a href="{{ route('invoices.index') }}" class="text-[11px] text-brand-600 hover:text-brand-700 dark:text-brand-400 font-semibold inline-flex items-center gap-1">
                        Lihat Tagihan &rarr;
                    </a>
                </div>
            </div>

            <!-- 5. Arus Kas Bulan Ini -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Kas Bulan Ini</span>
                    <div class="p-2 rounded-xl bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400">
                        <x-svg.bar-chart class="size-4" />
                    </div>
                </div>
                <div class="mt-2">
                    <h3 class="text-xl font-bold text-gray-800 dark:text-white truncate">
                        Rp {{ number_format($monthlyRevenue + $monthlyOpsIncome, 0, ',', '.') }}
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Total pemasukan tercatat</p>
                </div>
                <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800 text-[11px] flex items-center justify-between">
                    <span class="text-gray-500 dark:text-gray-400">Keluar:</span>
                    <span class="text-rose-600 dark:text-rose-400 font-semibold">Rp {{ number_format($monthlyExpenses, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <!-- Papan Status Kamar Homestay (Room Status Board) -->
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
            <div class="flex flex-wrap items-center justify-between gap-4 mb-5 pb-4 border-b border-gray-100 dark:border-gray-800">
                <div>
                    <h3 class="text-base font-bold text-gray-900 dark:text-white">
                        Papan Status Kamar Homestay
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Indikator visual ketersediaan dan status fisik tiap unit kamar saat ini.
                    </p>
                </div>
                <!-- Legend -->
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <div class="flex items-center gap-1.5">
                        <span class="size-2.5 rounded-full bg-emerald-500"></span>
                        <span class="text-gray-600 dark:text-gray-400">Siap & Bersih</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="size-2.5 rounded-full bg-blue-600"></span>
                        <span class="text-gray-600 dark:text-gray-400">Terisi Tamu</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="size-2.5 rounded-full bg-amber-500"></span>
                        <span class="text-gray-600 dark:text-gray-400">Perlu Dibersihkan</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="size-2.5 rounded-full bg-rose-500"></span>
                        <span class="text-gray-600 dark:text-gray-400">Perbaikan</span>
                    </div>
                    <a href="{{ route('master.rooms.index') }}"
                        class="ml-2 text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">
                        Kelola Kamar &rarr;
                    </a>
                </div>
            </div>

            <!-- Grid Kamar -->
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-3.5">
                @forelse ($rooms as $room)
                    @php
                        $isOccupied = $activeReservationRooms->has($room->id);
                        $resRoom = $isOccupied ? $activeReservationRooms->get($room->id) : null;
                        $guestName = $resRoom?->reservation?->primaryGuest?->name;
                    @endphp
                    <div class="relative rounded-xl border p-3.5 transition hover:shadow-md
                        {{ $isOccupied
                            ? 'border-blue-200 bg-blue-50/50 dark:border-blue-900/50 dark:bg-blue-950/20'
                            : ($room->operational_status === 'clean'
                                ? 'border-emerald-200 bg-emerald-50/40 dark:border-emerald-900/40 dark:bg-emerald-950/20'
                                : ($room->operational_status === 'dirty'
                                    ? 'border-amber-200 bg-amber-50/50 dark:border-amber-900/50 dark:bg-amber-950/20'
                                    : 'border-rose-200 bg-rose-50/50 dark:border-rose-900/50 dark:bg-rose-950/20')) }}">
                        <div class="flex items-center justify-between">
                            <span class="text-base font-extrabold text-gray-900 dark:text-white">
                                {{ $room->room_number }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                {{ $isOccupied
                                    ? 'bg-blue-600 text-white'
                                    : ($room->operational_status === 'clean'
                                        ? 'bg-emerald-600 text-white'
                                        : ($room->operational_status === 'dirty'
                                            ? 'bg-amber-500 text-white'
                                            : 'bg-rose-600 text-white')) }}">
                                {{ $isOccupied ? 'Occupied' : ucfirst($room->operational_status) }}
                            </span>
                        </div>

                        <div class="mt-2 text-xs font-medium text-gray-700 dark:text-gray-300 truncate" title="{{ $room->roomType?->name }}">
                            {{ $room->roomType?->name ?? 'Tipe —' }}
                        </div>

                        <div class="mt-1 flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400">
                            <span>Lt. {{ $room->floor }}</span>
                            <span>Tarif: Rp {{ number_format($room->roomType?->base_price ?? 0, 0, ',', '.') }}</span>
                        </div>

                        @if ($isOccupied && $guestName)
                            <div class="mt-2.5 pt-2 border-t border-blue-200 dark:border-blue-900/50">
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">Tamu Menginap:</p>
                                <a href="{{ route('reservations.show', $resRoom->reservation_id) }}"
                                    class="text-xs font-semibold text-blue-700 dark:text-blue-400 hover:underline truncate block">
                                    {{ $guestName }}
                                </a>
                            </div>
                        @else
                            <div class="mt-2.5 pt-2 border-t border-gray-100 dark:border-gray-800 text-[11px] text-gray-400">
                                {{ $room->operational_status === 'clean' ? 'Tersedia dipesan' : ($room->operational_status === 'dirty' ? 'Menunggu housekeeping' : 'Dalam pemeliharaan') }}
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="col-span-full py-8 text-center text-gray-400 text-xs">
                        Belum ada unit kamar terdaftar. Tambahkan kamar pada menu master kamar.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Jadwal Tamu Hari Ini (Dual Column: Kedatangan & Keberangkatan) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Kedatangan Hari Ini -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100 dark:border-gray-800">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                            <x-svg.arrow-down class="size-4" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                                Kedatangan Hari Ini (Check-in)
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Tamu yang dijadwalkan tiba pada tanggal hari ini</p>
                        </div>
                    </div>
                    <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-blue-100 text-blue-700 dark:bg-blue-950/50 dark:text-blue-400">
                        {{ $arrivalsToday->count() }} Tamu
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-gray-500 border-b border-gray-100 dark:border-gray-800">
                                <th class="pb-2 font-semibold">Tamu & Reservasi</th>
                                <th class="pb-2 font-semibold">Kamar</th>
                                <th class="pb-2 font-semibold text-center">Status</th>
                                <th class="pb-2 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($arrivalsToday as $arr)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                                    <td class="py-2.5">
                                        <div class="font-bold text-gray-900 dark:text-white">
                                            {{ $arr->primaryGuest?->name ?? 'Tamu —' }}
                                        </div>
                                        <div class="text-[11px] text-gray-400">
                                            {{ $arr->reservation_number }} &bull; {{ $arr->primaryGuest?->phone ?: '—' }}
                                        </div>
                                    </td>
                                    <td class="py-2.5">
                                        @foreach ($arr->rooms as $rm)
                                            <span class="inline-block px-1.5 py-0.5 rounded bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300 font-medium text-[11px]">
                                                {{ $rm->room?->room_number }}
                                            </span>
                                        @endforeach
                                    </td>
                                    <td class="py-2.5 text-center">
                                        @if ($arr->status === 'checked_in')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400 border border-blue-200 dark:border-blue-900">
                                                Sudah Tiba
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400 border border-amber-200 dark:border-amber-900">
                                                Menunggu
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 text-right">
                                        <a href="{{ route('reservations.show', $arr) }}"
                                            class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-brand-600 hover:bg-brand-50 dark:hover:bg-brand-950/50 transition">
                                            Detail &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-gray-400">
                                        Tidak ada kedatangan tamu yang dijadwalkan hari ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Kepulangan Hari Ini -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100 dark:border-gray-800">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400">
                            <x-svg.log-out class="size-4" />
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                                Kepulangan Hari Ini (Check-out)
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Tamu yang dijadwalkan selesai menginap hari ini</p>
                        </div>
                    </div>
                    <span class="text-xs font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-950/50 dark:text-amber-400">
                        {{ $departuresToday->count() }} Tamu
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-gray-500 border-b border-gray-100 dark:border-gray-800">
                                <th class="pb-2 font-semibold">Tamu & Kamar</th>
                                <th class="pb-2 font-semibold">Status Tagihan</th>
                                <th class="pb-2 font-semibold text-center">Status</th>
                                <th class="pb-2 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($departuresToday as $dep)
                                @php
                                    $activeInvoice = $dep->invoices->whereIn('status', ['unpaid', 'partially_paid', 'paid'])->last();
                                    $isPaid = $activeInvoice && (
                                        $activeInvoice->status instanceof \BackedEnum 
                                            ? $activeInvoice->status->value === 'paid' 
                                            : $activeInvoice->status === 'paid'
                                    );
                                @endphp
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                                    <td class="py-2.5">
                                        <div class="font-bold text-gray-900 dark:text-white">
                                            {{ $dep->primaryGuest?->name ?? 'Tamu —' }}
                                        </div>
                                        <div class="text-[11px] text-gray-400">
                                            Kamar:
                                            @foreach ($dep->rooms as $rm)
                                                <strong class="text-gray-600 dark:text-gray-300">{{ $rm->room?->room_number }}</strong>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="py-2.5">
                                        @if ($isPaid)
                                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                                <x-svg.check-circle class="w-3.5 h-3.5" />
                                                Lunas
                                            </span>
                                        @elseif ($activeInvoice)
                                            <span class="text-[11px] font-semibold text-rose-600 dark:text-rose-400">
                                                Sisa: Rp {{ number_format($activeInvoice->outstanding_balance, 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="text-[11px] text-gray-400">Belum ditagih</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 text-center">
                                        @if ($dep->status === 'checked_out')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                                                Selesai
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-600 dark:bg-blue-950/50 dark:text-blue-400">
                                                Menginap
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 text-right">
                                        <a href="{{ route('reservations.show', $dep) }}"
                                            class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold text-brand-600 hover:bg-brand-50 dark:hover:bg-brand-950/50 transition">
                                            Lihat Bill &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-gray-400">
                                        Tidak ada kepulangan tamu yang dijadwalkan hari ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Aktivitas Terkini (Reservasi Terbaru & Kas Terbaru) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- 5 Reservasi Terbaru -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100 dark:border-gray-800">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                            Reservasi Terbaru
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">5 pemesanan terakhir yang masuk ke sistem</p>
                    </div>
                    <a href="{{ route('reservations.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">
                        Lihat Semua &rarr;
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-gray-500 border-b border-gray-100 dark:border-gray-800">
                                <th class="pb-2 font-semibold">No. Booking</th>
                                <th class="pb-2 font-semibold">Tamu</th>
                                <th class="pb-2 font-semibold text-center">Periode Menginap</th>
                                <th class="pb-2 font-semibold text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($recentReservations as $rsv)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                                    <td class="py-2.5">
                                        <a href="{{ route('reservations.show', $rsv) }}" class="font-bold text-brand-600 hover:underline">
                                            {{ $rsv->reservation_number }}
                                        </a>
                                    </td>
                                    <td class="py-2.5">
                                        <div class="font-semibold text-gray-900 dark:text-white">{{ $rsv->primaryGuest?->name ?? '—' }}</div>
                                        <div class="text-[11px] text-gray-400">{{ $rsv->rooms->count() }} Kamar</div>
                                    </td>
                                    <td class="py-2.5 text-center text-gray-600 dark:text-gray-300">
                                        {{ \Carbon\Carbon::parse($rsv->check_in_date)->format('d/m') }} - {{ \Carbon\Carbon::parse($rsv->check_out_date)->format('d/m/Y') }}
                                    </td>
                                    <td class="py-2.5 text-center">
                                        @php
                                            $badgeClasses = match($rsv->status) {
                                                'confirmed' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400',
                                                'checked_in' => 'bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-400',
                                                'checked_out' => 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300',
                                                'cancelled' => 'bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-400',
                                                default => 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-400'
                                            };
                                        @endphp
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $badgeClasses }}">
                                            {{ $rsv->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-gray-400">
                                        Belum ada reservasi tercatat.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 5 Transaksi Kas Terbaru -->
            <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100 dark:border-gray-800">
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                            Kas Operasional Terkini
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Pemasukan & pengeluaran kas non-tamu terbaru</p>
                    </div>
                    <a href="{{ route('operations.cash.index') }}" class="text-xs font-semibold text-brand-600 hover:text-brand-700 dark:text-brand-400">
                        Lihat Kas &rarr;
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="text-gray-500 border-b border-gray-100 dark:border-gray-800">
                                <th class="pb-2 font-semibold">Tgl / Kategori</th>
                                <th class="pb-2 font-semibold">Deskripsi</th>
                                <th class="pb-2 font-semibold text-center">Tipe</th>
                                <th class="pb-2 font-semibold text-right">Jumlah (Rp)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($recentOpsTransactions as $ops)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-white/[0.02]">
                                    <td class="py-2.5">
                                        <div class="font-bold text-gray-900 dark:text-white">
                                            {{ \Carbon\Carbon::parse($ops->transaction_date)->format('d M Y') }}
                                        </div>
                                        <div class="text-[11px] text-gray-400">
                                            {{ $ops->category?->name ?? 'Operasional' }}
                                        </div>
                                    </td>
                                    <td class="py-2.5 max-w-xs truncate text-gray-600 dark:text-gray-300" title="{{ $ops->description }}">
                                        {{ $ops->description }}
                                    </td>
                                    <td class="py-2.5 text-center">
                                        @if ($ops->transaction_type === 'income')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/50 dark:text-emerald-400">
                                                Masuk
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 dark:bg-rose-950/50 dark:text-rose-400">
                                                Keluar
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 text-right font-bold {{ $ops->transaction_type === 'income' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ $ops->transaction_type === 'income' ? '+' : '-' }} Rp {{ number_format($ops->amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="py-6 text-center text-gray-400">
                                        Belum ada transaksi kas operasional.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
