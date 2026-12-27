# Activity Diagram: CopyHub Order Lifecycle & Stock Resilience
**Status:** Architecture Blueprint v1.0  
**Process Flow:** Order Ingestion, Stock Decrement, Audit Logging, and Admin Management  
**Standard:** Laravel 13, Livewire 3, SQLite Atomic Engine  

---

## 1. Alur Pemesanan Antrean Publik (Public Order Placement)

Diagram ini mengilustrasikan alur aktivitas warga mulai dari pemindaian kode QR hingga penerbitan tanda terima antrean dan penanganan kesalahan saat stok habis.

```mermaid
flowchart TD
    Start([Mulai: Warga Scan QR Code]) --> ScanQR[Akses Signed URL]
    ScanQR --> CheckSignature{Signature URL Valid?}

    CheckSignature -- Tidak --> Abort403[Tampilkan Error 403: URL Tidak Valid / Kadaluwarsa] --> EndFail([Selesai])
    CheckSignature -- Ya --> LoadForm[Tampilkan Formulir Pesanan]

    LoadForm --> InputData[Warga Input: Nama, Jenis Kertas, Jumlah Lembar]
    InputData --> SubmitForm[Klik 'Antre Sekarang']
    SubmitForm --> ValidateInput{Validasi Format Input Lolos?}

    ValidateInput -- Tidak --> ShowInputError[Tampilkan Pesan Validasi Form] --> InputData
    ValidateInput -- Ya --> BeginTx[Buka Transaksi Database: DB::transaction]

    BeginTx --> LockStock[Lock Record Inventaris Terkait]
    LockStock --> CheckStock{stock_qty >= requested_qty?}

    CheckStock -- Tidak --> RollbackTx[Rollback Transaksi]
    RollbackTx --> ShowStockError[Tampilkan Error: 'Stok Kertas Tidak Mencukupi'] --> InputData

    CheckStock -- Ya --> DecrementStock[Kurangi stock_qty pada tabel inventories]
    DecrementStock --> CreateOrder[Simpan Pesanan ke tabel orders: status 'pending']
    CreateOrder --> LogTransaction[Catat Mutasi ke tabel transactions: amount_changed = -qty]
    LogTransaction --> CommitTx[Commit Transaksi Database]

    CommitTx --> RenderReceipt[Tampilkan Tanda Terima & Nomor Antrean]
    RenderReceipt --> EndSuccess([Selesai: Warga Menunggu Antrean])
```

---

## 2. Alur Manajemen Antrean & Penyelesaian Pesanan (Admin Fulfillment)

Diagram ini menggambarkan alur kerja pemilik toko dalam memproses antrean fisik dan menyelesaikan pesanan atau membatalkan pesanan dengan kompensasi pengembalian stok.

```mermaid
flowchart TD
    AdminStart([Mulai: Pemilik Toko Membuka Dashboard]) --> ViewQueue[Pantau Antrean Aktif via Livewire Dashboard]
    ViewQueue --> SelectOrder[Pilih Pesanan Masuk]

    SelectOrder --> OperatorAction{Tindakan Operator?}

    OperatorAction -- Selesaikan Pesanan --> MarkCompleted[Update status orders menjadi 'completed']
    MarkCompleted --> UpdateQueueView[Perbarui Tampilan Antrean] --> EndProcess([Selesai])

    OperatorAction -- Batalkan Pesanan --> BeginCancelTx[Buka Transaksi Database: DB::transaction]
    BeginCancelTx --> RestoreStock[Kembalikan stock_qty pada tabel inventories: +qty]
    RestoreStock --> LogRefund[Catat Mutasi Kompensasi ke transactions: type 'cancellation_refund']
    LogRefund --> UpdateCancelStatus[Update status orders menjadi 'cancelled']
    UpdateCancelStatus --> CommitCancelTx[Commit Transaksi Database]
    CommitCancelTx --> UpdateQueueView
```

---

## 3. Alur Evaluasi Ketahanan Stok (Resilience Monitoring Loop)

Diagram ini mengilustrasikan loop evaluasi ambang batas stok otomatis setiap kali terjadi transaksi.

```mermaid
flowchart TD
    Trigger([Mutasi Stok Berhasil Dicatat]) --> FetchStock[Baca stock_qty & threshold_limit Terkini]
    FetchStock --> EvaluateLimit{stock_qty <= threshold_limit?}

    EvaluateLimit -- Ya --> FlagCritical[Tetapkan Status Stok: 'CRITICAL']
    FlagCritical --> RenderAlertBanner[Tampilkan Indikator Peringatan Merah Solid di Dashboard]
    RenderAlertBanner --> NotifyAdmin[Notifikasi Siaga: Pemilik Toko Diingatkan Restock] --> EndLoop([Selesai])

    EvaluateLimit -- Tidak --> FlagNormal[Tetapkan Status Stok: 'NORMAL']
    FlagNormal --> ClearAlert[Tampilan Indikator Normal / Bersih] --> EndLoop
```
