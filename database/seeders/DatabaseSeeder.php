<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Inventory;
use App\Models\Transaction;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with initial master inventories and audit records.
     */
    public function run(): void
    {
        $items = [
            [
                'name' => 'HVS A4 70gr',
                'stock_qty' => 500,
                'threshold_limit' => 100,
                'unit' => 'Lembar',
                'price_per_unit' => 300,
            ],
            [
                'name' => 'HVS F4 / Folio 70gr',
                'stock_qty' => 500,
                'threshold_limit' => 100,
                'unit' => 'Lembar',
                'price_per_unit' => 350,
            ],
            [
                'name' => 'HVS A4 80gr (Tebal)',
                'stock_qty' => 60, // Kondisi Kritis untuk demo resilience alert
                'threshold_limit' => 100,
                'unit' => 'Lembar',
                'price_per_unit' => 500,
            ],
            [
                'name' => 'Kertas Buffalo / Cover Jilid',
                'stock_qty' => 120,
                'threshold_limit' => 50,
                'unit' => 'Lembar',
                'price_per_unit' => 1500,
            ],
        ];

        foreach ($items as $item) {
            $inventory = Inventory::firstOrCreate(
                ['name' => $item['name']],
                $item
            );

            // Audit record saldo awal
            Transaction::firstOrCreate(
                [
                    'inventory_id' => $inventory->id,
                    'type' => 'restock',
                    'notes' => 'Inisialisasi stok awal sistem CopyHub',
                ],
                [
                    'order_id' => null,
                    'amount_changed' => $inventory->stock_qty,
                    'stock_before' => 0,
                    'stock_after' => $inventory->stock_qty,
                ]
            );
        }
    }
}
