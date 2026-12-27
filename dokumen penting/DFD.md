# Data Flow Diagram (DFD): CopyHub System
**Status:** Architecture Blueprint v1.0  
**Scope:** Data Flow Architecture (Level 0 & Level 1)  
**Standard:** Laravel 13, Livewire 3, SQLite Atomic Model  

---

## 1. DFD Level 0 (Context Diagram)

Diagram konteks mendefinisikan batas sistem (*system boundary*) CopyHub serta pertukaran data dengan entitas eksternal: **Warga (Pelanggan)** dan **Pemilik Toko (Admin/Operator)**.

```mermaid
flowchart LR
    Warga["Warga (Pelanggan)"]
    CopyHub["Sistem CopyHub (Core Engine)"]
    Admin["Pemilik Toko (Admin)"]

    Warga -->|"1. Akses Signed URL & Form Input (Nama, Kertas, Jml)"| CopyHub
    CopyHub -->|"2. Nomor Antrean, Status Pesanan, Feedback Validasi"| Warga

    Admin -->|"3. Data Master Stok, Nilai Ambang Batas, Aksi Selesai"| CopyHub
    CopyHub -->|"4. Real-time Queue, Peringatan Stok Kritis, Audit Mutasi"| Admin
```

### Matriks Aliran Data Konteks

| Sumber / Tujuan | Input (Data Masuk) | Output (Data Keluar) |
| :--- | :--- | :--- |
| **Warga (Pelanggan)** | Permintaan formulir via *Signed URL*, Data Pesanan (Nama, Kategori/Jenis Kertas, Jumlah Lembar, Catatan). | Tampilan formulir tervalidasi, Tanda terima antrean (*Order Code*), Notifikasi status pesanan, Pesan validasi/penolakan stok. |
| **Pemilik Toko (Admin)** | Data awal/penyesuaian stok (*Restock*), Konfigurasi batas kritis (*Threshold Limit*), Perubahan status pesanan (*Complete/Cancel*). | Daftar antrean *real-time*, Indikator stok kritis (*Critical Threshold Alert*), Buku besar riwayat mutasi (*Audit Trail*). |

---

## 2. DFD Level 1 (Process Decomposition)

Dekomposisi proses membedah sistem menjadi 4 proses inti yang berinteraksi langsung dengan 3 *data store*.

```mermaid
flowchart TD
    Warga["Warga (Pelanggan)"]
    Admin["Pemilik Toko (Admin)"]

    P1["1.0 Validasi Akses & Registrasi Pesanan"]
    P2["2.0 Eksekusi Transaksi & Pemotongan Stok Atomik"]
    P3["3.0 Evaluasi Ambang Batas & Resilience Alert"]
    P4["4.0 Manajemen Antrean & Penyelesaian Pesanan"]

    D1[("D1: inventories")]
    D2[("D2: orders")]
    D3[("D3: transactions")]

    Warga -->|"HTTP Request via Signed URL"| P1
    P1 -->|"Payload Pesanan Tervalidasi"| P2

    P2 <-->|"Check Availability & Decrement Stock"| D1
    P2 -->|"Insert Record Pesanan"| D2
    P2 -->|"Append Log Mutasi Stok"| D3
    P2 -->|"Konfirmasi Antrean (Order Code)"| Warga

    D1 -->|"Read Current Stock & Threshold"| P3
    P3 -->|"Push Status Kritis (wire:poll)"| Admin

    Admin -->|"Trigger Selesaikan Pesanan"| P4
    P4 <-->|"Update Status Order (completed)"| D2
    P4 -->|"Update Tampilan Antrean"| Admin
```

---

## 3. Spesifikasi Proses Level 1

### Proses 1.0: Validasi Akses & Registrasi Pesanan
- **Input:** Request HTTP dari warga melalui *Signed URL* (berisi token validasi waktu dan signature).
- **Logika Proses:**
  1. Verifikasi integritas kriptografis URL melalui Laravel Signed Middleware (`hasValidSignature`).
  2. Menerima data payload form (Nama Warga, ID Kertas, Jumlah Lembar).
  3. Menjalankan validasi input (aturan: required, string, integer positif).
- **Output:** DTO / Payload pesanan tervalidasi yang siap diproses secara atomik.

### Proses 2.0: Eksekusi Transaksi & Pemotongan Stok Atomik (*The Atomic Closed-Loop*)
- **Input:** Payload pesanan tervalidasi dari Proses 1.0 dan data inventaris terkini dari `D1: inventories`.
- **Logika Proses:**
  1. Membuka blok `DB::transaction`.
  2. Memeriksa ketersediaan stok kertas: jika `stock_qty < requested_qty`, batalkan transaksi dan lempar pengecualian (*Validation Exception*).
  3. Memotong stok fisik pada `D1: inventories`: `stock_qty = stock_qty - requested_qty`.
  4. Menerbitkan record antrean pada `D2: orders` dengan kode unik dan status awal `pending`.
  5. Menuliskan catatan mutasi pada `D3: transactions` (`type = deduction`, `amount_changed = -qty`, `stock_before`, `stock_after`).
  6. Commit transaksi database.
- **Output:** Konfirmasi sukses kepada warga dan data terintegrasi ke dalam 3 tabel.

### Proses 3.0: Evaluasi Ambang Batas & Resilience Alert
- **Input:** Kondisi stok terbaru pasca-mutasi dari `D1: inventories`.
- **Logika Proses:**
  1. Membandingkan `stock_qty` terhadap `threshold_limit`.
  2. Jika `stock_qty <= threshold_limit`, status inventaris diubah menjadi flag *'CRITICAL'*.
  3. Komponen Livewire dashboard mendeteksi status ini dan merender banner peringatan visual warna merah dengan kontras tinggi.
- **Output:** Notifikasi stok darurat di antarmuka pemilik toko.

### Proses 4.0: Manajemen Antrean & Penyelesaian Pesanan
- **Input:** Interaksi pemilik toko (klik "Selesaikan" atau "Batalkan") pada baris antrean tertentu.
- **Logika Proses:**
  1. Mengubah kolom `status` pada `D2: orders` dari `pending` menjadi `completed`.
  2. Apabila pesanan dibatalkan (`cancelled`), sistem memicu pengembalian stok pada `D1: inventories` dan menuliskan mutasi kompensasi di `D3: transactions` (`type = cancellation_refund`, `amount_changed = +qty`).
- **Output:** Antrean diperbarui secara reaktif pada tampilan Livewire dashboard.

---

## 4. Ringkasan Data Store (Penyimpanan Data)

| ID | Nama Data Store | Deskripsi Peran | Sifat Operasi |
| :--- | :--- | :--- | :--- |
| **D1** | `inventories` | Master stok kertas, harga, dan batas aman operasional. | Read, Update (Atomic Decrement/Increment). |
| **D2** | `orders` | Rekam pesanan masuk dan siklus hidup antrean warga. | Insert, Read, Update Status. |
| **D3** | `transactions` | Buku besar audit mutasi stok yang tidak dapat diubah (*immutable*). | Insert-Only (Append-Only Audit Trail). |
