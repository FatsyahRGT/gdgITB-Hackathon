<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\PublicOrderForm;
use App\Models\Inventory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

class PublicOrderFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_queue_join_rejects_unsigned_or_tampered_url(): void
    {
        $response = $this->get('/queue/join');
        $response->assertStatus(403);
    }

    public function test_queue_join_accepts_valid_signed_url(): void
    {
        $signedUrl = URL::temporarySignedRoute('queue.join', now()->addMinutes(30));

        $response = $this->get($signedUrl);
        $response->assertStatus(200);
        $response->assertSee('Formulir Cetak Fotokopi');
    }

    public function test_queue_entry_redirects_to_signed_url(): void
    {
        $response = $this->get('/queue');
        $response->assertRedirect();
        $this->assertStringContainsString('signature=', $response->headers->get('Location'));
    }

    public function test_citizen_can_submit_order_via_livewire(): void
    {
        $inventory = Inventory::create([
            'name' => 'HVS A4 70gr',
            'stock_qty' => 500,
            'threshold_limit' => 100,
            'unit' => 'Lembar',
            'price_per_unit' => 300,
        ]);

        Livewire::test(PublicOrderForm::class)
            ->set('customer_name', 'Ahmad Dani')
            ->set('inventory_id', $inventory->id)
            ->set('quantity', 40)
            ->set('notes', 'Dupleks')
            ->call('submitOrder')
            ->assertSet('isSubmitted', true)
            ->assertSee('Tanda Terima Antrean')
            ->assertSee('Ahmad Dani');

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Ahmad Dani',
            'inventory_id' => $inventory->id,
            'quantity' => 40,
            'total_price' => 12000,
            'status' => 'pending',
        ]);

        $this->assertSame(460, $inventory->fresh()->stock_qty);
    }

    public function test_shows_validation_error_when_inventory_stock_insufficient(): void
    {
        $inventory = Inventory::create([
            'name' => 'HVS Kertas Sisa',
            'stock_qty' => 10,
            'threshold_limit' => 20,
            'unit' => 'Lembar',
            'price_per_unit' => 300,
        ]);

        Livewire::test(PublicOrderForm::class)
            ->set('customer_name', 'Ahmad Dani')
            ->set('inventory_id', $inventory->id)
            ->set('quantity', 50)
            ->call('submitOrder')
            ->assertSet('isSubmitted', false)
            ->assertSee('Stok kertas HVS Kertas Sisa tidak mencukupi');
    }
}
