<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class OrderReportService
{
    public function getPaginatedOrders(
        int $perPage = 10,
        ?int $month = null,
        ?int $year = null,
    ): LengthAwarePaginator {
        return $this->query($month, $year)
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function getOrders(?int $month = null, ?int $year = null): Collection
    {
        return $this->query($month, $year)->latest()->get();
    }

    public function getSummary(?int $month = null, ?int $year = null): array
    {
        $orders = $this->applyDateFilter(Order::query(), $month, $year)
            ->get(['status', 'total_harga', 'discount_amount', 'payment_status', 'nominal_dp', 'ongkos_kirim']);
        $nonCancelled = $orders->where('status', '!=', 'dibatalkan');

        return [
            'total_orders' => $orders->count(),
            'total_omzet' => $nonCancelled->sum(fn (Order $order) => $order->grand_total),
            'total_lunas' => $nonCancelled
                ->where('payment_status', 'lunas')
                ->sum(fn (Order $order) => $order->grand_total),
            'total_piutang' => $nonCancelled->sum(fn (Order $order) => $order->balance_due),
        ];
    }

    private function query(?int $month, ?int $year): Builder
    {
        return $this->applyDateFilter(Order::with(['customer', 'user', 'orderItems.product']), $month, $year);
    }

    private function applyDateFilter(Builder $query, ?int $month, ?int $year): Builder
    {
        if ($month !== null && $year !== null) {
            $query->whereYear('tanggal_order', $year)->whereMonth('tanggal_order', $month);
        } else {
            $query->whereDate('tanggal_order', '>=', now()->subDays(29)->toDateString())
                ->whereDate('tanggal_order', '<=', now()->toDateString());
        }

        return $query;
    }
}
