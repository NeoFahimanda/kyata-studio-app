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
        $taskOrders = Order::with('customer')
            ->where('status', '!=', 'dibatalkan')
            ->orderBy('deadline_produksi')
            ->get();
        $tasks = collect();

        foreach ($taskOrders as $order) {
            $taskDetails = [
                'title' => "{$order->kode_order} — ".($order->customer?->nama ?? '-'),
                'meta' => 'Deadline: '.$order->deadline_produksi->format('d/m/Y'),
                '_deadline' => $order->deadline_produksi->toDateString(),
            ];

            if ($order->status === 'menunggu_dp') {
                $tasks->push($taskDetails + [
                    'type' => 'Belum diproses',
                    'class' => 'pending',
                    'url' => route('orders.show', $order),
                    'action' => 'Proses',
                    '_priority' => 1,
                ]);
            }

            if ($order->invoice_generated_at === null) {
                $tasks->push($taskDetails + [
                    'type' => 'Invoice belum dicetak',
                    'class' => 'invoice',
                    'url' => route('orders.invoice', $order),
                    'action' => 'Cetak',
                    '_priority' => 2,
                ]);
            }

            if ($order->payment_status !== 'lunas' && in_array($order->status, ['diproses', 'siap_diambil'], true)) {
                $tasks->push($taskDetails + [
                    'type' => 'Menunggu pelunasan',
                    'class' => 'payment',
                    'url' => route('orders.show', $order),
                    'action' => 'Detail',
                    '_priority' => 3,
                ]);
            }
        }

        $tasks = $tasks
            ->sortBy([['_priority', 'asc'], ['_deadline', 'asc']])
            ->map(fn (array $task) => array_diff_key($task, ['_priority' => true, '_deadline' => true]))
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
