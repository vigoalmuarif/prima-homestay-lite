# 0002 — Meal Allowance Policy

- Status: updated (2026-11-15: uang makan berdiri sendiri, tidak memotong pesanan makan)
- Date: 2026-11-14 (Updated: 2026-11-15)
- Context: Dibutuhkan aturan tegas terkait perhitungan jatah makan (meal allowance), granularitas penerima, perlakuan kelebihan konsumsi, dan masa berlaku sisa jatah harian.
- Decision:
  1. Jatah makan berupa pagu nominal rupiah harian per orang (misal Rp 15.000/orang/hari). Total jatah per kamar dihitung berdasarkan: `allowance_amount = meal_allowance_per_person * guest_count`.
  2. Pagu uang makan berdiri sendiri sebagai fasilitas harian operasional homestay untuk tamu. Pemesanan makanan/minuman tambahan oleh tamu TIDAK memotong pagu uang makan.
  3. Setiap pemesanan makanan/minuman yang dibebankan ke kamar (charge to room) ditagihkan utuh dan penuh pada bill tamu sebagai item pesanan layanan (service order).
  4. Sisa jatah makan harian yang tidak terpakai pada hari berjalan dianggap **hangus** (tidak dapat diakumulasikan ke hari berikutnya / no carry-forward).
- Alternatives considered: Sistem paket makanan fisik tetap, voucher non-nominal, akumulasi saldo berjalan (*carry-forward*), pemotongan pagu uang makan pada pesanan kamar.
- Consequences:
  - Menu Jatah Makan merekapitulasi hak pagu jatah makan harian per kamar terisi untuk operasional dapur.
  - Seluruh pesanan makanan yang dipesan tamu tercatat sebagai transaksi layanan (`service_order`) dan ditagihkan penuh ke bill. Tidak ada lagi baris tagihan selisih `meal_excess`.
- Affected docs/schema/tests: `docs/03-business-rules.md`, `app/Actions/Billing/GenerateReservationInvoiceAction.php`, `tests/Feature/BillingAndPaymentTest.php`.

