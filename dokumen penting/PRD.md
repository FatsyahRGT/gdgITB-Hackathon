# Product Requirement Document (PRD): CopyHub MVP
**Status:** Architecture Blueprint v1.0  
**Target:** Hackathon GDG & Production Deployment  
**Stack:** Laravel 13, Livewire 3, SQLite (WAL Mode), Tailwind CSS v4  

---

## 1. Executive Summary
CopyHub adalah sistem manajemen operasional fotokopi *Zero-Friction* yang mengotomatisasi antrean pelanggan dan manajemen inventaris hulu secara atomik. Sistem ini menghilangkan friksi antrean fisik di gerai fotokopi melalui pemesanan mandiri berbasis tautan bertanda tangan kriptografis (*Signed URL*), sekaligus menjamin akurasi mutasi stok kertas dan peringatan stok kritis secara *real-time*.

---

## 2. User Personas & Value Proposition

| Aktor | Kebutuhan Utama | Value Proposition |
| :--- | :--- | :--- |
| **Warga (Pelanggan)** | Akses instan via scan QR code, formulir tanpa login, kepastian nomor antrean. | *Zero-friction queueing*: pesan langsung dari ponsel tanpa perlu membuat akun atau memasang aplikasi. |
| **Pemilik Toko (Admin)** | Monitoring antrean langsung, mutasi stok otomatis, deteksi dini bahan baku habis. | *Zero-leakage inventory*: stok terpotong otomatis dengan rekam audit transaksi dan peringatan dini sebelum *stockout*. |

---

## 3. Fungsionalitas Utama (MVP Scope)

### 3.1 Public Queue Entrance (Akses Publik Tanpa Login)
- **Mekanisme Keamanan:** Akses formulir publik diamankan menggunakan Laravel *Signed URLs* (`URL::signedRoute`).
- **Input Data:** Nama pelanggan, jenis kertas/layanan (berelasi langsung dengan master inventaris), jumlah lembar, dan catatan tambahan.
- **Validasi:** Validasi input *fail-fast* melalui Laravel / Livewire Form Request Validation.

### 3.2 Atomic Inventory Hook (Pengurangan Stok Otomatis)
- Setiap pesanan yang valid langsung memotong stok di tabel `inventories`.
- Operasi dijalankan dalam satu blok `DB::transaction` untuk mencegah *race condition* atau inkonsistensi mutasi.
- Jika stok tidak mencukupi (`stock_qty < requested_qty`), transaksi langsung dibatalkan (*rollback*) dan memberikan pesan error yang jelas.

### 3.3 Resilience Dashboard (Peringatan Stok Kritis)
- Evaluasi otomatis nilai stok pasca-mutasi terhadap `threshold_limit`.
- Tampilan indikator visual kondisional (peringatan status merah) pada layar pemilik toko jika stok menyentuh atau berada di bawah ambang batas aman.
- *Real-time polling* menggunakan Livewire `wire:poll` tanpa kebutuhan server WebSocket eksternal.

### 3.4 Immutable Audit Trail (Buku Besar Mutasi)
- Setiap pesanan menghasilkan catatan mutasi pada tabel `transactions`.
- Menyimpan nilai mutasi (`amount_changed`), saldo sebelum mutasi (`stock_before`), saldo setelah mutasi (`stock_after`), serta relasi ke pesanan (`order_id`) dan inventaris (`inventory_id`).

---

## 4. Technical Constraints (Ponytail & Clean Architecture)

1. **Security:** Autentikasi publik berbasis token kriptografis *Signed URLs* bawaan framework, tanpa overhead modul user/auth untuk pelanggan.
2. **Framework Native:** Mengoptimalkan fitur standar Laravel 13 (Form Request, Eloquent, Database Transactions) tanpa dependensi pihak ketiga yang tidak esensial (YAGNI & KISS).
3. **Database:** SQLite dengan Write-Ahead Logging (WAL) untuk latensi ultra-rendah, portabilitas tinggi, dan integritas transaksi ACID lokal.
4. **Frontend Architecture:** Server-Side Rendering (SSR) berbasis Livewire 3 + Tailwind CSS v4, meminimalkan ukuran bundle JavaScript dan menghindari kompleksitas API/Inertia/SPA.
5. **Clean Code & SRP:** Pemisahan tanggung jawab yang jelas antara Presentasi (Livewire Component), Logika Bisnis (Atomic Order Handler), dan Data Persistence (Eloquent Models).

---

## 5. Success Metrics
- **Time-to-First-Order:** < 30 detik dari scan QR hingga nomor antrean diterbitkan.
- **Data Integrity:** 100% konsistensi antara jumlah lembar tercetak di pesanan dan log mutasi inventaris (0% mutasi liar).
- **Resilience:** 0% kegagalan akibat kehabisan stok mendadak berkat peringatan dini *threshold limit*.
