<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;

class StatsController extends Controller
{
    public function index()
    {
        $validOrders = Order::where('status', '!=', 'dibatalkan');

        return response()->json([
            'total_produk' => Product::count(),
            'total_pelanggan' => Customer::count(),
            'order_aktif' => Order::whereIn('status', ['menunggu_dp', 'diproses', 'siap_diambil'])->count(),
            'total_omzet' => (clone $validOrders)->sum('total_harga'),
            'omzet_bulan_ini' => (clone $validOrders)
                ->whereBetween('tanggal_order', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->sum('total_harga'),
        ]);
    }
}
