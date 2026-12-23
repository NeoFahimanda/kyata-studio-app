<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode_sku',
        'nama_produk',
        'varian',
        'harga_satuan',
        'stok_bahan',
        'category_id',
        'foto_produk',
    ];

    protected function casts(): array
    {
        return [
            'harga_satuan' => 'integer',
            'stok_bahan' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function priceTiers(): HasMany
    {
        return $this->hasMany(ProductPriceTier::class)->orderBy('min_qty');
    }

    public function resolveUnitPrice(int $qty): int
    {
        $tier = $this->relationLoaded('priceTiers')
            ? $this->priceTiers->where('min_qty', '<=', $qty)->last()
            : $this->priceTiers()
                ->where('min_qty', '<=', $qty)
                ->reorder('min_qty', 'desc')
                ->first();

        return $tier?->unit_price ?? $this->harga_satuan;
    }
}
