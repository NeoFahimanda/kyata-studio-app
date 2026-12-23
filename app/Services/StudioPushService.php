<?php

namespace App\Services;

use App\Models\Material;
use App\Models\Order;
use App\Models\User;

class StudioPushService
{
    public function __construct(private readonly WebPushService $webPushService) {}

    public function orderCreated(Order $order): void
    {
        $order->loadMissing(['customer', 'user']);
        $customerName = $order->customer?->nama ?? 'Pelanggan';

        $this->notifyAdminsAndPic(
            $order->user,
            "Order baru {$order->kode_order}",
            "Order dari {$customerName} berhasil dibuat dengan status menunggu_dp.",
            route('orders.show', $order, false),
            "order-{$order->id}-created",
        );
    }

    public function orderStatusChanged(Order $order): void
    {
        if (! in_array($order->status, ['siap_diambil', 'dikirim', 'selesai'], true)) {
            return;
        }

        $order->loadMissing('user');

        $this->notifyAdminsAndPic(
            $order->user,
            'Status order diperbarui',
            "Order {$order->kode_order} kini berstatus {$order->status}.",
            route('orders.show', $order, false),
            "order-{$order->id}-status-{$order->status}",
        );
    }

    public function paymentCompleted(Order $order): void
    {
        $order->loadMissing('user');

        $this->notifyAdminsAndPic(
            $order->user,
            'Pembayaran lunas',
            "Pembayaran order {$order->kode_order} telah lunas.",
            route('orders.show', $order, false),
            "order-{$order->id}-payment-lunas",
        );
    }

    public function materialRestockRequired(Material $material): void
    {
        $this->webPushService->sendToUsers(
            User::query()->where('role', 'admin')->pluck('id'),
            [
                'title' => 'Stok bahan menipis',
                'body' => "{$material->name} tersisa {$material->stock} {$material->unit}; batas minimal {$material->min_stock_alert}.",
                'url' => route('materials.show', $material, false),
                'tag' => "material-{$material->id}-restock",
            ],
        );
    }

    private function notifyAdminsAndPic(
        ?User $pic,
        string $title,
        string $body,
        string $url,
        string $tag,
    ): void {
        $recipientIds = User::query()->where('role', 'admin')->pluck('id');

        if ($pic) {
            $recipientIds->push($pic->id);
        }

        $this->webPushService->sendToUsers($recipientIds, compact('title', 'body', 'url', 'tag'));
    }
}
