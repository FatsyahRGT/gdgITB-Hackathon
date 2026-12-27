<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\AdminDashboard;
use App\Models\Inventory;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_renders_successfully(): void
    {
        $response = $this->get('/admin/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Antrean Aktif Saat Ini');
    }

    public function test_renders_resilience_critical_banner_when_stock_is_low(): void
    {
        Inventory::create([
            'name' => 'Kertas Kritis',
            'stock_qty' => 40,
            'threshold_limit' => 100, // stock_qty <= threshold
            'unit' => 'Lembar',
            'price_per_unit' => 300,
        ]);

        Livewire::test(AdminDashboard::class)
            ->assertSee('Peringatan Ketahanan Stok')
            ->assertSee('Kertas Kritis');
    }

    public function test_admin_can_complete_order(): void
    {
        $inventory = Inventory::create([
            'name' => 'HVS A4 70gr',
            'stock_qty' => 500,
            'threshold_limit' => 100,
            'unit' => 'Lembar',
            'price_per_unit' => 300,
        ]);

        $order = (new OrderService)->placeOrder([
            'customer_name' => 'Budi Santoso',
            'inventory_id' => $inventory->id,
            'quantity' => 10,
        ]);

        Livewire::test(AdminDashboard::class)
            ->call('completeOrder', $order->id)
            ->assertSee('berhasil diselesaikan');

        $this->assertSame('completed', $order->fresh()->status);
    }

    public function test_admin_can_cancel_order_with_stock_refund(): void
    {
        $inventory = Inventory::create([
            'name' => 'HVS A4 70gr',
            'stock_qty' => 500,
            'threshold_limit' => 100,
            'unit' => 'Lembar',
            'price_per_unit' => 300,
        ]);

        $order = (new OrderService)->placeOrder([
            'customer_name' => 'Budi Santoso',
            'inventory_id' => $inventory->id,
            'quantity' => 30,
        ]);

        $this->assertSame(470, $inventory->fresh()->stock_qty);

        Livewire::test(AdminDashboard::class)
            ->call('cancelOrder', $order->id)
            ->assertSee('dibatalkan');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(500, $inventory->fresh()->stock_qty);
    }

    public function test_admin_can_restock_inventory(): void
    {
        $inventory = Inventory::create([
            'name' => 'HVS A4 70gr',
            'stock_qty' => 100,
            'threshold_limit' => 100,
            'unit' => 'Lembar',
            'price_per_unit' => 300,
        ]);

        Livewire::test(AdminDashboard::class)
            ->set('restock_inventory_id', $inventory->id)
            ->set('restock_quantity', 400)
            ->set('restock_notes', 'Grosir Restock')
            ->call('submitRestock')
            ->assertSee('Berhasil restock 400');

        $this->assertSame(500, $inventory->fresh()->stock_qty);
        $this->assertDatabaseHas('transactions', [
            'inventory_id' => $inventory->id,
            'type' => 'restock',
            'amount_changed' => 400,
            'stock_before' => 100,
            'stock_after' => 500,
        ]);
    }
}
