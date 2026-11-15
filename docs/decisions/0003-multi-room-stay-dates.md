# 0003 — Multi-Room Allocation and Stay Dates

- Status: accepted
- Date: 2026-11-14
- Context: Satu reservasi dapat mencakup lebih dari satu kamar. Perlu ditentukan apakah seluruh kamar harus memiliki tanggal check-in dan check-out yang seragam atau fleksibel.
- Decision: Dalam satu nomor reservasi, setiap kamar yang dialokasikan **dapat memiliki tanggal check-in dan check-out yang berbeda** sesuai kebutuhan tamu.
- Alternatives considered: Mengharuskan semua kamar berbagi tanggal check-in dan check-out yang sama persis di level header reservasi.
- Consequences:
  - Kolom `check_in_date` dan `check_out_date` utama wajib berada pada tabel alokasi kamar `reservation_rooms`.
  - Tabel header `reservations` menyimpan agregasi rentang tinggal (tanggal check-in paling awal dan check-out paling akhir) untuk memudahkan filter daftar reservasi.
  - Pengecekan ketersediaan dan bentrok kamar (*availability check*) dilakukan pada level `reservation_rooms` dengan interval masing-masing kamar `[check_in_date, check_out_date)`.
  - Tagihan sewa kamar dihitung per kamar berdasarkan jumlah malam masing-masing kamar.
- Affected docs/schema/tests: `docs/03-business-rules.md`, `docs/04-database-design.md`, `docs/12-open-decisions.md`.

