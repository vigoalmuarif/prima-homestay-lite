# 0001 — Database Environment

- Status: accepted
- Date: 2026-11-14
- Context: Sistem Manajemen Homestay membutuhkan database relasional dengan integritas transaksi atomik, locking baris, dan penanganan relasi keuangan yang konsisten.
- Decision: Menggunakan MySQL dengan nama basis data `prima-homestay` pada lingkungan lokal (Laragon).
- Alternatives considered: SQLite untuk lokal, PostgreSQL.
- Consequences:
  - Konfigurasi `.env` menggunakan `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=prima-homestay`, `DB_USERNAME=root`.
  - Migrasi Laravel memanfaatkan fitur constraint, foreign key, dan row locking MySQL (`FOR UPDATE`).
- Affected docs/schema/tests: `docs/04-database-design.md`, `docs/12-open-decisions.md`, `.env`.

