<?php

namespace App\Http\Controllers;

use App\Services\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PushSubscriptionController extends Controller
{
    private const PUSH_SERVICE_HOSTS = [
        'fcm.googleapis.com',
        'push.services.mozilla.com',
        'web.push.apple.com',
        'notify.windows.com',
    ];

    public function store(Request $request)
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'url', 'max:1024'],
            'keys' => ['required', 'array:p256dh,auth'],
            'keys.p256dh' => ['required', 'string', 'max:255', 'regex:/\A[A-Za-z0-9_-]+\z/'],
            'keys.auth' => ['required', 'string', 'max:255', 'regex:/\A[A-Za-z0-9_-]+\z/'],
        ]);
        $this->ensureTrustedEndpoint($validated['endpoint']);

        $request->user()->updatePushSubscription(
            $validated['endpoint'],
            $validated['keys']['p256dh'],
            $validated['keys']['auth'],
            'aes128gcm',
        );

        return response()->json(['message' => 'Notifikasi berhasil diaktifkan.']);
    }

    public function destroy(Request $request)
    {
        $validated = $request->validate([
            'endpoint' => ['required', 'string', 'url', 'max:1024'],
        ]);
        $this->ensureTrustedEndpoint($validated['endpoint']);

        $request->user()->deletePushSubscription($validated['endpoint']);

        return response()->noContent();
    }

    public function test(Request $request, WebPushService $webPushService)
    {
        if (! $webPushService->isConfigured()) {
            return response()->json([
                'message' => 'Konfigurasi VAPID belum lengkap. Administrator harus mengatur public dan private key.',
            ], 422);
        }

        if (! $request->user()->pushSubscriptions()->exists()) {
            return response()->json([
                'message' => 'Aktifkan notifikasi pada browser ini terlebih dahulu.',
            ], 422);
        }

        $webPushService->sendToUsers([$request->user()->id], [
            'title' => 'Tes Notifikasi Kyata',
            'body' => 'Notifikasi Web Push berhasil diproses untuk akun ini.',
            'url' => route('profile.show', [], false),
            'tag' => 'kyata-push-test',
        ]);

        return response()->json(['message' => 'Permintaan tes notifikasi diproses.']);
    }

    private function ensureTrustedEndpoint(string $endpoint): void
    {
        $scheme = strtolower((string) parse_url($endpoint, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($endpoint, PHP_URL_HOST));
        $port = parse_url($endpoint, PHP_URL_PORT);

        $trustedHost = collect(self::PUSH_SERVICE_HOSTS)->contains(
            fn (string $trustedHost) => $host === $trustedHost || str_ends_with($host, '.'.$trustedHost),
        );

        if ($scheme !== 'https' || ($port !== null && $port !== 443) || ! $trustedHost) {
            throw ValidationException::withMessages([
                'endpoint' => 'Endpoint harus berasal dari layanan Web Push tepercaya.',
            ]);
        }
    }
}
