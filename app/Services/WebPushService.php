<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\StudioPushNotification;
use Illuminate\Support\Facades\Log;
use Throwable;

class WebPushService
{
    public function isConfigured(): bool
    {
        return filled(config('webpush.vapid.public_key'))
            && filled(config('webpush.vapid.private_key'));
    }

    public function sendToUsers(iterable $userIds, array $payload): void
    {
        $userIds = collect($userIds)->filter()->unique()->values()->all();
        if ($userIds === []) {
            return;
        }

        $notification = new StudioPushNotification(
            (string) ($payload['title'] ?? 'Kyata Art Studio'),
            (string) ($payload['body'] ?? ''),
            (string) ($payload['url'] ?? '/dashboard'),
            (string) ($payload['tag'] ?? 'kyata-notification'),
        );

        User::query()
            ->whereKey($userIds)
            ->get()
            ->each(function (User $user) use ($notification): void {
                try {
                    $user->load('pushSubscriptions');
                    if ($user->pushSubscriptions->isEmpty()) {
                        return;
                    }

                    $user->notify($notification);
                } catch (Throwable $exception) {
                    Log::warning('Web Push delivery failed.', [
                        'user_id' => $user->getKey(),
                        'tag' => $notification->tag,
                        'exception' => $exception::class,
                    ]);
                }
            });
    }

    public function sendToAllStaff(array $payload): void
    {
        $userIds = User::query()
            ->whereIn('role', ['admin', 'petugas'])
            ->pluck('id');

        $this->sendToUsers($userIds, $payload);
    }
}
