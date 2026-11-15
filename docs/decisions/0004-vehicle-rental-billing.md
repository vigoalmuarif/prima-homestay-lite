# 0004 — Optional Vehicle Rental Billing Treatment

- Status: accepted
- Date: 2026-11-14
- Context: Tamu reservasi dapat memesan sewa kendaraan tambahan secara opsional pada form reservasi. Perlu kepastian apakah biaya sewa kendaraan ditagihkan melalui invoice homestay atau dibayar langsung oleh tamu ke pihak ketiga.
- Decision: Biaya sewa kendaraan opsional **dimasukkan dan ditagihkan ke dalam invoice tamu homestay** sebagai salah satu item tagihan resmi saat check-out.
- Alternatives considered: Biaya dibayar terpisah/langsung ke vendor kendaraan tanpa masuk invoice homestay.
- Consequences:
  - Tabel `reservation_vehicle_rentals` menghasilkan item tagihan pada `invoice_items` dengan `source_type = 'vehicle_rental'` dan `source_id = reservation_vehicle_rentals.id`.
  - Sistem menjaga relasi unik agar tagihan sewa kendaraan tidak terbit dua kali saat perubahan reservasi atau regenerasi invoice.
  - Tagihan kendaraan masuk ke dalam total piutang tamu (`grand_total`) dan dilunasi bersamaan dengan pembayaran kamar.
- Affected docs/schema/tests: `docs/03-business-rules.md`, `docs/04-database-design.md`, `docs/12-open-decisions.md`.

