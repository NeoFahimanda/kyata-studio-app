<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'kode_order',
        'customer_id',
        'user_id',
        'tanggal_order',
        'deadline_produksi',
        'tanggal_selesai',
        'total_harga',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_order' => 'date',
            'deadline_produksi' => 'date',
            'tanggal_selesai' => 'date',
            'total_harga' => 'integer',
        ];
    }

    public static function generateCode(): string
    {
        $prefix = 'KYT-'.now()->format('Ymd').'-';
        $sequence = static::whereDate('created_at', today())->count() + 1;

        do {
            $code = $prefix.str_pad((string) $sequence++, 2, '0', STR_PAD_LEFT);
        } while (static::where('kode_order', $code)->exists());

        return $code;
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
