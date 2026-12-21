<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Material extends Model
{
    public const CATEGORIES = [
        'bahan_baku',
        'kemasan',
        'lainnya',
    ];

    protected $fillable = [
        'code',
        'name',
        'category',
        'unit',
        'stock',
        'min_stock_alert',
        'unit_cost',
        'location',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'integer',
            'min_stock_alert' => 'integer',
            'unit_cost' => 'integer',
        ];
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
