<?php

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
     * Mengeksekusi pemesanan antrean warga secara tertutup dan atomik (The Atomic Closed-Loop).
     *
     * @param array{
     *     customer_name: string,
     *     inventory_id: int,
     *     quantity: int,
     *     request_payload?: ?array
     * } $data
     *
     * @throws ValidationException
     */
    public function placeOrder(array $data): Order
    {
        return DB::transaction(function () use ($data): Order {
            // 1. Kunci baris inventaris untuk mencegah race condition
            /** @var Inventory $inventory */
            $inventory = Inventory::lockForUpdate()->findOrFail($data['inventory_id']);

            // 2. Fail-Fast Guard: Cek ketersediaan stok fisik
            if ($inventory->stock_qty < $data['quantity']) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok kertas {$inventory->name} tidak mencukupi. Tersisa {$inventory->stock_qty} {$inventory->unit}.",
                ]);
            }

            $stockBefore = $inventory->stock_qty;
            $stockAfter = $stockBefore - $data['quantity'];

            // 3. Mutasi stok fisik secara langsung
            $inventory->stock_qty = $stockAfter;
            $inventory->save();

            // 4. Menerbitkan nomor antrean pesanan warga
            $order = Order::create([
                'order_code' => 'ORD-'.date('Ymd').'-'.strtoupper(bin2hex(random_bytes(2))),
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
                'notes' => "Pesanan antrean #{$order->order_code} ({$order->customer_name})",
            ]);

            return $order;
        });
    }

    /**
     * Menyelesaikan pesanan antrean yang telah dicetak.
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

            // Ubah status order
            $order->update(['status' => 'cancelled']);

            // Catat transaksi kompensasi pembatalan
            Transaction::create([
                'order_id' => $order->id,
                'inventory_id' => $inventory->id,
                'type' => 'cancellation_refund',
                'amount_changed' => $order->quantity,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'notes' => "Kompensasi pembatalan pesanan #{$order->order_code}",
            ]);
        });
    }

    /**
     * Melakukan penambahan stok fisik secara manual oleh admin/operator.
     */
    public function restock(Inventory $inventory, int $quantity, ?string $notes = null): void
    {
        DB::transaction(function () use ($inventory, $quantity, $notes): void {
            /** @var Inventory $lockedInventory */
            $lockedInventory = Inventory::lockForUpdate()->findOrFail($inventory->id);

            $stockBefore = $lockedInventory->stock_qty;
            $stockAfter = $stockBefore + $quantity;

            $lockedInventory->stock_qty = $stockAfter;
            $lockedInventory->save();

            Transaction::create([
                'order_id' => null,
                'inventory_id' => $lockedInventory->id,
                'type' => 'restock',
                'amount_changed' => $quantity,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'notes' => $notes ?? "Restock manual {$quantity} {$lockedInventory->unit}",
            ]);
        });
    }
}
