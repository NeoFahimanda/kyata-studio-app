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
            ->whereIn('status', ['menunggu_dp', 'diproses', 'siap_diambil', 'dikirim'])
            ->orderBy('deadline_produksi')
            ->get();
        $taskOrders = Order::with(['customer', 'user'])
            ->where('status', '!=', 'dibatalkan')
            ->orderBy('deadline_produksi')
            ->get();
        $tasks = collect();
        $adminFollowUps = collect();

        foreach ($taskOrders as $order) {
            $taskDetails = [
                'title' => "{$order->kode_order} — ".($order->customer?->nama ?? '-'),
                'meta' => 'Deadline: '.$order->deadline_produksi->format('d/m/Y'),
                'pic' => $order->user?->name ?? '-',
                '_deadline' => $order->deadline_produksi->toDateString(),
            ];

            $isCompleted = $order->status === 'selesai';
            $followUps = $isCompleted ? $adminFollowUps : $tasks;

            if ($order->status === 'menunggu_dp') {
                $followUps->push($taskDetails + [
                    'type' => 'Belum diproses',
                    'class' => 'pending',
                    'url' => route('orders.show', $order),
                    'action' => 'Proses',
                    '_priority' => 1,
                ]);
            }

            if ($order->payment_status !== 'lunas' && $order->payment_due_date?->lt(today())) {
                $followUps->push($taskDetails + [
                    'type' => 'Jatuh tempo pembayaran terlewat',
                    'class' => 'overdue',
                    'url' => route('orders.show', $order),
                    'action' => 'Tagih',
                    '_priority' => 1,
                ]);
            }

            if ($order->invoice_generated_at === null) {
                $followUps->push($taskDetails + [
                    'type' => 'Invoice belum dicetak',
                    'class' => 'invoice',
                    'url' => route('orders.invoice', $order),
                    'action' => 'Cetak',
                    '_priority' => 2,
                ]);
            }

            if ($order->payment_status !== 'lunas' && in_array($order->status, ['diproses', 'siap_diambil', 'dikirim'], true)) {
                $followUps->push($taskDetails + [
                    'type' => 'Menunggu pelunasan',
                    'class' => 'payment',
                    'url' => route('orders.show', $order),
                    'action' => 'Detail',
                    '_priority' => 3,
                ]);
            }

            if ($order->status === 'siap_diambil') {
                $tasks->push($taskDetails + [
                    'type' => 'Siap dikirim / diambil',
                    'class' => 'ready',
                    'url' => route('orders.show', $order),
                    'action' => 'Kirim/Selesai',
                    '_priority' => 3,
                ]);
            }
        }

        $sortTasks = fn ($items) => $items
            ->sortBy([['_priority', 'asc'], ['_deadline', 'asc']])
            ->map(fn (array $task) => array_diff_key($task, ['_priority' => true, '_deadline' => true]))
            ->values();
        $tasks = $sortTasks($tasks);
        $adminFollowUps = $sortTasks($adminFollowUps);
        $monthlyRevenue = $statsService->getMonthlyRevenue(6);
        $revenueLabels = array_column($monthlyRevenue, 'label');
        $revenueTotals = array_column($monthlyRevenue, 'total_omzet');

        return view('dashboard', compact(
            'stats',
            'tasks',
            'adminFollowUps',
            'activeOrders',
            'revenueLabels',
            'revenueTotals',
        ));
    }
}
