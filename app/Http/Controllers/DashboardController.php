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
        $pendingOrders = $activeOrders->where('status', 'menunggu_dp');
        $monthlyRevenue = $statsService->getMonthlyRevenue(6);
        $revenueLabels = array_column($monthlyRevenue, 'label');
        $revenueTotals = array_column($monthlyRevenue, 'total_omzet');

        return view('dashboard', compact(
            'stats',
            'pendingOrders',
            'activeOrders',
            'revenueLabels',
            'revenueTotals',
        ));
    }
}
