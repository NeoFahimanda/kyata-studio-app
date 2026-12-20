<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\StatsService;

class DashboardController extends Controller
{
    public function index(StatsService $statsService)
    {
        $stats = $statsService->getSummary();
        $activeOrders = Order::with('customer')
            ->whereIn('status', ['menunggu_dp', 'diproses', 'siap_diambil'])
            ->orderBy('deadline_produksi')
            ->get();
        $tasks = $activeOrders
            ->where('status', 'menunggu_dp')
            ->map(fn (Order $order) => [
                'type' => 'Belum diproses',
                'title' => "{$order->kode_order} — ".($order->customer?->nama ?? '-'),
                'meta' => 'Deadline: '.$order->deadline_produksi->format('d/m/Y'),
                'url' => route('orders.show', $order),
                'action' => 'Proses',
            ])
            ->values();
        $monthlyRevenue = $statsService->getMonthlyRevenue(6);
        $revenueLabels = array_column($monthlyRevenue, 'label');
        $revenueTotals = array_column($monthlyRevenue, 'total_omzet');

        return view('dashboard', compact(
            'stats',
            'tasks',
            'activeOrders',
            'revenueLabels',
            'revenueTotals',
        ));
    }
}
