<?php

namespace App\Console\Commands;

use App\Models\Material;
use App\Models\Order;
use App\Services\WebPushService;
use Illuminate\Console\Command;

class SendDailyPushDigest extends Command
{
    protected $signature = 'push:daily-digest';

    protected $description = 'Send staff a daily digest of overdue payments, missing invoices, and low stock.';

    public function handle(WebPushService $webPushService): int
    {
        $today = today()->toDateString();
        $overduePayments = Order::query()
            ->where('status', '!=', 'dibatalkan')
            ->where('payment_status', '!=', 'lunas')
            ->whereNotNull('payment_due_date')
            ->whereDate('payment_due_date', '<', $today)
            ->count();
        $missingInvoices = Order::query()
            ->whereIn('status', ['menunggu_dp', 'diproses', 'siap_diambil', 'dikirim'])
            ->whereNull('invoice_generated_at')
            ->count();
        $lowStockMaterials = Material::query()
            ->whereColumn('stock', '<=', 'min_stock_alert')
            ->count();

        if ($overduePayments + $missingInvoices + $lowStockMaterials === 0) {
            $this->info('Tidak ada task prioritas; digest tidak dikirim.');

            return self::SUCCESS;
        }

        $body = "Jatuh tempo terlewat: {$overduePayments} · Invoice belum dicetak: {$missingInvoices} · Restock bahan: {$lowStockMaterials}.";
        $webPushService->sendToAllStaff([
            'title' => 'Rekap Harian Kyata',
            'body' => $body,
            'url' => route('dashboard', [], false),
            'tag' => 'daily-digest-'.$today,
        ]);

        $this->info("Digest diproses: {$body}");

        return self::SUCCESS;
    }
}
