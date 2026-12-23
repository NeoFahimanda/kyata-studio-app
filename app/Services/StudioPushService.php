<?php

namespace App\Services;

use App\Models\Material;
use App\Models\Order;
use App\Models\User;
use App\Notifications\StudioPushNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

class StudioPushService
{
    public function orderCreated(Order $order): void
    {
        $order->loadMissing(['customer', 'user']);
        $customerName = $order->customer?->nama ?? 'Pelanggan';

        $this->notifyAdminsAndPic(
            $order->user,
            "Order baru {$order->kode_order}",
            "Order dari {$customerName} berhasil dibuat.",
            route('orders.show', $order, false),
            "order-{$order->id}-created",
        );
    }

    public function orderStatusChanged(Order $order): void
    {
        $order->loadMissing('user');

        $this->notifyAdminsAndPic(
            $order->user,
            'Status order diperbarui',
            "Order {$order->kode_order} kini berstatus {$order->status}.",
            route('orders.show', $order, false),
            "order-{$order->id}-status-{$order->status}",
        );
    }

    public function materialRestockRequired(Material $material): void
    {
        $this->send(
            User::query()->where('role', 'admin')->get(),
            new StudioPushNotification(
                'Stok bahan menipis',
                "{$material->name} tersisa {$material->stock} {$material->unit}; batas minimal {$material->min_stock_alert}.",
                route('materials.show', $material, false),
                "material-{$material->id}-restock",
            ),
        );
    }

    private function notifyAdminsAndPic(
        ?User $pic,
        string $title,
        string $body,
        string $url,
        string $tag,
    ): void {
        $recipients = User::query()->where('role', 'admin')->get();

        if ($pic) {
            $recipients->push($pic);
        }

        $this->send(
            $recipients->unique('id'),
            new StudioPushNotification($title, $body, $url, $tag),
        );
    }

    private function send(Collection $recipients, StudioPushNotification $notification): void
    {
        foreach ($recipients as $recipient) {
            try {
                if (! $recipient->pushSubscriptions()->exists()) {
                    continue;
                }

                $recipient->notify($notification);
            } catch (Throwable $exception) {
                Log::warning('Web Push delivery failed.', [
                    'user_id' => $recipient->getKey(),
                    'tag' => $notification->tag,
                    'exception' => $exception::class,
                ]);
            }
        }
    }
}
