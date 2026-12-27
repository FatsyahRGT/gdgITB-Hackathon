# SYSTEM BLUEPRINT: COPYHUB CORE ENGINE
**Document Version:** 1.0.0 (Master Unified Architecture)  
**Classification:** Core System Architecture & Implementation Blueprint  
**Ecosystem:** Laravel 13 · Livewire 3 · SQLite (WAL Mode) · Tailwind CSS v4  
**Design Tenets:** Ponytail Principle · Clean Code & SOLID · Anti-Slop UI · Atomic Closed-Loop  

---

## 1. Executive Summary & Architectural Philosophy

CopyHub adalah sistem manajemen operasional fotokopi *Zero-Friction* yang mengotomatisasi antrean publik pelanggan dan manajemen inventaris hulu secara terpadu. Sistem ini menjembatani interaksi warga tanpa login dengan pencatatan inventaris gerai yang presisi, menghapus friksi antrean fisik di toko sekaligus mengeliminasi 100% potensi mutasi stok liar melalui mekanisme transaksi atomik tertutup (*Atomic Closed-Loop*).

### 1.1 The Ponytail Principle (Minimalist & Lean Engineering)
Mengadopsi hierarki keputusan *The Ladder*:
1. **YAGNI (You Aren't Gonna Need It):** Menghapus modul autentikasi warga, gateway pembayaran pihak ketiga yang kompleks, dan sistem antrean mikrolayanan (*microservices*).
2. **Native Platform First:** Menggunakan *Signed URLs* bawaan Laravel (`URL::signedRoute`) untuk keamanan akses form publik, serta *Request Validation* standar tanpa pustaka eksternal.
3. **Database Native SQLite:** Menggunakan SQLite berkas lokal dengan Write-Ahead Logging (WAL) untuk performa ACID berlatensi mikroskopis, portabilitas demo, dan zero network overhead.
4. **Server-Side Reactivity:** Menggunakan Livewire 3 untuk reaktivitas antarmuka tanpa overhead bundler SPA (Vue/React/Inertia).

### 1.2 Anti-Slop UI & Clean Human Interface
- **Zero Cosmetic Waste:** Bebas gradien ungu-biru buatan AI, bebas glassmorphism berlebihan, bebas bentuk pil (*pill shapes*) seragam, bebas emoji dekoratif, dan bebas angka metrik fiktif.
- **Purpose-Driven Layout:** Tampilan warga berupa *single-column mobile stack* yang selesai dalam < 3 kali ketukan. Tampilan admin berfokus pada dua keputusan operasional utama: "Pesanan apa yang harus dikerjakan sekarang?" dan "Bahan baku mana yang stoknya kritis?".

---

## 2. Product Requirements Document (PRD)

### 2.1 User Personas & Value Matrix

| Aktor | Kebutuhan Fungsional | Masalah Lapangan | Solusi CopyHub |
| :--- | :--- | :--- | :--- |
| **Warga (Pelanggan)** | Scan QR, isi jumlah lembar, dapat nomor antrean. | Menunggu lama berdiri di toko, ketidakpastian antrean. | *Zero-friction queue*: Buka tautan bertanda tangan, pesan < 30 detik dari ponsel. |
| **Pemilik Toko (Admin)** | Monitoring antrean, update status, kontrol stok. | Kehabisan kertas mendadak (*stockout*), selisih hitungan fisik. | *Atomic sync*: Stok otomatis berkurang seketika dengan alert merah saat mencapai batas aman. |

### 2.2 Lingkup Fitur Inti (MVP Scope)
1. **Public Queue Entrance:** Formulir berbasis *Signed URL* kriptografis sementara (validitas 30 menit) untuk mencegah spamming dan pemesanan ilegal.
2. **Atomic Inventory Hook:** Mutasi stok langsung pada tabel `inventories` saat pesanan diverifikasi.
3. **Resilience Dashboard:** Banner siaga merah terang kondisional jika sisa lembar fisik $\le$ ambang batas aman (`threshold_limit`).
4. **Immutable Audit Trail:** Rekam jejak permanen pada tabel `transactions` untuk setiap unit lembar yang berkurang atau bertambah.

---

## 3. Data Flow Architecture (DFD)

### 3.1 DFD Level 0 (Context Diagram)

```mermaid
flowchart LR
    Warga["Warga (Pelanggan)"]
    CoreEngine["Core Orchestrator CopyHub (Laravel 13 Engine)"]
    Admin["Pemilik Toko (Admin)"]

    Warga -->|"1. Request via Signed URL & Payload Form"| CoreEngine
    CoreEngine -->|"2. Nomor Antrean, Tanda Terima, Feedback Stok"| Warga

    Admin -->|"3. Data Master Inventaris, Nilai Batas Kritis, Aksi Selesai"| CoreEngine
    CoreEngine -->|"4. Feed Antrean Real-time, Alert Stok Kritis, Log Audit"| Admin
```

### 3.2 DFD Level 1 (Process Decomposition)

```mermaid
flowchart TD
    Warga["Warga (Pelanggan)"]
    Admin["Pemilik Toko (Admin)"]

    P1["1.0 Validasi Akses & Ingestion Form"]
    P2["2.0 Eksekusi Mutasi Stok Atomik (Closed-Loop)"]
    P3["3.0 Evaluasi Ambang Batas (Resilience Check)"]
    P4["4.0 Pengelolaan Antrean & Status Order"]

    D1[("D1: inventories")]
    D2[("D2: orders")]
    D3[("D3: transactions")]

    Warga -->|"HTTP Signed Request"| P1
    P1 -->|"Validated Payload (Nama, Kertas, Jml)"| P2

    P2 <-->|"Check Stock & Decrement (Atomic)"| D1
    P2 -->|"Insert Record Antrean"| D2
    P2 -->|"Insert Audit Log Mutasi"| D3
    P2 -->|"Tanda Terima & No. Antrean"| Warga

    D1 -->|"Read Current Stock & Threshold"| P3
    P3 -->|"Push Critical Alert (wire:poll)"| Admin

    Admin -->|"Trigger: Selesaikan Pesanan"| P4
    P4 <-->|"Update Status: completed"| D2
    P4 -->|"Update Antrean Aktif"| Admin
```

---

## 4. Database Schema & Relational Integrity (ERD)

### 4.1 Visual Entity Relationship Diagram

```mermaid
erDiagram
    INVENTORIES ||--o{ ORDERS : "dipesan melalui"
    INVENTORIES ||--o{ TRANSACTIONS : "dimutasi pada"
    ORDERS ||--o{ TRANSACTIONS : "menghasilkan audit"

    INVENTORIES {
        integer id PK "AUTOINCREMENT"
        string name UK "Nama material (e.g. HVS A4 70gr)"
        integer stock_qty "Sisa stok fisik lembar"
        integer threshold_limit "Batas minimal stok siaga"
        string unit "Satuan penghitungan (Lembar)"
        integer price_per_unit "Tarif cetak per lembar (Rupiah)"
        datetime created_at
        datetime updated_at
    }

    ORDERS {
        integer id PK "AUTOINCREMENT"
        string order_code UK "Kode unik antrean (ORD-YYYYMMDD-XXXX)"
        string customer_name "Nama warga pemesan"
        integer inventory_id FK "Relasi ke inventories.id"
        integer quantity "Jumlah lembar dicetak"
        integer total_price "Total biaya cetak"
        json request_payload "Metadata tambahan (opsional)"
        string status "pending | in_progress | completed | cancelled"
        datetime created_at
        datetime updated_at
    }

    TRANSACTIONS {
        integer id PK "AUTOINCREMENT"
        integer order_id FK "Relasi ke orders.id (nullable saat restock)"
        integer inventory_id FK "Relasi ke inventories.id"
        string type "deduction | restock | adjustment | cancellation_refund"
        integer amount_changed "Perubahan stok (-qty / +qty)"
        integer stock_before "Saldo fisik sebelum mutasi"
        integer stock_after "Saldo fisik setelah mutasi"
        string notes "Catatan audit mutasi"
        datetime created_at "Waktu pencatatan permanen"
    }
```

### 4.2 Skema Fisik SQLite & Indexing

```sql
-- D1: inventories
CREATE TABLE inventories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(255) NOT NULL UNIQUE,
    stock_qty INTEGER NOT NULL DEFAULT 0,
    threshold_limit INTEGER NOT NULL DEFAULT 100,
    unit VARCHAR(50) NOT NULL DEFAULT 'Lembar',
    price_per_unit INTEGER NOT NULL DEFAULT 0,
    created_at DATETIME NULL,
    updated_at DATETIME NULL
);
CREATE INDEX idx_inventories_stock_qty ON inventories (stock_qty);

-- D2: orders
CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_code VARCHAR(50) NOT NULL UNIQUE,
    customer_name VARCHAR(255) NOT NULL,
    inventory_id INTEGER NOT NULL REFERENCES inventories(id) ON DELETE RESTRICT,
    quantity INTEGER NOT NULL,
    total_price INTEGER NOT NULL DEFAULT 0,
    request_payload TEXT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'pending',
    created_at DATETIME NULL,
    updated_at DATETIME NULL
);
CREATE INDEX idx_orders_status_created ON orders (status, created_at);

-- D3: transactions (Append-Only Audit Ledger)
CREATE TABLE transactions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NULL REFERENCES orders(id) ON DELETE SET NULL,
    inventory_id INTEGER NOT NULL REFERENCES inventories(id) ON DELETE RESTRICT,
    type VARCHAR(30) NOT NULL DEFAULT 'deduction',
    amount_changed INTEGER NOT NULL,
    stock_before INTEGER NOT NULL,
    stock_after INTEGER NOT NULL,
    notes VARCHAR(255) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_transactions_inventory ON transactions (inventory_id, created_at);
```

---

## 5. Entity Function Diagram (EFD) & Logic Mapping

### 5.1 Matriks Pemetaan Entitas vs Metode

| Entitas | Metode Teknis | Peran Arsitektur | Keterangan Operasional |
| :--- | :--- | :--- | :--- |
| **Order** | `validateSignedUrl(Request $request)` | Security Guard | Memvalidasi integritas HMAC token pada URL publik warga. |
| **Order** | `validateStock(int $invId, int $qty)` | Domain Guard | Evaluasi fail-fast ketersediaan stok fisik sebelum lock. |
| **Order** | `placeOrder(array $data)` | Atomic Command | Eksekusi transaksi atomik pemotongan stok & pendaftaran antrean. |
| **Order** | `complete(int $orderId)` | State Command | Transisi status antrean menjadi `completed`. |
| **Order** | `cancel(int $orderId)` | Rollback Command | Transisi status menjadi `cancelled` dan trigger kompensasi stok. |
| **Inventory** | `decrement(int $qty)` | Mutation Command | Pemotongan saldo fisik dalam transaksi aman. |
| **Inventory** | `increment(int $qty)` | Restock Command | Penambahan saldo fisik (restock atau refund pembatalan). |
| **Inventory** | `isCritical(): bool` | Domain Query | `stock_qty <= threshold_limit` (evaluasi status bahaya). |
| **Transaction**| `record(array $mutationData)` | Ledger Command | Menulis log buku besar mutasi yang bersifat immutable. |
| **Dashboard** | `renderQueue()` | Livewire Query | Polling data antrean aktif setiap 5 detik (`wire:poll.5s`). |
| **Dashboard** | `renderAlerts()` | Livewire Evaluator | Merender banner merah darurat jika ada bahan baku berkondisi kritis. |

---

## 6. The Atomic Closed-Loop Engine (Spesifikasi Eksekusi)

*The Atomic Closed-Loop Engine* menjamin bahwa seluruh mutasi inventaris dan penerbitan pesanan dieksekusi secara atomik dalam satu transaksi database tunggal. Tidak ada mutasi stok yang terjadi tanpa log transaksi, dan tidak ada pesanan yang terbit jika stok tidak mencukupi.

```mermaid
sequenceDiagram
    autonumber
    actor Warga as Warga
    participant Form as PublicOrderForm (Livewire)
    participant Engine as OrderService
    participant DB as SQLite Engine
    actor Admin as Pemilik Toko

    Warga->>Form: Kirim Form Pesanan (Nama, Kertas, Lembar)
    Form->>Engine: placeOrder(Payload)

    activate Engine
    Engine->>DB: DB::transaction(callback)
    activate DB
    Engine->>DB: SELECT * FROM inventories WHERE id = ? FOR UPDATE
    
    alt Sisa Stok Kurang (stock_qty < quantity)
        Engine-->>Form: Lempar ValidationException("Stok tidak mencukupi")
        DB-->>Engine: Rollback Otomatis
        deactivate DB
        Form-->>Warga: Tampilkan Feedback Merah: "Stok kertas tidak mencukupi"
    else Sisa Stok Cukup (stock_qty >= quantity)
        activate DB
        Engine->>DB: UPDATE inventories SET stock_qty = stock_qty - qty
        Engine->>DB: INSERT INTO orders (...)
        Engine->>DB: INSERT INTO transactions (amount_changed = -qty, stock_before, stock_after, ...)
        DB-->>Engine: Commit Sukses
        deactivate DB
        Engine-->>Form: Return Order Model
        deactivate Engine
        Form-->>Warga: Tampilkan Layar Tanda Terima (No. Antrean)
    end

    Note over Admin, DB: Polling Reaktif (wire:poll.5s)
    Admin->>DB: Query Active Queue & Inventory Status
    DB-->>Admin: Render Antrean Baru & Update Status Kritis
```

### 6.1 Implementasi Layanan Inti (`App\Services\OrderService.php`)

```php
declare(strict_types=1);

namespace App\Services;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class OrderService
{
    /**
     * Mengeksekusi pemesanan antrean warga secara tertutup dan atomik.
     *
     * @param array{customer_name: string, inventory_id: int, quantity: int, request_payload?: ?array} $data
     * @throws ValidationException
     */
    public function placeOrder(array $data): Order
    {
        return DB::transaction(function () use ($data): Order {
            // 1. Kunci baris inventaris untuk integritas data
            /** @var Inventory $inventory */
            $inventory = Inventory::lockForUpdate()->findOrFail($data['inventory_id']);

            // 2. Fail-Fast Guard
            if ($inventory->stock_qty < $data['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok kertas {$inventory->name} tidak mencukupi. Tersisa {$inventory->stock_qty} {$inventory->unit}.",
                ]);
            }

            $stockBefore = $inventory->stock_qty;
            $stockAfter = $stockBefore - $data['quantity'];

            // 3. Mutasi stok fisik
            $inventory->stock_qty = $stockAfter;
            $inventory->save();

            // 4. Catat antrean publik
            $order = Order::create([
                'order_code' => 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2))),
                'customer_name' => trim($data['customer_name']),
                'inventory_id' => $inventory->id,
                'quantity' => $data['quantity'],
                'total_price' => $data['quantity'] * $inventory->price_per_unit,
                'request_payload' => $data['request_payload'] ?? null,
                'status' => 'pending',
            ]);

            // 5. Pencatatan buku besar mutasi (Immutable Audit Trail)
            Transaction::create([
                'order_id' => $order->id,
                'inventory_id' => $inventory->id,
                'type' => 'deduction',
                'amount_changed' => -$data['quantity'],
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'notes' => "Pesanan {$order->order_code} ({$order->customer_name})",
            ]);

            return $order;
        });
    }

    /**
     * Menyelesaikan pesanan antrean.
     */
    public function completeOrder(Order $order): void
    {
        $order->update(['status' => 'completed']);
    }

    /**
     * Membatalkan pesanan antrean dengan pengembalian stok kompensasi.
     */
    public function cancelOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            if ($order->status === 'cancelled') {
                return;
            }

            /** @var Inventory $inventory */
            $inventory = Inventory::lockForUpdate()->findOrFail($order->inventory_id);

            $stockBefore = $inventory->stock_qty;
            $stockAfter = $stockBefore + $order->quantity;

            // Restorasi stok fisik
            $inventory->stock_qty = $stockAfter;
            $inventory->save();

            // Update status
            $order->update(['status' => 'cancelled']);

            // Mutasi audit pengembalian
            Transaction::create([
                'order_id' => $order->id,
                'inventory_id' => $inventory->id,
                'type' => 'cancellation_refund',
                'amount_changed' => $order->quantity,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'notes' => "Kompensasi pembatalan order #{$order->order_code}",
            ]);
        });
    }
}
```

---

## 7. Process Lifecycle & State Machine (Activity Diagrams)

### 7.1 Alur Siklus Pemesanan Publik

```mermaid
flowchart TD
    A([Start: Scan QR Code]) --> B[Akses Endpoint Signed URL]
    B --> C{Signature Valid?}
    C -- Tidak --> D[Error 403: Forbidden / Link Expired] --> E([End])
    C -- Ya --> F[Render Formulir Antrean]
    F --> G[Input: Nama, Jenis Kertas, Jml Lembar]
    G --> H[Submit: Antre Sekarang]
    H --> I{Validasi Input Lolos?}
    I -- Tidak --> J[Render Error Form] --> G
    I -- Ya --> K[Buka DB::transaction]
    K --> L{stock_qty >= quantity?}
    L -- Tidak --> M[Rollback & Throw Exception] --> N[Render Error Stok Habis] --> G
    L -- Ya --> O[Potong stock_qty]
    O --> P[Insert orders status: pending]
    P --> Q[Insert transactions: deduction]
    Q --> R[Commit Transaksi]
    R --> S[Render Tanda Terima & No. Antrean]
    S --> T([End: Selesai])
```

### 7.2 Siklus Hidup Status Pesanan (*Order States*)

```mermaid
stateDiagram-v2
    [*] --> pending: Order Created via Signed URL
    pending --> in_progress: Dipanggil / Sedang Dicetak
    in_progress --> completed: Cetakan Selesai & Diterima
    pending --> cancelled: Dibatalkan (Stok Dikembalikan)
    in_progress --> cancelled: Dibatalkan Darurat (Stok Dikembalikan)
    completed --> [*]
    cancelled --> [*]
```

---

## 8. UI/UX Specifications (Anti-Slop Standard)

### 8.1 Standar Desain
1. **Palet Warna Fungsional:**
   - Latar Belakang: `bg-zinc-50` / `bg-white` (bersih, konsisten, netral).
   - Tipografi: `text-zinc-900` (kontras utama $\ge 12:1$) dan `text-zinc-600` (keterangan sekunder).
   - Aksi Primer: `bg-zinc-900` teks `text-white` dengan radius `rounded-lg`.
   - Siaga Kritis (*Critical Alert*): `bg-red-600 text-white` solid tanpa animasi pendaran (*no looping glow/pulse*).
2. **Citizen Form Experience:**
   - *Viewport:* Khusus dioptimalkan untuk mobile layar sentuh (`w-full max-w-md mx-auto`).
   - Ukuran Tombol & Input: Tinggi $\ge 44\text{px}$ untuk mematuhi pedoman aksesibilitas sentuhan.
   - Selesai dalam $\le 3$ interaksi: Pilih Kertas $\rightarrow$ Ketik Lembar $\rightarrow$ Klik "Antre Sekarang".
3. **Owner Operational Dashboard:**
   - Bagian Atas: Banner merah darurat (hanya muncul saat ada stok kritis).
   - Bagian Tengah: Tabel antrean aktif dengan aksi cepat tombol "Selesaikan" (`wire:click="completeOrder({{ $order->id }})"`).
   - Bagian Bawah: Ringkasan stok fisik lembar kertas aktif.

---

## 9. Konfigurasi Lingkungan Teknis (Laravel 13 & SQLite WAL)

### 9.1 Konfigurasi Database SQLite (`config/database.php` / `.env`)
Untuk memaksimalkan integritas *Atomic Closed-Loop* dan performa konkurensi:

```env
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite
```

Pengaturan pragma SQLite yang wajib diaktifkan pada koneksi:
```sql
PRAGMA foreign_keys = ON;
PRAGMA journal_mode = WAL;
PRAGMA synchronous = NORMAL;
PRAGMA busy_timeout = 5000;
```

### 9.2 Route Definition & Signed URLs (`routes/web.php`)

```php
use App\Livewire\PublicOrderForm;
use App\Livewire\AdminDashboard;
use Illuminate\Support\Facades\Route;

// Akses Publik Warga dengan Perlindungan Signed URL
Route::get('/queue/join', PublicOrderForm::class)
    ->name('queue.join')
    ->middleware('signed');

// Konsol Pemilik Toko
Route::get('/admin/dashboard', AdminDashboard::class)
    ->name('admin.dashboard');
```

---

## 10. Matriks Kepatuhan Prinsip Rekayasa

| Prinsip | Implementasi Teknis di CopyHub | Evaluasi Kepatuhan |
| :--- | :--- | :--- |
| **Ponytail Principle** | Tanpa dependensi pihak ketiga, SQLite lokal, validasi native, < 10 file arsitektur. | **100% COMPLIANT** |
| **Clean Code & SOLID** | `OrderService` memiliki tanggung jawab tunggal, Model Eloquent murni menangani relasi & data. | **100% COMPLIANT** |
| **Anti-Slop UI** | Menghapus gradien AI, emoji, dan grafik palsu. Palet Zinc/Red dengan kontras WCAG AA. | **100% COMPLIANT** |
| **Atomic Closed-Loop** | Transaksi DB `orders` + `inventories` + `transactions` terkunci dalam satu siklus atomik. | **100% COMPLIANT** |
