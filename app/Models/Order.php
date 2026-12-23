<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    public const PAYMENT_METHODS = [
        'QRIS',
        'Transfer Bank',
        'Tunai / Cash',
        'E-Wallet',
    ];

    public const FULFILLMENT_METHODS = [
        'Pickup',
        'COD',
        'Ekspedisi',
    ];

    protected $fillable = [
        'kode_order',
        'customer_id',
        'user_id',
        'tanggal_order',
        'deadline_produksi',
        'tanggal_selesai',
        'total_harga',
        'discount_amount',
        'discount_note',
        'status',
        'invoice_number',
        'invoice_generated_at',
        'payment_status',
        'payment_method',
        'nominal_dp',
        'payment_date',
        'payment_due_date',
        'ongkos_kirim',
        'fulfillment_method',
        'courier_name',
        'tracking_number',
        'design_file_path',
        'design_file_name',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_order' => 'date',
            'deadline_produksi' => 'date',
            'tanggal_selesai' => 'date',
            'total_harga' => 'integer',
            'discount_amount' => 'integer',
            'invoice_generated_at' => 'datetime',
            'payment_date' => 'date',
            'payment_due_date' => 'date',
            'nominal_dp' => 'integer',
            'ongkos_kirim' => 'integer',
        ];
    }

    public function getGrandTotalAttribute(): int
    {
        return max(0, $this->total_harga - $this->discount_amount) + $this->ongkos_kirim;
    }

    public function getPaidAmountAttribute(): int
    {
        return match ($this->payment_status) {
            'lunas' => $this->grand_total,
            'dp' => min($this->nominal_dp, $this->grand_total),
            default => 0,
        };
    }

    public function getBalanceDueAttribute(): int
    {
        return max(0, $this->grand_total - $this->paid_amount);
    }

    public static function generateInvoiceNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "INV-{$year}-";

        return DB::transaction(function () use ($prefix) {
            $numbers = static::query()
                ->where('invoice_number', 'like', $prefix.'%')
                ->lockForUpdate()
                ->pluck('invoice_number');
            $nextNumber = ((int) $numbers
                ->map(fn (string $number) => (int) substr($number, strlen($prefix)))
                ->max()) + 1;

            do {
                $invoiceNumber = $prefix.str_pad((string) $nextNumber++, 3, '0', STR_PAD_LEFT);
            } while ($numbers->contains($invoiceNumber)
                || static::where('invoice_number', $invoiceNumber)->exists());

            return $invoiceNumber;
        }, 3);
    }

    public static function generateCode(): string
    {
        $prefix = 'KYT-'.now()->format('Ymd').'-';

        return DB::transaction(function () use ($prefix) {
            $codes = static::query()
                ->where('kode_order', 'like', $prefix.'%')
                ->lockForUpdate()
                ->pluck('kode_order');
            $sequence = ((int) $codes
                ->map(fn (string $code) => (int) substr($code, strlen($prefix)))
                ->max()) + 1;

            do {
                $code = $prefix.str_pad((string) $sequence++, 2, '0', STR_PAD_LEFT);
            } while ($codes->contains($code) || static::where('kode_order', $code)->exists());

            return $code;
        }, 3);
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
