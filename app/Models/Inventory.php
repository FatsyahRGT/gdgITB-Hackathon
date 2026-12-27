<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inventory extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'stock_qty',
        'threshold_limit',
        'unit',
        'price_per_unit',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock_qty' => 'integer',
            'threshold_limit' => 'integer',
            'price_per_unit' => 'integer',
        ];
    }

    /**
     * Cek apakah stok berada pada ambang batas kritis (Resilience Alert).
     */
    public function isCritical(): bool
    {
        return $this->stock_qty <= $this->threshold_limit;
    }

    /**
     * Relasi ke antrean pesanan.
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Relasi ke buku besar mutasi transaksi.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
