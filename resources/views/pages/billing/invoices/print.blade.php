<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bill Tagihan #{{ $invoice->invoice_number }} - Prima Homestay</title>
    @vite(['resources/css/app.css'])
    <style>
        /* Standar thermal printer continuous roll (80mm) */
        @media print {
            .no-print {
                display: none !important;
            }

            @page {
                size: 80mm auto;
                margin: 0;
            }

            body {
                background: #ffffff !important;
                color: #000000 !important;
                margin: 0 !important;
                padding: 4mm 3mm !important;
                width: 80mm !important;
                font-family: 'Courier New', Courier, monospace, sans-serif !important;
                font-size: 11px !important;
                line-height: 1.25 !important;
            }

            .thermal-container {
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                box-shadow: none !important;
                border: none !important;
            }
        }

        /* Screen preview styling */
        .thermal-paper {
            font-family: 'Courier New', Courier, monospace, sans-serif;
            letter-spacing: -0.2px;
        }
    </style>
</head>

<body class="bg-gray-100 text-gray-900 antialiased p-3 sm:p-6" x-data="{ paperWidth: '80mm' }">

    <!-- Top Toolbar (No-Print) -->
    <div class="no-print max-w-[400px] mx-auto mb-4 bg-white p-3.5 rounded-2xl shadow-sm border border-gray-200 text-xs">
        <div class="flex items-center justify-between gap-2 mb-3">
            <a href="{{ route('invoices.show', $invoice) }}"
                class="inline-flex items-center gap-1 text-gray-600 hover:text-gray-900 font-medium">
                ← Kembali ke Bill
            </a>
            <span class="font-bold text-gray-700">Preview Struk Thermal</span>
        </div>
        <div class="flex items-center justify-between gap-2 border-t border-gray-100 pt-3">
            <!-- Pilihan Lebar Kertas -->
            <div class="flex items-center gap-1.5">
                <span class="text-[11px] text-gray-500">Lebar:</span>
                <button type="button" @click="paperWidth = '80mm'"
                    :class="paperWidth === '80mm' ? 'bg-brand-500 text-white font-bold' :
                        'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                    class="px-2.5 py-1 rounded text-[11px] transition">
                    80 mm
                </button>
                <button type="button" @click="paperWidth = '58mm'"
                    :class="paperWidth === '58mm' ? 'bg-brand-500 text-white font-bold' :
                        'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                    class="px-2.5 py-1 rounded text-[11px] transition">
                    58 mm
                </button>
            </div>
            <!-- Tombol Cetak -->
            {{-- <button onclick="window.print()"
                class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg shadow-sm transition flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H9v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Cetak Struk
            </button> --}}
        </div>
    </div>

    <!-- Kertas Thermal Receipt Wrapper -->
    <div class="thermal-container thermal-paper mx-auto bg-white p-4 text-black text-[11px] leading-tight shadow-md border border-gray-200 transition-all duration-200"
        :style="'width: ' + paperWidth + '; max-width: ' + paperWidth + ';'">

        <!-- Header Struk Thermal -->
        <div class="text-center space-y-0.5">
            <h1 class="text-base font-black tracking-wider uppercase">PRIMA HOMESTAY</h1>
            <p class="text-[10px] leading-tight text-gray-800">Jl. Kaliurang KM 12, Sleman, Yogyakarta</p>
            <p class="text-[10px] text-gray-800">Telp/WA: +62 812-3456-7890</p>
        </div>

        <div class="border-b border-dashed border-black my-2"></div>

        <!-- Judul & Info Dokumen -->
        <div class="text-center">
            <span class="font-extrabold uppercase tracking-wide text-xs">BILL / STRUK TAGIHAN</span>
        </div>

        <div class="mt-2 space-y-0.5 text-[10.5px]">
            <div class="flex justify-between">
                <span>No. Bill</span>
                <span class="font-bold">: {{ $invoice->invoice_number }}</span>
            </div>
            <div class="flex justify-between">
                <span>Waktu Cetak</span>
                <span>: {{ now('Asia/Jakarta')->format('d/m/Y H:i') }}</span>
            </div>
            <div class="flex justify-between">
                <span>Kasir/Petugas</span>
                <span>: {{ $invoice->creator?->name ?? (auth()->user()?->name ?? 'Kasir') }}</span>
            </div>
            @if ($invoice->reservation)
                <div class="flex justify-between">
                    <span>No. Reservasi</span>
                    <span class="font-semibold">: {{ $invoice->reservation->reservation_number }}</span>
                </div>
            @endif
        </div>

        <div class="border-b border-dashed border-black my-1.5"></div>

        <!-- Info Tamu & Menginap -->
        @php
            $guest = $invoice->reservation?->primaryGuest;
            $res = $invoice->reservation;
        @endphp
        <div class="space-y-0.5 text-[10.5px]">
            <div class="flex justify-between">
                <span>Tamu</span>
                <span class="font-bold text-end truncate max-w-[170px]">: {{ $guest?->name ?? 'Tamu Umum' }}</span>
            </div>
            @if ($guest?->phone)
                <div class="flex justify-between">
                    <span>No. HP</span>
                    <span>: {{ $guest->phone }}</span>
                </div>
            @endif
            @if ($res)
                <div class="flex justify-between">
                    <span>Kamar</span>
                    <span class="font-bold text-end">
                        : @foreach ($res->rooms as $r)
                            Kamar {{ $r->room?->room_number }}@if (!$loop->last)
                                ,
                            @endif
                        @endforeach
                    </span>
                </div>
                <div class="flex justify-between">
                    <span>Inap</span>
                    <span>: {{ $res->check_in_date->format('d/m') }} - {{ $res->check_out_date->format('d/m/Y') }}
                        ({{ $res->total_nights }} mlm)</span>
                </div>
            @endif
        </div>

        <div class="border-b border-dashed border-black my-1.5"></div>

        <!-- Header Tabel Item -->
        <div class="flex justify-between font-bold text-[10.5px] uppercase">
            <span>Item / Rincian</span>
            <span>Total</span>
        </div>

        <div class="border-b border-dashed border-black my-1"></div>

        <!-- Rincian Item Tagihan -->
        <div class="space-y-1.5 text-[10.5px]">
            @forelse ($invoice->items as $item)
                <div>
                    <div class="font-bold leading-tight">
                        {{ $item->description_snapshot ?? $item->item_description }}
                    </div>
                    @if ($item->notes)
                        <div class="text-[9.5px] italic text-gray-700">
                            * {{ $item->notes }}
                        </div>
                    @endif
                    <div class="flex justify-between items-center text-[10px] mt-0.5">
                        <span class="text-gray-800">
                            {{ $item->quantity }} x Rp
                            {{ number_format($item->unit_price_snapshot ?? $item->unit_price, 0, ',', '.') }}
                            @if ($item->discount_amount > 0)
                                <span class="italic text-[9.5px]">(Disc:
                                    -{{ number_format($item->discount_amount, 0, ',', '.') }})</span>
                            @endif
                        </span>
                        <span class="font-bold">
                            Rp {{ number_format($item->line_total ?? $item->subtotal, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            @empty
                <div class="text-center py-2 italic text-gray-600">Tidak ada item tagihan terdaftar.</div>
            @endforelse
        </div>

        <div class="border-b border-dashed border-black my-2"></div>

        <!-- Kalkulasi Subtotal, Diskon & Total -->
        <div class="space-y-1 text-[10.5px]">
            <div class="flex justify-between">
                <span>Subtotal</span>
                <span>Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}</span>
            </div>
            @if (($invoice->discount_total ?? ($invoice->discount_amount ?? 0)) > 0)
                <div class="flex justify-between">
                    <span>Total Diskon</span>
                    <span>- Rp
                        {{ number_format($invoice->discount_total ?? $invoice->discount_amount, 0, ',', '.') }}</span>
                </div>
            @endif
            @if (($invoice->tax_total ?? 0) > 0)
                <div class="flex justify-between">
                    <span>Pajak</span>
                    <span>Rp {{ number_format($invoice->tax_total, 0, ',', '.') }}</span>
                </div>
            @endif
            <div class="border-b border-dashed border-black my-1"></div>
            <div class="flex justify-between items-center text-xs font-black">
                <span>TOTAL BILL</span>
                <span>Rp {{ number_format($invoice->grand_total, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="border-b border-dashed border-black my-2"></div>

        <!-- Riwayat Pembayaran / Pelunasan -->
        <div class="space-y-1 text-[10.5px]">
            <span class="font-bold uppercase tracking-wider block">Riwayat Pembayaran:</span>
            @forelse ($invoice->payments->where('status', 'completed') as $pay)
                <div class="flex justify-between text-[10px]">
                    <span>
                        {{ $pay->paid_at->format('d/m/y H:i') }} ({{ $pay->paymentMethod?->name ?? 'Tunai' }})
                    </span>
                    <span class="font-semibold">
                        Rp {{ number_format($pay->amount, 0, ',', '.') }}
                    </span>
                </div>
            @empty
                <div class="italic text-[10px] text-gray-700">Belum ada pembayaran dicatat</div>
            @endforelse

            <div class="border-b border-dashed border-black my-1"></div>

            <div class="flex justify-between font-semibold">
                <span>Total Terbayar</span>
                <span>Rp {{ number_format($invoice->paid_amount, 0, ',', '.') }}</span>
            </div>

            <div class="flex justify-between font-extrabold text-[11px] pt-0.5">
                <span>SISA TAGIHAN</span>
                <span>Rp {{ number_format($invoice->outstanding_balance, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="border-b border-dashed border-black my-2"></div>

        <!-- Banner Status Pelunasan -->
        <div class="text-center py-1 font-black text-xs uppercase tracking-widest border border-dashed border-black">
            @if ($invoice->status->value === 'paid' || $invoice->outstanding_balance === 0)
                *** LUNAS ***
            @elseif ($invoice->status->value === 'partially_paid')
                *** BELUM LUNAS (SEBAGIAN) ***
            @elseif ($invoice->status->value === 'void')
                *** DIBATALKAN (VOID) ***
            @else
                *** BELUM LUNAS ***
            @endif
        </div>

        <!-- Footer Struk -->
        <div class="text-center mt-3 pt-2 text-[9.5px] leading-tight space-y-1 text-gray-800">
            <p class="font-bold">Check-in: 14:00 WIB | Check-out: 12:00 WIB</p>
            <p>Terima kasih atas kunjungan Anda!</p>
            <p>Kritik &amp; saran: WA +62 812-3456-7890</p>
            <p class="text-[8.5px] pt-1 text-gray-600">Simpan struk ini sebagai bukti pembayaran yang sah.</p>
        </div>

    </div>

</body>

</html>
