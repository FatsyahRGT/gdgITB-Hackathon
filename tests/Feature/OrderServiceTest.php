<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\Transaction;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OrderServiceTest extends TestCase
{
    use RefreshDatabase;

    private OrderService $orderService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->orderService = new OrderService;
    }

    public function test_can_place_order_with_atomic_closed_loop(): void
    {
        $inventory = Inventory::create([
            'name' => 'HVS A4 70gr',
            'stock_qty' => 500,
            'threshold_limit' => 100,
            'unit' => 'Lembar',
            'price_per_unit' => 300,
        ]);

        $order = $this->orderService->placeOrder([
            'customer_name' => 'Budi Santoso',
            'inventory_id' => $inventory->id,
            'quantity' => 50,
            'request_payload' => ['notes' => 'Dupleks'],
        ]);

        // 1. Verify Order creation
        $this->assertInstanceOf(Order::class, $order);
        $this->assertStringStartsWith('ORD-', $order->order_code);
        $this->assertSame('Budi Santoso', $order->customer_name);
        $this->assertSame(50, $order->quantity);
        $this->assertSame(15000, $order->total_price);
        $this->assertSame('pending', $order->status);

        // 2. Verify Atomic Stock Decrement on Inventory
        $inventory->refresh();
        $this->assertSame(450, $inventory->stock_qty);

        // 3. Verify Immutable Transaction Audit Log
        $this->assertDatabaseHas('transactions', [
            'order_id' => $order->id,
            'inventory_id' => $inventory->id,
            'type' => 'deduction',
            'amount_changed' => -50,
            'stock_before' => 500,
            'stock_after' => 450,
        ]);
    }

    public function test_fails_fast_and_rolls_back_when_stock_is_insufficient(): void
    {
        $inventory = Inventory::create([
            'name' => 'HVS F4 70gr',
            'stock_qty' => 30,
            'threshold_limit' => 50,
            'unit' => 'Lembar',
            'price_per_unit' => 350,
        ]);

        $this->expectException(ValidationException::class);

        try {
            $this->orderService->placeOrder([
                'customer_name' => 'Siti Aminah',
                'inventory_id' => $inventory->id,
                'quantity' => 100, // melebihi sisa 30
            ]);
        } finally {
            // Verify Rollback: inventory stock unchanged, no orders, no transaction logs
            $inventory->refresh();
            $this->assertSame(30, $inventory->stock_qty);
            $this->assertSame(0, Order::count());
            $this->assertSame(0, Transaction::count());
        }
    }

    public function test_can_complete_order(): void
    {
        $inventory = Inventory::create([
            'name' => 'HVS A4 80gr',
            'stock_qty' => 200,
            'threshold_limit' => 50,
            'unit' => 'Lembar',
            'price_per_unit' => 500,
        ]);

        $order = $this->orderService->placeOrder([
            'customer_name' => 'Rahmat Hidayat',
            'inventory_id' => $inventory->id,
            'quantity' => 20,
        ]);

        $this->orderService->completeOrder($order);
        $order->refresh();

        $this->assertSame('completed', $order->status);
    }

    public function test_can_cancel_order_with_atomic_refund_compensation(): void
    {
        $inventory = Inventory::create([
            'name' => 'Cover Buffalo',
            'stock_qty' => 100,
            'threshold_limit' => 20,
            'unit' => 'Lembar',
            'price_per_unit' => 1500,
        ]);

        $order = $this->orderService->placeOrder([
            'customer_name' => 'Dewi Lestari',
            'inventory_id' => $inventory->id,
            'quantity' => 25,
        ]);

        $inventory->refresh();
        $this->assertSame(75, $inventory->stock_qty);

        // Cancel the order
        $this->orderService->cancelOrder($order);

        $order->refresh();
        $inventory->refresh();

        $this->assertSame('cancelled', $order->status);
        $this->assertSame(100, $inventory->stock_qty);

        // Verify compensation transaction audit record
        $this->assertDatabaseHas('transactions', [
            'order_id' => $order->id,
            'inventory_id' => $inventory->id,
            'type' => 'cancellation_refund',
            'amount_changed' => 25,
            'stock_before' => 75,
            'stock_after' => 100,
        ]);
    }

    public function test_resilience_is_critical_flag(): void
    {
        $inventory = Inventory::create([
            'name' => 'Kertas A4',
            'stock_qty' => 100,
            'threshold_limit' => 100,
            'unit' => 'Lembar',
            'price_per_unit' => 300,
        ]);

        $this->assertTrue($inventory->isCritical(), 'Stock exactly at threshold should trigger critical status');

        $inventory->update(['stock_qty' => 50]);
        $this->assertTrue($inventory->isCritical(), 'Stock below threshold should trigger critical status');

        $inventory->update(['stock_qty' => 150]);
        $this->assertFalse($inventory->isCritical(), 'Stock above threshold should be normal');
    }
}
