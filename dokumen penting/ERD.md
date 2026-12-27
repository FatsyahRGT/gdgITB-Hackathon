# Database Schema & Entity Relationship Diagram (ERD): CopyHub
**Status:** Architecture Blueprint v1.0  
**Database Engine:** SQLite 3 (WAL Mode, Foreign Key Constraints ON)  
**ORM:** Laravel 13 Eloquent  

---

## 1. Visual Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    INVENTORIES ||--o{ ORDERS : "dipesan melalui"
    INVENTORIES ||--o{ TRANSACTIONS : "mengalami mutasi pada"
    ORDERS ||--o{ TRANSACTIONS : "menghasilkan log"

    INVENTORIES {
        bigint id PK "Auto Increment"
        string name UK "Nama Kertas / Bahan (e.g., HVS A4 70gr)"
        integer stock_qty "Jumlah stok fisik saat ini (default: 0)"
        integer threshold_limit "Ambang batas stok kritis (default: 100)"
        string unit "Satuan stok (e.g., Lembar, Rim)"
        integer price_per_unit "Harga per unit / lembar (default: 0)"
        timestamp created_at
        timestamp updated_at
    }

    ORDERS {
        bigint id PK "Auto Increment"
        string order_code UK "Kode unik antrean (e.g., ORD-20261108-001)"
        string customer_name "Nama warga / pemesan"
        bigint inventory_id FK "Referensi ke inventories.id"
        integer quantity "Jumlah lembar yang dicetak"
        integer total_price "Total tagihan pesanan"
        json request_payload "Data konfigurasi tambahan (duplex, notes)"
        string status "Status pesanan: pending, in_progress, completed, cancelled"
        timestamp created_at
        timestamp updated_at
    }

    TRANSACTIONS {
        bigint id PK "Auto Increment"
        bigint order_id FK "Referensi ke orders.id (nullable jika restock manual)"
        bigint inventory_id FK "Referensi ke inventories.id"
        string type "Jenis mutasi: deduction, restock, adjustment, cancellation_refund"
        integer amount_changed "Nilai mutasi (-qty untuk potong, +qty untuk tambah)"
        integer stock_before "Saldo stok sebelum transaksi"
        integer stock_after "Saldo stok setelah transaksi"
        string notes "Catatan atau keterangan audit tambahan"
        timestamp created_at "Waktu pencatatan mutasi"
    }
```

---

## 2. Definisi Struktur Tabel (Physical Schema)

### A. Tabel `inventories`
Menyimpan master data material cetak, harga satuan, dan ambang batas peringatan operasional.

| Kolom | Tipe Data | Nullable | Default | Keterangan / Constraint |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `INTEGER` / `BIGINT` | No | Auto-inc | Primary Key |
| `name` | `VARCHAR(255)` | No | - | Unique Index (`idx_inventories_name`) |
| `stock_qty` | `INTEGER` | No | `0` | Nilai stok fisik aktif (`idx_inventories_stock_qty`) |
| `threshold_limit` | `INTEGER` | No | `100` | Ambang batas pemicu status *Critical Alert* |
| `unit` | `VARCHAR(50)` | No | `'Lembar'` | Satuan penghitungan inventaris |
| `price_per_unit` | `INTEGER` | No | `0` | Harga dasar per unit (Rupiah) |
| `created_at` | `DATETIME` | Yes | `NULL` | Waktu data dibuat |
| `updated_at` | `DATETIME` | Yes | `NULL` | Waktu terakhir data diubah |

### B. Tabel `orders`
Menyimpan data registrasi antrean publik dari warga.

| Kolom | Tipe Data | Nullable | Default | Keterangan / Constraint |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `INTEGER` / `BIGINT` | No | Auto-inc | Primary Key |
| `order_code` | `VARCHAR(50)` | No | - | Unique Index (`idx_orders_order_code`) |
| `customer_name` | `VARCHAR(255)` | No | - | Nama pemohon cetak |
| `inventory_id` | `INTEGER` / `BIGINT` | No | - | Foreign Key -> `inventories(id)` ON DELETE RESTRICT |
| `quantity` | `INTEGER` | No | - | Jumlah unit lembar yang diminta |
| `total_price` | `INTEGER` | No | `0` | Kalkulasi: `quantity * inventories.price_per_unit` |
| `request_payload` | `TEXT` / `JSON` | Yes | `NULL` | Metadata opsional format JSON |
| `status` | `VARCHAR(30)` | No | `'pending'` | Index (`idx_orders_status`). Nilai: `pending`, `completed`, `cancelled` |
| `created_at` | `DATETIME` | Yes | `NULL` | Index (`idx_orders_created_at`) |
| `updated_at` | `DATETIME` | Yes | `NULL` | Waktu pembaruan status |

### C. Tabel `transactions`
Buku besar mutasi stok yang bersifat *append-only* (tidak dapat diubah setelah dicatat).

| Kolom | Tipe Data | Nullable | Default | Keterangan / Constraint |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `INTEGER` / `BIGINT` | No | Auto-inc | Primary Key |
| `order_id` | `INTEGER` / `BIGINT` | Yes | `NULL` | Foreign Key -> `orders(id)` ON DELETE SET NULL |
| `inventory_id` | `INTEGER` / `BIGINT` | No | - | Foreign Key -> `inventories(id)` ON DELETE RESTRICT |
| `type` | `VARCHAR(30)` | No | `'deduction'` | Kategori: `deduction`, `restock`, `adjustment`, `cancellation_refund` |
| `amount_changed` | `INTEGER` | No | - | Perubahan kuantitas (negatif/positif) |
| `stock_before` | `INTEGER` | No | - | Audit snapshot saldo awal |
| `stock_after` | `INTEGER` | No | - | Audit snapshot saldo akhir |
| `notes` | `VARCHAR(255)` | Yes | `NULL` | Keterangan konteks mutasi |
| `created_at` | `DATETIME` | No | `CURRENT_TIMESTAMP` | Index (`idx_transactions_created_at`) |

---

## 3. Aturan Integritas & Kinerja (Ponytail Rules)

1. **Foreign Key Enforcement:** SQLite diwajibkan mengaktifkan `PRAGMA foreign_keys = ON;` melalui konfigurasi database Laravel untuk menjaga integritas relasional data.
2. **Indexing Strategis:**
   - Pencarian antrean aktif dioptimalkan melalui index komposit `(status, created_at)`.
   - Riwayat mutasi stok dioptimalkan melalui index pada `(inventory_id, created_at)`.
3. **Data Immutability:** Record pada tabel `transactions` dilarang untuk di-`UPDATE` atau di-`DELETE`. Segala bentuk koreksi stok wajib dilakukan melalui pencatatan mutasi baru bertipe `adjustment`.
