<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Inventory;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Antrean Pelanggan - CopyHub')]
class PublicOrderForm extends Component
{
    public string $customer_name = '';

    public ?int $inventory_id = null;

    public int $quantity = 1;

    public string $notes = '';

    public bool $isSubmitted = false;

    public ?Order $submittedOrder = null;

    public ?string $errorMessage = null;

    /**
     * @return array<string, string>
     */
    protected function rules(): array
    {
        return [
            'customer_name' => 'required|string|min:2|max:100',
            'inventory_id' => 'required|integer|exists:inventories,id',
            'quantity' => 'required|integer|min:1|max:10000',
            'notes' => 'nullable|string|max:255',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'customer_name.required' => 'Nama pemesan wajib diisi.',
            'customer_name.min' => 'Nama pemesan minimal 2 karakter.',
            'inventory_id.required' => 'Silakan pilih jenis kertas.',
            'quantity.required' => 'Jumlah lembar wajib diisi.',
            'quantity.min' => 'Jumlah lembar minimal 1.',
        ];
    }

    public function mount(): void
    {
        // Default pilih jenis kertas pertama yang tersedia
        $firstItem = Inventory::where('stock_qty', '>', 0)->first();
        if ($firstItem) {
            $this->inventory_id = $firstItem->id;
        }
    }

    /**
     * Hitung total estimasi biaya pesanan.
     */
    public function getEstimatedTotalProperty(): int
    {
        if (! $this->inventory_id || $this->quantity < 1) {
            return 0;
        }

        $item = Inventory::find($this->inventory_id);

        return $item ? $this->quantity * $item->price_per_unit : 0;
    }

    /**
     * Eksekusi pendaftaran antrean (The Atomic Closed-Loop).
     */
    public function submitOrder(OrderService $orderService): void
    {
        $this->errorMessage = null;
        $validated = $this->validate();

        try {
            $order = $orderService->placeOrder([
                'customer_name' => $validated['customer_name'],
                'inventory_id' => (int) $validated['inventory_id'],
                'quantity' => (int) $validated['quantity'],
                'request_payload' => ! empty($validated['notes']) ? ['notes' => $validated['notes']] : null,
            ]);

            $this->submittedOrder = $order;
            $this->isSubmitted = true;
        } catch (ValidationException $e) {
            $this->errorMessage = $e->validator->errors()->first('quantity') ?? 'Gagal memproses pesanan.';
        } catch (\Throwable $e) {
            $this->errorMessage = 'Terjadi kesalahan sistem: '.$e->getMessage();
        }
    }

    /**
     * Reset formulir untuk pesanan baru.
     */
    public function resetForm(): void
    {
        $this->customer_name = '';
        $this->quantity = 1;
        $this->notes = '';
        $this->isSubmitted = false;
        $this->submittedOrder = null;
        $this->errorMessage = null;

        $firstItem = Inventory::where('stock_qty', '>', 0)->first();
        if ($firstItem) {
            $this->inventory_id = $firstItem->id;
        }
    }

    public function render(): View
    {
        $inventories = Inventory::orderBy('id')->get();

        return view('livewire.public-order-form', [
            'inventories' => $inventories,
        ]);
    }
}
