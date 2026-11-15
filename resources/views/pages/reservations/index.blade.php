@extends('layouts.app')

@section('content')
    <div class="mx-auto max-w-(--breakpoint-2xl) p-4 md:p-6 space-y-6">
        <!-- Page Breadcrumb & Header -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl md:text-2xl font-bold text-gray-800 dark:text-white/90">
                    Daftar Reservasi Kamar
                </h2>
                <p class="text-xs md:text-sm text-gray-500 dark:text-gray-400 mt-1">
                    Kelola seluruh data booking, jadwal check-in/out, serta alokasi kamar homestay.
                </p>
            </div>
            <div>
                <a href="{{ route('reservations.create') }}"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 text-xs md:text-sm font-semibold text-white bg-brand-500 rounded-xl shadow-theme-xs hover:bg-brand-600 transition">
                    <x-svg.plus class="w-4 h-4" />
                    Buat Reservasi Baru
                </a>
            </div>
        </div>

        <!-- Flash Notifications -->
        @if (session('success'))
            <div class="p-4 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 dark:bg-emerald-950/40 dark:border-emerald-900/50 dark:text-emerald-300 flex items-center justify-between shadow-theme-xs">
                <div class="flex items-center gap-3">
                    <x-svg.check-circle class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" />
                    <span class="text-xs md:text-sm font-medium">{{ session('success') }}</span>
                </div>
            </div>
        @endif

        @if (session('info'))
            <div class="p-4 rounded-xl border border-blue-200 bg-blue-50 text-blue-800 dark:bg-blue-950/40 dark:border-blue-900/50 dark:text-blue-300 flex items-center gap-3 shadow-theme-xs">
                <x-svg.info-circle class="w-5 h-5 text-blue-600 dark:text-blue-400 shrink-0" />
                <span class="text-xs md:text-sm font-medium">{{ session('info') }}</span>
            </div>
        @endif

        <!-- Quick Filter Tabs (Check-in & Check-out Hari Ini - High Contrast Segmented Control) -->
        <div class="p-1.5 rounded-2xl border border-gray-200 bg-gray-50/80 dark:border-gray-800 dark:bg-gray-900/60 inline-flex flex-wrap items-center gap-1.5 shadow-theme-xs">
            <a href="{{ route('reservations.index', array_merge(request()->except(['filter_type', 'page']), ['filter_type' => 'all'])) }}"
                class="px-3.5 py-2 rounded-xl text-xs font-semibold transition inline-flex items-center gap-2
                {{ $filterType === 'all' || !$filterType
                    ? 'bg-brand-500 text-white shadow-theme-xs'
                    : 'text-gray-600 hover:text-gray-900 hover:bg-white dark:text-gray-400 dark:hover:text-white dark:hover:bg-gray-800' }}">
                <span>Semua Reservasi</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold
                    {{ $filterType === 'all' || !$filterType
                        ? 'bg-white/20 text-white'
                        : 'bg-gray-200/80 text-gray-700 dark:bg-gray-800 dark:text-gray-300' }}">
                    {{ $todayCounts['all'] }}
                </span>
            </a>

            <a href="{{ route('reservations.index', array_merge(request()->except(['filter_type', 'page']), ['filter_type' => 'checkin_today'])) }}"
                class="px-3.5 py-2 rounded-xl text-xs font-semibold transition inline-flex items-center gap-2
                {{ $filterType === 'checkin_today'
                    ? 'bg-brand-500 text-white shadow-theme-xs'
                    : 'text-gray-600 hover:text-gray-900 hover:bg-white dark:text-gray-400 dark:hover:text-white dark:hover:bg-gray-800' }}">
                <x-svg.arrow-down class="size-3.5 {{ $filterType === 'checkin_today' ? 'text-white' : 'text-blue-500' }}" />
                <span>Check-in Hari Ini</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold
                    {{ $filterType === 'checkin_today'
                        ? 'bg-white/20 text-white'
                        : 'bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300' }}">
                    {{ $todayCounts['checkin_today'] }}
                </span>
            </a>

            <a href="{{ route('reservations.index', array_merge(request()->except(['filter_type', 'page']), ['filter_type' => 'checkout_today'])) }}"
                class="px-3.5 py-2 rounded-xl text-xs font-semibold transition inline-flex items-center gap-2
                {{ $filterType === 'checkout_today'
                    ? 'bg-brand-500 text-white shadow-theme-xs'
                    : 'text-gray-600 hover:text-gray-900 hover:bg-white dark:text-gray-400 dark:hover:text-white dark:hover:bg-gray-800' }}">
                <x-svg.log-out class="size-3.5 {{ $filterType === 'checkout_today' ? 'text-white' : 'text-amber-500' }}" />
                <span>Check-out Hari Ini</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold
                    {{ $filterType === 'checkout_today'
                        ? 'bg-white/20 text-white'
                        : 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300' }}">
                    {{ $todayCounts['checkout_today'] }}
                </span>
            </a>

            <a href="{{ route('reservations.index', array_merge(request()->except(['filter_type', 'page']), ['filter_type' => 'staying_today'])) }}"
                class="px-3.5 py-2 rounded-xl text-xs font-semibold transition inline-flex items-center gap-2
                {{ $filterType === 'staying_today'
                    ? 'bg-brand-500 text-white shadow-theme-xs'
                    : 'text-gray-600 hover:text-gray-900 hover:bg-white dark:text-gray-400 dark:hover:text-white dark:hover:bg-gray-800' }}">
                <span class="size-2 rounded-full {{ $filterType === 'staying_today' ? 'bg-white' : 'bg-emerald-500' }}"></span>
                <span>Sedang Menginap</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold
                    {{ $filterType === 'staying_today'
                        ? 'bg-white/20 text-white'
                        : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' }}">
                    {{ $todayCounts['staying_today'] }}
                </span>
            </a>
        </div>

        <!-- Filter & Search Toolbar (Strictly using x-ui.select) -->
        <div class="rounded-2xl border border-gray-200 bg-white p-4 md:p-5 dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
            <form action="{{ route('reservations.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
                <input type="hidden" name="filter_type" value="{{ $filterType }}" />

                <!-- Search Input -->
                <div class="md:col-span-5">
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider mb-1.5">
                        Pencarian Tamu / No. Reservasi
                    </label>
                    <div class="relative">
                        <span class="absolute inset-y-0 start-0 flex items-center ps-3.5 pointer-events-none text-gray-400">
                            <x-svg.search class="w-4 h-4" />
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="Cari nomor booking, nama tamu, no. HP..."
                            class="h-10 w-full rounded-xl border border-gray-300 bg-white ps-10 pe-4 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                    </div>
                </div>

                <!-- Status Filter (x-ui.select) -->
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider mb-1.5">
                        Status Booking
                    </label>
                    <x-ui.select name="status" :defaultValue="request('status', '')">
                        <x-ui.select.trigger size="sm">
                            <x-ui.select.value placeholder="Semua Status" />
                        </x-ui.select.trigger>
                        <x-ui.select.content>
                            <x-ui.select.item value="">Semua Status</x-ui.select.item>
                            @foreach ($statuses as $st)
                                <x-ui.select.item value="{{ $st->value }}">
                                    {{ $st->label() }}
                                </x-ui.select.item>
                            @endforeach
                        </x-ui.select.content>
                    </x-ui.select>
                </div>

                <!-- Date Filter -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider mb-1.5">
                        Tanggal Menginap
                    </label>
                    <input type="date" name="date" value="{{ request('date') }}"
                        class="h-10 w-full rounded-xl border border-gray-300 bg-white px-3 text-xs text-gray-800 shadow-theme-xs outline-hidden transition focus:border-brand-500 focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                </div>

                <!-- Action Buttons -->
                <div class="md:col-span-2 flex items-center gap-2">
                    <button type="submit"
                        class="h-10 flex-1 inline-flex items-center justify-center gap-1.5 font-semibold text-xs text-white bg-brand-500 hover:bg-brand-600 rounded-xl transition shadow-theme-xs">
                        <x-svg.search class="w-4 h-4" />
                        <span>Filter</span>
                    </button>
                    @if (request()->hasAny(['search', 'status', 'date']) || ($filterType && $filterType !== 'all'))
                        <a href="{{ route('reservations.index') }}"
                            class="h-10 px-3 inline-flex items-center justify-center font-semibold text-xs text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 rounded-xl transition shadow-theme-xs"
                            title="Reset Seluruh Filter">
                            <x-svg.x class="w-3.5 h-3.5" />
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tabel Data Reservasi (Desain Ramping, Bersih, Enak Dibaca) -->
        <div class="rounded-2xl border border-gray-200 bg-white shadow-theme-xs dark:border-gray-800 dark:bg-white/[0.03] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-gray-100 bg-gray-50/75 dark:border-gray-800 dark:bg-white/[0.02]">
                            <th class="px-4 py-3.5 font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Tamu & No. Booking
                            </th>
                            <th class="px-4 py-3.5 font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Alokasi Kamar
                            </th>
                            <th class="px-4 py-3.5 font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Periode Menginap
                            </th>
                            <th class="px-4 py-3.5 font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 text-end">
                                Biaya Kamar
                            </th>
                            <th class="px-4 py-3.5 font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 text-center">
                                Status
                            </th>
                            <th class="px-4 py-3.5 font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400 text-end">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($reservations as $res)
                            @php
                                $guestName = $res->primaryGuest?->name ?? 'Tamu Anonim';
                                $words = explode(' ', trim($guestName));
                                $initials = strtoupper(substr($words[0] ?? 'G', 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
                                
                                $isCheckinToday = $res->check_in_date->isToday();
                                $isCheckoutToday = $res->check_out_date->isToday();
                                
                                $rentalsList = ($res->vehicleRentals && $res->vehicleRentals->isNotEmpty())
                                    ? $res->vehicleRentals
                                    : ($res->vehicleRental ? collect([$res->vehicleRental]) : collect());
                            @endphp
                            <tr class="hover:bg-gray-50/60 dark:hover:bg-white/[0.02] transition-colors">
                                <!-- Kolom 1: Tamu & No. Booking -->
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <div class="size-9 rounded-xl bg-brand-50 text-brand-600 dark:bg-brand-950/60 dark:text-brand-300 font-bold text-xs flex items-center justify-center shrink-0 border border-brand-100 dark:border-brand-900/50">
                                            {{ $initials }}
                                        </div>
                                        <div class="min-w-0">
                                            <a href="{{ route('reservations.show', $res) }}"
                                                class="font-bold text-gray-900 dark:text-white hover:text-brand-600 dark:hover:text-brand-400 text-sm truncate block"
                                                title="{{ $guestName }}">
                                                {{ $guestName }}
                                            </a>
                                            <div class="flex items-center gap-1.5 text-[11px] text-gray-400 dark:text-gray-500 mt-0.5">
                                                <span class="font-mono text-gray-600 dark:text-gray-400 font-medium">{{ $res->reservation_number }}</span>
                                                @if ($res->primaryGuest?->phone)
                                                    <span>&bull;</span>
                                                    <span>{{ $res->primaryGuest->phone }}</span>
                                                @endif
                                            </div>

                                            @if ($isCheckinToday && in_array($res->status->value, ['confirmed', 'pending']))
                                                <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                                                    <x-svg.arrow-down class="size-3" />
                                                    Tiba Hari Ini
                                                </span>
                                            @elseif ($isCheckoutToday && $res->status->value === 'checked_in')
                                                <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                                    <x-svg.log-out class="size-3" />
                                                    Pulang Hari Ini
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <!-- Kolom 2: Kamar & Tamu -->
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap gap-1 items-center">
                                        @foreach ($res->rooms as $alloc)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-semibold bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200 border border-gray-200/60 dark:border-gray-700"
                                                title="Tipe: {{ $alloc->room?->roomType?->name }}">
                                                {{ $alloc->room?->room_number }}
                                                <span class="text-[10px] font-normal text-gray-500 dark:text-gray-400 ml-1">({{ $alloc->guest_count }} org)</span>
                                            </span>
                                        @endforeach
                                    </div>
                                    @if ($rentalsList->isNotEmpty())
                                        <div class="mt-1 flex items-center gap-1 text-[11px] text-brand-600 dark:text-brand-400 font-medium">
                                            <span>+ Sewa {{ $rentalsList->count() }} Kendaraan</span>
                                        </div>
                                    @endif
                                </td>

                                <!-- Kolom 3: Periode Menginap -->
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    <div class="font-medium text-gray-800 dark:text-gray-200 text-xs">
                                        {{ $res->check_in_date->isoFormat('D MMM Y') }}
                                        <span class="text-gray-400 mx-0.5">&rarr;</span>
                                        {{ $res->check_out_date->isoFormat('D MMM Y') }}
                                    </div>
                                    <div class="text-[11px] text-gray-400 mt-0.5">
                                        <span class="font-semibold text-gray-600 dark:text-gray-300">{{ $res->total_nights }} Malam</span>
                                        <span>&bull; {{ $res->check_in_date->format('H:i') }} - {{ $res->check_out_date->format('H:i') }}</span>
                                    </div>
                                </td>

                                <!-- Kolom 4: Biaya Kamar -->
                                <td class="px-4 py-3.5 whitespace-nowrap text-end">
                                    <div class="font-extrabold text-gray-900 dark:text-white text-xs md:text-sm">
                                        Rp {{ number_format($res->total_room_charge, 0, ',', '.') }}
                                    </div>
                                    <div class="text-[10px] text-gray-400">Tarif kamar</div>
                                </td>

                                <!-- Kolom 5: Status -->
                                <td class="px-4 py-3.5 whitespace-nowrap text-center">
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold {{ $res->status->badgeClass() }}">
                                        {{ $res->status->label() }}
                                    </span>
                                </td>

                                <!-- Kolom 6: Aksi Cepat -->
                                <td class="px-4 py-3.5 whitespace-nowrap text-end">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if (in_array($res->status->value, ['confirmed', 'pending']))
                                            <form action="{{ route('reservations.check-in', $res) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit"
                                                    onclick="return confirm('Konfirmasi check-in tamu {{ addslashes($guestName) }} sekarang?')"
                                                    class="px-3 py-1.5 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg transition shadow-xs inline-flex items-center gap-1"
                                                    title="Proses Check-in">
                                                    <x-svg.arrow-down class="size-3.5" />
                                                    <span>Check-in</span>
                                                </button>
                                            </form>
                                        @elseif ($res->status->value === 'checked_in')
                                            <form action="{{ route('reservations.check-out', $res) }}" method="POST" class="inline">
                                                @csrf
                                                <button type="submit"
                                                    onclick="return confirm('Selesaikan check-out untuk reservasi {{ $res->reservation_number }}?')"
                                                    class="px-3 py-1.5 text-xs font-semibold text-white bg-brand-500 hover:bg-brand-600 rounded-lg transition shadow-xs inline-flex items-center gap-1"
                                                    title="Proses Check-out">
                                                    <x-svg.log-out class="size-3.5" />
                                                    <span>Check-out</span>
                                                </button>
                                            </form>
                                        @endif

                                        <a href="{{ route('reservations.show', $res) }}"
                                            class="px-2.5 py-1.5 text-xs font-semibold text-gray-700 bg-white hover:bg-gray-50 border border-gray-300 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 dark:hover:bg-gray-700/60 rounded-lg transition shadow-theme-xs"
                                            title="Buka Lembar Reservasi">
                                            Detail &rarr;
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12 text-center text-gray-400">
                                    <div class="flex flex-col items-center justify-center max-w-sm mx-auto">
                                        <div class="p-3 bg-gray-100 dark:bg-gray-800 rounded-2xl mb-3 text-gray-400">
                                            <x-svg.calendar class="size-8" />
                                        </div>
                                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Tidak ada data reservasi</p>
                                        <p class="text-xs text-gray-400 mt-1">
                                            @if ($filterType === 'checkin_today')
                                                Tidak ada tamu yang dijadwalkan check-in hari ini.
                                            @elseif ($filterType === 'checkout_today')
                                                Tidak ada tamu yang dijadwalkan check-out hari ini.
                                            @elseif ($filterType === 'staying_today')
                                                Tidak ada tamu yang sedang aktif menginap hari ini.
                                            @else
                                                Sesuaikan kata kunci pencarian atau buat pemesanan baru.
                                            @endif
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination Links -->
            @if ($reservations->hasPages())
                <div class="px-4 py-3.5 border-t border-gray-100 dark:border-gray-800">
                    {{ $reservations->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
