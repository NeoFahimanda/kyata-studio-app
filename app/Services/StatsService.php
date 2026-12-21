<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;

class StatsService
{
    public function getSummary(): array
    {
        $validOrders = Order::where('status', '!=', 'dibatalkan');

        return [
            'total_produk' => Product::count(),
            'total_pelanggan' => Customer::count(),
            'order_aktif' => Order::whereIn('status', ['menunggu_dp', 'diproses', 'siap_diambil', 'dikirim'])->count(),
            'total_omzet' => (clone $validOrders)->sum('total_harga'),
            'omzet_bulan_ini' => (clone $validOrders)
                ->whereBetween('tanggal_order', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->sum('total_harga'),
        ];
    }

    public function getMonthlyRevenue(int $months = 6): array
    {
        $firstMonth = now()->startOfMonth()->subMonths($months - 1);
        $lastMonth = now()->endOfMonth();
        $revenueByMonth = [];

        foreach (Order::where('status', '!=', 'dibatalkan')
            ->whereBetween('tanggal_order', [$firstMonth->toDateString(), $lastMonth->toDateString()])
            ->get(['tanggal_order', 'total_harga']) as $order) {
            $revenueByMonth[$order->tanggal_order->format('Y-m')] =
                ($revenueByMonth[$order->tanggal_order->format('Y-m')] ?? 0) + $order->total_harga;
        }

        $monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
        $revenue = [];

        for ($month = $firstMonth; $month <= $lastMonth; $month = $month->copy()->addMonth()) {
            $key = $month->format('Y-m');
            $revenue[] = [
                'label' => $monthLabels[$month->month - 1].' '.$month->year,
                'total_omzet' => $revenueByMonth[$key] ?? 0,
            ];
        }

        return $revenue;
    }
}
