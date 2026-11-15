@php
    function terbilangRupiah($angka) {
        $angka = abs((float)$angka);
        $baca = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        $hasil = '';

        if ($angka < 12) {
            $hasil = ' ' . $baca[$angka];
        } elseif ($angka < 20) {
            $hasil = terbilangRupiah($angka - 10) . ' belas';
        } elseif ($angka < 100) {
            $hasil = terbilangRupiah(floor($angka / 10)) . ' puluh' . terbilangRupiah($angka % 10);
        } elseif ($angka < 200) {
            $hasil = ' seratus' . terbilangRupiah($angka - 100);
        } elseif ($angka < 1000) {
            $hasil = terbilangRupiah(floor($angka / 100)) . ' ratus' . terbilangRupiah($angka % 100);
        } elseif ($angka < 2000) {
            $hasil = ' seribu' . terbilangRupiah($angka - 1000);
        } elseif ($angka < 1000000) {
            $hasil = terbilangRupiah(floor($angka / 1000)) . ' ribu' . terbilangRupiah($angka % 1000);
        } elseif ($angka < 1000000000) {
            $hasil = terbilangRupiah(floor($angka / 1000000)) . ' juta' . terbilangRupiah($angka % 1000000);
        } elseif ($angka < 1000000000000) {
            $hasil = terbilangRupiah(floor($angka / 1000000000)) . ' milyar' . terbilangRupiah(fmod($angka, 1000000000));
        }

        return trim($hasil);
    }

    $terbilangText = ucwords(terbilangRupiah($payment->amount)) . ' Rupiah';
    $guest = $payment->invoice->reservation?->primaryGuest;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran #{{ $payment->payment_number }} - Prima Homestay</title>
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

        .thermal-paper {
            font-family: 'Courier New', Courier, monospace, sans-serif;
            letter-spacing: -0.2px;
        }
    </style>
</head>
<body class="bg-gray-100 text-gray-900 antialiased p-3 sm:p-6"
    x-data="{ paperWidth: '80mm' }">

    <!-- Top Toolbar (No-Print) -->
    <div class="no-print max-w-[400px] mx-auto mb-4 bg-white p-3.5 rounded-2xl shadow-sm border border-gray-200 text-xs">
        <div class="flex items-center justify-between gap-2 mb-3">
            <a href="{{ route('invoices.show', $payment->invoice) }}"
                class="inline-flex items-center gap-1 text-gray-600 hover:text-gray-900 font-medium">
                ← Kembali ke Bill
            </a>
            <span class="font-bold text-gray-700">Preview Struk Kasir</span>
        </div>
        <div class="flex items-center justify-between gap-2 border-t border-gray-100 pt-3">
            <!-- Pilihan Lebar Kertas -->
            <div class="flex items-center gap-1.5">
                <span class="text-[11px] text-gray-500">Lebar:</span>
                <button type="button" @click="paperWidth = '80mm'"
                    :class="paperWidth === '80mm' ? 'bg-brand-500 text-white font-bold' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                    class="px-2.5 py-1 rounded text-[11px] transition">
                    80 mm
                </button>
                <button type="button" @click="paperWidth = '58mm'"
                    :class="paperWidth === '58mm' ? 'bg-brand-500 text-white font-bold' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                    class="px-2.5 py-1 rounded text-[11px] transition">
                    58 mm
                </button>
            </div>
            <!-- Tombol Cetak -->
            <button onclick="window.print()"
                class="px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg shadow-sm transition flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H9v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                </svg>
                Cetak Struk
            </button>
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

        <!-- Judul Dokumen -->
        <div class="text-center">
            <span class="font-extrabold uppercase tracking-wide text-xs">BUKTI PEMBAYARAN KASIR</span>
        </div>

        @if ($payment->status->value === 'void')
            <div class="my-1.5 p-1 border border-black text-center font-bold text-[10px] uppercase tracking-wider">
                *** DIBATALKAN (VOID) ***
            </div>
        @endif

        <div class="mt-2 space-y-0.5 text-[10.5px]">
            <div class="flex justify-between">
                <span>No. Transaksi</span>
                <span class="font-bold">: {{ $payment->payment_number }}</span>
            </div>
            <div class="flex justify-between">
                <span>Waktu Bayar</span>
                <span>: {{ $payment->paid_at->format('d/m/Y H:i') }} WIB</span>
            </div>
            <div class="flex justify-between">
                <span>Kasir/Penerima</span>
                <span>: {{ $payment->receiver?->name ?? 'Kasir Homestay' }}</span>
            </div>
            <div class="flex justify-between">
                <span>No. Bill Tagihan</span>
                <span class="font-semibold">: {{ $payment->invoice->invoice_number }}</span>
            </div>
            @if ($payment->invoice->reservation)
                <div class="flex justify-between">
                    <span>No. Reservasi</span>
                    <span>: {{ $payment->invoice->reservation->reservation_number }}</span>
                </div>
            @endif
        </div>

        <div class="border-b border-dashed border-black my-1.5"></div>

        <!-- Info Tamu & Metode Bayar -->
        <div class="space-y-0.5 text-[10.5px]">
            <div class="flex justify-between">
                <span>Diterima Dari</span>
                <span class="font-bold text-end truncate max-w-[170px]">: {{ $guest?->name ?? 'Tamu Umum' }}</span>
            </div>
            <div class="flex justify-between">
                <span>Metode Pembayaran</span>
                <span class="font-bold">: {{ $payment->paymentMethod?->name ?? 'Tunai' }}</span>
            </div>
            @if ($payment->reference_number)
                <div class="flex justify-between">
                    <span>No. Referensi/Slip</span>
                    <span>: {{ $payment->reference_number }}</span>
                </div>
            @endif
            @if ($payment->notes)
                <div class="flex justify-between">
                    <span>Keterangan</span>
                    <span>: {{ $payment->notes }}</span>
                </div>
            @endif
        </div>

        <div class="border-b border-dashed border-black my-2"></div>

        <!-- Nominal Pembayaran (Highlight) -->
        <div class="text-center py-1">
            <span class="text-[10px] uppercase text-gray-700 tracking-wider block">JUMLAH DIBAYAR</span>
            <span class="text-base font-black tracking-tight block">
                Rp {{ number_format($payment->amount, 0, ',', '.') }}
            </span>
            <span class="text-[9.5px] italic text-gray-700 block mt-0.5">
                ({{ $terbilangText }})
            </span>
        </div>

        <div class="border-b border-dashed border-black my-2"></div>

        <!-- Ringkasan Status Tagihan Bill -->
        <div class="space-y-0.5 text-[10.5px]">
            <div class="flex justify-between">
                <span>Total Bill Tagihan</span>
                <span>: Rp {{ number_format($payment->invoice->grand_total, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between">
                <span>Total Telah Dibayar</span>
                <span>: Rp {{ number_format($payment->invoice->paid_amount, 0, ',', '.') }}</span>
            </div>
            <div class="flex justify-between font-bold pt-0.5">
                <span>Sisa Tagihan Bill</span>
                <span>: Rp {{ number_format($payment->invoice->outstanding_balance, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="border-b border-dashed border-black my-2"></div>

        <!-- Banner Status Pelunasan -->
        <div class="text-center py-1 font-black text-xs uppercase tracking-widest border border-dashed border-black">
            @if ($payment->invoice->outstanding_balance === 0)
                *** BILL LUNAS ***
            @else
                *** PEMBAYARAN SEBAGIAN ***
            @endif
        </div>

        <!-- Footer Struk -->
        <div class="text-center mt-3 pt-2 text-[9.5px] leading-tight space-y-1 text-gray-800">
            <p>Terima kasih atas pembayaran Anda!</p>
            <p>Prima Homestay Yogyakarta</p>
            <p class="text-[8.5px] pt-1 text-gray-600">Struk ini dicetak otomatis dari sistem kasir.</p>
        </div>

    </div>

</body>
</html>
