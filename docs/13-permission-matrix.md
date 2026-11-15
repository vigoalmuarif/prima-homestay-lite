# 13 — Permission Matrix (Final RBAC: 2 Roles)

Konfigurasi otorisasi menggunakan `spatie/laravel-permission` yang disederhanakan khusus untuk **2 Role Utama**:
1. **Admin / Owner**: Memiliki seluruh wewenang penuh tanpa batas terhadap konfigurasi sistem, data master, jurnal pembatalan (void), dan analitik laba rugi.
2. **Front Desk**: Menangani operasional harian tamu, check-in/out, penagihan kamar, pemesanan layanan/makan, dan pencatatan kas operasional harian.

---

## Matriks Hak Akses & Kemampuan (Granular Permissions)

| Modul / Kemampuan | Admin | Front Desk | Keterangan & Batasan |
| :--- | :---: | :---: | :--- |
| **Dashboard Operasional** (`dashboard.view`) | **Ya** | **Ya** | Papan status kamar *real-time*, kedatangan & keberangkatan hari ini. |
| **Buku Tamu** (`master.guests.view`, `manage`) | **Ya** | **Ya** | Pencatatan profil identitas dan kontak tamu homestay. |
| **Reservasi & Booking** (`reservations.view`, `create`, `update`, `cancel`) | **Ya** | **Ya** | Pembuatan booking, pemilihan kamar, dan pembatalan sebelum check-in. |
| **Check-in & Check-out** (`reservations.check-in`, `check-out`) | **Ya** | **Ya** | Alur penerimaan tamu menginap dan penyelesaian masa tinggal. |
| **Status Fisik Kamar** (`master.rooms.update-status`) | **Ya** | **Ya** | Front Desk berhak mengubah status kamar: *Clean, Dirty, Maintenance*. |
| **Master Kamar & Tipe** (`master.rooms.manage`, `master.room-types.manage`) | **Ya** | *Hanya Lihat* | Front Desk dilarang menambah/menghapus kamar atau mengubah harga sewa & pagu makan. |
| **Katalog & Stok Layanan** (`master.services.manage`, `services.stock.adjust`) | **Ya** | *Hanya Lihat* | Penetapan harga menu layanan/laundry/rental & stock opname hanya oleh Admin. |
| **Pemesanan Layanan** (`services.usage.create`) | **Ya** | **Ya** | Front Desk mencatat pesanan kamar, laundry, dan rental kendaraan tamu. |
| **Jatah Makan** (`meals.view`, `meals.usage.create`) | **Ya** | **Ya** | Front Desk memantau kuota sarapan/makan harian dan mencatat klaim menu. |
| **Tagihan & Pembayaran Tamu** (`billing.view`, `invoice.create`, `payment.create`) | **Ya** | **Ya** | Front Desk menerbitkan faktur, menerima pembayaran (Tunai/BCA/QRIS), dan mencetak kuitansi. |
| **Pembatalan Kuitansi & Faktur (Void)** (`billing.payment.void`, `billing.invoice.void`) | **Ya** | **Tidak** | **Audit Protection**: Mencegah staf membatalkan kuitansi kasir secara sepihak. |
| **Kas Operasional (Lihat & Tambah)** (`operations.view`, `operations.create`) | **Ya** | **Ya** | Front Desk diizinkan mencatat kas masuk/keluar operasional harian homestay. |
| **Pembatalan Kas Operasional (Void)** (`operations.void`) | **Ya** | **Tidak** | Pembatalan transaksi kas operasional hanya berhak disetujui Admin. |
| **Master Kategori Kas & Metode Bayar** (`master.operations.*`, `master.payment-methods.*`) | **Ya** | **Tidak** | Konfigurasi rekening kas/bank & akun kas operasional hanya oleh Admin. |
| **Laporan & Rekapitulasi** (`reports.view`, `reports.export`) | **Ya** | **Ya (Terbatas)** | Front Desk dapat melihat & ekspor Laporan Okupansi & Layanan. Laporan Arus Kas/Laba Rugi adalah privasi Admin. |
| **Manajemen Pengguna & Password** (`users.manage`) | **Ya** | **Tidak** | Penambahan staf dan reset password pengguna dikelola Admin. |
