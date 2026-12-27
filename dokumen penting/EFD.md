# Entity Function Diagram (EFD): CopyHub Logic & Method Mapping
**Status:** Architecture Blueprint v1.0  
**Pattern:** Clean Domain Service & Atomic Closed-Loop Engine  
**Framework:** Laravel 13 & Livewire 3  

---

## 1. Pemetaan Entitas terhadap Fungsi Sistem (Method Mapping)

Entity Function Diagram memetakan interaksi fungsional antara entitas sistem dengan metode operasional yang mengeksekusi logika bisnis inti.

| Entitas Target | Metode / Fungsi Sistem | Tipe Akses | Deskripsi & Tanggung Jawab Operasional |
| :--- | :--- | :--- | :--- |
| **Order** | `validateSignedUrl(Request $request)` | Guard | Memverifikasi keabsahan tanda tangan kriptografis URL sebelum membuka form. |
| **Order** | `validateStock(int $inventoryId, int $qty)` | Guard / Query | Memastikan ketersediaan stok fisik mencukupi sebelum memproses pesanan. |
| **Order** | `storeOrder(array $validatedData)` | Command | Menyimpan data antrean baru dengan kode pesanan unik berstatus `pending`. |
| **Order** | `completeOrder(int $orderId)` | Command | Mengubah status pesanan menjadi `completed` saat cetakan selesai diproses. |
| **Order** | `cancelOrder(int $orderId)` | Command | Membatalkan pesanan serta memicu pengembalian stok kompensasi. |
| **Inventory** | `decrementStock(int $inventoryId, int $qty)` | Command | Mengurangi kuantitas stok fisik secara atomik di bawah penguncian baris (*row lock*). |
| **Inventory** | `incrementStock(int $inventoryId, int $qty)` | Command | Menambah kuantitas stok fisik (saat restock manual atau kompensasi pembatalan). |
| **Inventory** | `checkThreshold(): bool` | Query / Evaluator | Memeriksa apakah `stock_qty <= threshold_limit` untuk menetapkan flag status. |
| **Inventory** | `isCritical(): bool` | Accessor | Mengembalikan boolean kondisi kritis untuk kebutuhan rendering antarmuka. |
| **Transaction**| `recordMutation(array $auditPayload)` | Command | Menulis log buku besar mutasi stok secara permanen (*immutable log*). |
| **Dashboard** | `renderQueue()` | Presentation | Mengambil daftar antrean aktif secara reaktif melalui Livewire (`wire:poll`). |
| **Dashboard** | `renderAlerts()` | Presentation | Merender indikator peringatan stok kritis berdasarkan hasil `checkThreshold()`. |

---

## 2. Arsitektur "The Atomic Closed-Loop"

*The Atomic Closed-Loop* adalah pola transaksi tertutup yang mengikat aksi pemesanan pelanggan dengan mutasi inventaris dan pencatatan audit dalam satu siklus atomik tanpa celah kebocoran data.

```mermaid
sequenceDiagram
    autonumber
    actor Warga as Warga (Pelanggan)
    participant UI as PublicOrderForm (Livewire)
    participant Engine as OrderService (Atomic Engine)
    participant DB as SQLite Database
    participant Admin as Admin Dashboard (Livewire)

    Warga->>UI: Submit Pesanan (Nama, Kertas, Jumlah)
    UI->>Engine: processOrder(OrderDTO)
    
    rect rgb(240, 248, 255)
        note over Engine, DB: Membuka DB::transaction()
        Engine->>DB: SELECT stock_qty, threshold_limit FROM inventories WHERE id = ? FOR UPDATE
        
        alt Stok Tidak Cukup (stock_qty < qty)
            Engine-->>UI: Throw InsufficientStockException (Rollback)
            UI-->>Warga: Tampilkan Pesan Error: "Stok Tidak Mencukupi"
        else Stok Cukup (stock_qty >= qty)
            Engine->>DB: UPDATE inventories SET stock_qty = stock_qty - qty
            Engine->>DB: INSERT INTO orders (order_code, customer_name, quantity, status)
            Engine->>DB: INSERT INTO transactions (inventory_id, order_id, amount_changed, stock_before, stock_after)
            Engine->>DB: Evaluasi status: stock_qty <= threshold_limit
            Engine->>DB: Commit Transaksi
        end
    end

    Engine-->>UI: Return OrderConfirmed (Order Code)
    UI-->>Warga: Tampilkan Tanda Terima Antrean
    
    opt Real-time Polling (wire:poll.5s)
        Admin->>DB: Query pending orders & critical stock
        DB-->>Admin: Render Red Alert Banner (jika kritis) & Antrean Baru
    end
```

---

## 3. Spesifikasi Logika Bisnis (Service Specification)

Implementasi inti *Atomic Closed-Loop* dienkapsulasi ke dalam kelas layanan bersih (*Single Responsibility Principle*):

```php
namespace App\Services;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    /**
     * Memproses pesanan secara atomik, aman, dan tertutup.
     */
    public function placeOrder(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            // 1. Lock data inventaris untuk mencegah race condition
            $inventory = Inventory::lockForUpdate()->findOrFail($data['inventory_id']);

            // 2. Fail-Fast Guard: Validasi ketersediaan stok
            if ($inventory->stock_qty < $data['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok kertas {$inventory->name} tidak mencukupi (Tersisa: {$inventory->stock_qty} {$inventory->unit}).",
                ]);
            }

            $stockBefore = $inventory->stock_qty;
            $stockAfter = $stockBefore - $data['quantity'];

            // 3. Mutasi stok fisik
            $inventory->stock_qty = $stockAfter;
            $inventory->save();

            // 4. Menerbitkan nomor antrean pesanan
            $order = Order::create([
                'order_code' => 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2))),
                'customer_name' => $data['customer_name'],
                'inventory_id' => $inventory->id,
                'quantity' => $data['quantity'],
                'total_price' => $data['quantity'] * $inventory->price_per_unit,
                'request_payload' => $data['request_payload'] ?? null,
                'status' => 'pending',
            ]);

            // 5. Pencatatan audit trail (Immutable Ledger)
            Transaction::create([
                'order_id' => $order->id,
                'inventory_id' => $inventory->id,
                'type' => 'deduction',
                'amount_changed' => -$data['quantity'],
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'notes' => "Pemesanan antrean #{$order->order_code} oleh {$order->customer_name}",
            ]);

            return $order;
        });
    }
}
```

---

## 4. Resilience Alert Rules (Aturan Ketahanan Operasional)

1. **Threshold Evaluation:** Evaluasi dijalankan otomatis setiap kali `stock_qty` mengalami mutasi.
2. **Definisi Kondisi Kritis:** `isCritical = ($stock_qty <= $threshold_limit)`.
3. **Respon Sistem:**
   - Komponen antarmuka admin menampilkan lencana status warna merah solid tanpa animasi loop yang berlebihan (*Anti-Slop standard*).
   - Sistem tetap mengizinkan transaksi selama `stock_qty >= requested_qty`, namun memperingatkan operator bahwa suplai kertas segera habis.
