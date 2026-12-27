<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\Transaction;
use App\Services\OrderService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Dasbor Pemilik - CopyHub')]
class AdminDashboard extends Component
{
    public ?int $restock_inventory_id = null;

    public int $restock_quantity = 500;

    public string $restock_notes = '';

    public ?string $actionSuccessMessage = null;

    public ?string $actionErrorMessage = null;

    public string $generatedSignedUrl = '';

    public function mount(): void
    {
        $this->generateSignedUrl();
        $firstItem = Inventory::first();
        if ($firstItem) {
            $this->restock_inventory_id = $firstItem->id;
        }
    }

    /**
     * Generate URL akses bertanda tangan kriptografis (Signed URL) dengan masa aktif 30 menit.
     */
    public function generateSignedUrl(): void
    {
        $this->generatedSignedUrl = URL::temporarySignedRoute(
            'queue.join',
            Carbon::now()->addMinutes(30)
        );
    }

    /**
     * Selesaikan antrean cetak.
     */
    public function completeOrder(int $orderId, OrderService $orderService): void
    {
        $order = Order::find($orderId);
        if ($order) {
            $orderService->completeOrder($order);
            $this->actionSuccessMessage = "Pesanan #{$order->order_code} ({$order->customer_name}) berhasil diselesaikan.";
            $this->actionErrorMessage = null;
        }
    }

    /**
     * Batalkan antrean cetak dengan kompensasi pengembalian stok fisik atomik.
     */
    public function cancelOrder(int $orderId, OrderService $orderService): void
    {
        $order = Order::find($orderId);
        if ($order) {
            $orderService->cancelOrder($order);
            $this->actionSuccessMessage = "Pesanan #{$order->order_code} dibatalkan. {$order->quantity} lembar dikembalikan ke inventaris.";
            $this->actionErrorMessage = null;
        }
    }

    /**
     * Tambah stok fisik bahan baku secara manual dengan rekam audit mutasi.
     */
    public function submitRestock(OrderService $orderService): void
    {
        $this->validate([
            'restock_inventory_id' => 'required|exists:inventories,id',
            'restock_quantity' => 'required|integer|min:1|max:100000',
            'restock_notes' => 'nullable|string|max:255',
        ]);

        $inventory = Inventory::findOrFail($this->restock_inventory_id);
        $orderService->restock($inventory, $this->restock_quantity, $this->restock_notes ?: null);

        $this->actionSuccessMessage = "Berhasil restock {$this->restock_quantity} {$inventory->unit} untuk {$inventory->name}.";
        $this->actionErrorMessage = null;
        $this->restock_notes = '';
    }

    public function render(): View
    {
        $inventories = Inventory::orderBy('id')->get();
        $criticalInventories = $inventories->filter(fn (Inventory $inv) => $inv->isCritical());

        $pendingOrders = Order::with('inventory')
            ->whereIn('status', ['pending', 'in_progress'])
            ->orderBy('id', 'asc')
            ->get();

        $completedOrders = Order::with('inventory')
            ->where('status', 'completed')
            ->orderBy('updated_at', 'desc')
            ->take(8)
            ->get();

        $recentTransactions = Transaction::with(['inventory', 'order'])
            ->orderBy('id', 'desc')
            ->take(10)
            ->get();

        $stats = [
            'pending_count' => $pendingOrders->count(),
            'critical_stock_count' => $criticalInventories->count(),
            'completed_today' => Order::where('status', 'completed')->whereDate('updated_at', Carbon::today())->count(),
            'total_sheets_today' => (int) Order::where('status', 'completed')->whereDate('updated_at', Carbon::today())->sum('quantity'),
        ];

        return view('livewire.admin-dashboard', [
            'inventories' => $inventories,
            'criticalInventories' => $criticalInventories,
            'pendingOrders' => $pendingOrders,
            'completedOrders' => $completedOrders,
            'recentTransactions' => $recentTransactions,
            'stats' => $stats,
        ]);
    }
}
