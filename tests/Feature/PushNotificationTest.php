<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Material;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\StudioPushNotification;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_push_subscription_routes_require_authentication_and_validate_payload(): void
    {
        $this->postJson(route('push.subscribe'), $this->subscriptionPayload())
            ->assertUnauthorized();
        $this->deleteJson(route('push.unsubscribe'), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/subscription',
        ])->assertUnauthorized();
        $this->postJson(route('push.unsubscribe'), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/subscription',
        ])->assertUnauthorized();
        $this->postJson(route('push.test'))->assertUnauthorized();

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('push.subscribe'), [
                'endpoint' => 'https://localhost/push',
                'keys' => ['p256dh' => 'key', 'auth' => 'token'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('endpoint');

        $this->postJson(route('push.subscribe'), [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/subscription',
            'keys' => ['p256dh' => 'invalid key', 'auth' => 'token'],
        ])->assertUnprocessable()->assertJsonValidationErrors('keys.p256dh');

        config()->set('webpush.vapid.public_key', null);
        config()->set('webpush.vapid.private_key', null);
        $this->postJson(route('push.test'))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Konfigurasi VAPID belum lengkap. Administrator harus mengatur public dan private key.');
    }

    public function test_user_can_create_update_and_remove_only_their_push_subscription(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $payload = $this->subscriptionPayload();

        $this->actingAs($user)
            ->postJson(route('push.subscribe'), $payload)
            ->assertOk();

        $this->assertDatabaseHas('push_subscriptions', [
            'endpoint' => $payload['endpoint'],
            'public_key' => $payload['keys']['p256dh'],
            'auth_token' => $payload['keys']['auth'],
            'subscribable_id' => $user->id,
            'subscribable_type' => $user->getMorphClass(),
        ]);

        $this->postJson(route('push.subscribe'), array_replace_recursive($payload, [
            'keys' => ['p256dh' => str_repeat('C', 87)],
        ]))->assertOk();
        $this->assertDatabaseCount('push_subscriptions', 1);
        $this->assertDatabaseHas('push_subscriptions', [
            'endpoint' => $payload['endpoint'],
            'public_key' => str_repeat('C', 87),
        ]);

        $this->actingAs($otherUser)
            ->postJson(route('push.unsubscribe'), ['endpoint' => $payload['endpoint']])
            ->assertNoContent();
        $this->assertDatabaseHas('push_subscriptions', ['endpoint' => $payload['endpoint']]);

        $this->actingAs($user)
            ->postJson(route('push.unsubscribe'), ['endpoint' => $payload['endpoint']])
            ->assertNoContent();
        $this->assertDatabaseMissing('push_subscriptions', ['endpoint' => $payload['endpoint']]);
    }

    public function test_user_can_send_a_test_push_only_to_their_subscriptions(): void
    {
        Notification::fake();
        config()->set('webpush.vapid.public_key', 'test-public-key');
        config()->set('webpush.vapid.private_key', 'test-private-key');
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->addSubscription($user, 'test-user');
        $this->addSubscription($otherUser, 'test-other');

        $this->actingAs($user)
            ->postJson(route('push.test'))
            ->assertOk()
            ->assertJsonPath('message', 'Permintaan tes notifikasi diproses.');

        $this->assertCount(1, Notification::sent($user, StudioPushNotification::class));
        $this->assertCount(0, Notification::sent($otherUser, StudioPushNotification::class));

        $user->deletePushSubscription('https://fcm.googleapis.com/fcm/send/test-user');
        $this->postJson(route('push.test'))->assertUnprocessable();
    }

    public function test_web_and_api_order_events_notify_admin_and_pic_once(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'petugas']);
        $this->addSubscription($admin, 'admin');
        $this->addSubscription($staff, 'staff');
        [$customer, $product] = $this->createCatalog();

        $this->actingAs($staff)->post(route('orders.store'), [
            'customer_id' => $customer->id,
            'user_id' => $admin->id,
            'tanggal_order' => today()->toDateString(),
            'deadline_produksi' => today()->addWeek()->toDateString(),
            'items' => [['product_id' => $product->id, 'jumlah' => 1]],
        ])->assertRedirect();

        $webOrder = Order::latest('id')->firstOrFail();
        $this->assertNotificationCount($admin, 1);
        $this->assertCount(0, Notification::sent($staff, StudioPushNotification::class));
        $this->assertSame(
            "order-{$webOrder->id}-created",
            Notification::sent($admin, StudioPushNotification::class)->first()->tag,
        );

        $this->put(route('orders.status', $webOrder), ['status' => 'diproses'])->assertRedirect();
        $this->assertNotificationCount($admin, 1);
        $this->put(route('orders.status', $webOrder), ['status' => 'siap_diambil'])->assertRedirect();
        $this->assertNotificationCount($admin, 2);
        $this->put(route('orders.status', $webOrder), ['status' => 'dikirim'])->assertRedirect();
        $this->assertNotificationCount($admin, 3);
        $this->put(route('orders.payment', $webOrder), [
            'payment_status' => 'lunas',
        ])->assertRedirect();
        $this->assertNotificationCount($admin, 4);
        $this->put(route('orders.payment', $webOrder), [
            'payment_status' => 'lunas',
        ])->assertRedirect();
        $this->assertNotificationCount($admin, 4);
        $this->put(route('orders.status', $webOrder), ['status' => 'selesai'])->assertRedirect();
        $this->assertNotificationCount($admin, 5);

        $apiResponse = $this->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'tanggal_order' => today()->toDateString(),
            'deadline_produksi' => today()->addWeek()->toDateString(),
            'items' => [['product_id' => $product->id, 'jumlah' => 1]],
        ])->assertCreated();
        $apiOrderId = $apiResponse->json('data.id');

        $this->assertNotificationCount($admin, 6);
        $this->assertNotificationCount($staff, 1);
        $this->putJson("/api/orders/{$apiOrderId}/status", ['status' => 'diproses'])->assertOk();
        $this->assertNotificationCount($admin, 6);
        $this->putJson("/api/orders/{$apiOrderId}/status", ['status' => 'siap_diambil'])->assertOk();
        $this->assertNotificationCount($admin, 7);
        $this->assertNotificationCount($staff, 2);
    }

    public function test_daily_digest_sends_summary_to_admin_and_petugas(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'petugas']);
        $this->addSubscription($admin, 'digest-admin');
        $this->addSubscription($staff, 'digest-staff');
        [$customer, $product] = $this->createCatalog();
        Order::create([
            'kode_order' => 'KYT-DIGEST-'.uniqid(),
            'customer_id' => $customer->id,
            'user_id' => $staff->id,
            'tanggal_order' => today()->subDays(3),
            'deadline_produksi' => today()->addDays(3),
            'total_harga' => 1000,
            'status' => 'diproses',
            'payment_status' => 'dp',
            'payment_due_date' => today()->subDay(),
            'invoice_generated_at' => null,
        ]);
        Order::create([
            'kode_order' => 'KYT-DIGEST-CANCELLED-'.uniqid(),
            'customer_id' => $customer->id,
            'user_id' => $staff->id,
            'tanggal_order' => today()->subDays(3),
            'deadline_produksi' => today()->addDays(3),
            'total_harga' => 1000,
            'status' => 'dibatalkan',
            'payment_status' => 'belum_lunas',
            'payment_due_date' => today()->subDay(),
            'invoice_generated_at' => null,
        ]);
        Material::create([
            'code' => 'MAT-DIGEST-'.uniqid(),
            'name' => 'Bahan Menipis',
            'category' => 'bahan_baku',
            'unit' => 'pcs',
            'stock' => 1,
            'min_stock_alert' => 3,
            'unit_cost' => 1000,
        ]);

        $this->artisan('push:daily-digest')
            ->expectsOutputToContain('Jatuh tempo terlewat: 1')
            ->assertExitCode(0);

        $this->assertNotificationCount($admin, 1);
        $this->assertNotificationCount($staff, 1);
        $notification = Notification::sent($staff, StudioPushNotification::class)->first();
        $this->assertStringContainsString('Invoice belum dicetak: 1', $notification->body);
        $this->assertStringContainsString('Restock bahan: 1', $notification->body);
        $this->assertSame('daily-digest-'.today()->toDateString(), $notification->tag);
    }

    public function test_material_push_alert_is_sent_once_when_stock_crosses_minimum(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->addSubscription($admin, 'stock-admin');
        $material = Material::create([
            'code' => 'MAT-PUSH-'.uniqid(),
            'name' => 'Kertas Uji',
            'category' => 'bahan_baku',
            'unit' => 'lembar',
            'stock' => 5,
            'min_stock_alert' => 3,
            'unit_cost' => 1000,
        ]);
        $this->actingAs($admin);

        $this->post(route('materials.movements.store', $material), [
            'type' => 'keluar',
            'quantity' => 2,
        ])->assertRedirect();
        $this->assertDatabaseHas('stock_movements', [
            'material_id' => $material->id,
            'type' => 'keluar',
        ]);
        $this->assertNotificationCount($admin, 1);

        $this->post(route('materials.movements.store', $material), [
            'type' => 'keluar',
            'quantity' => 1,
        ])->assertRedirect();
        $this->assertNotificationCount($admin, 1);
    }

    public function test_push_delivery_failure_does_not_undo_committed_order_or_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'petugas']);
        $this->addSubscription($admin, 'failing-admin');
        [$customer, $product] = $this->createCatalog();

        $dispatcher = \Mockery::mock(Dispatcher::class);
        $dispatcher->shouldReceive('send')
            ->once()
            ->andThrow(new \RuntimeException('Push endpoint unavailable.'));
        $this->app->instance(Dispatcher::class, $dispatcher);

        $this->actingAs($staff)->post(route('orders.store'), [
            'customer_id' => $customer->id,
            'tanggal_order' => today()->toDateString(),
            'deadline_produksi' => today()->addWeek()->toDateString(),
            'items' => [['product_id' => $product->id, 'jumlah' => 1]],
        ])->assertRedirect();

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(4, $product->fresh()->stok_bahan);
    }

    public function test_profile_shows_browser_notification_controls(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Aktifkan Notif HP')
            ->assertSee('vapid-public-key', false)
            ->assertSee(route('push.subscribe'), false)
            ->assertSee(route('push.unsubscribe.post'), false)
            ->assertSee(route('push.test'), false);
    }

    private function subscriptionPayload(): array
    {
        return [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/subscription-test',
            'keys' => [
                'p256dh' => str_repeat('A', 87),
                'auth' => str_repeat('B', 22),
            ],
        ];
    }

    private function addSubscription(User $user, string $suffix): void
    {
        $user->updatePushSubscription(
            "https://fcm.googleapis.com/fcm/send/{$suffix}",
            str_repeat('A', 87),
            str_repeat('B', 22),
            'aes128gcm',
        );
    }

    private function createCatalog(): array
    {
        $customer = Customer::create([
            'nama' => 'Pelanggan Push',
            'instansi_komunitas' => 'Komunitas',
            'email' => 'push-'.uniqid().'@example.test',
            'nomor_telepon' => '08123456789',
            'alamat' => 'Alamat Uji',
            'tier' => 'reguler',
            'status' => 'aktif',
        ]);
        $category = Category::create(['nama_kategori' => 'Kategori Push']);
        $product = Product::create([
            'kode_sku' => 'PUSH-'.uniqid(),
            'nama_produk' => 'Produk Push',
            'varian' => 'Uji',
            'harga_satuan' => 1000,
            'stok_bahan' => 5,
            'category_id' => $category->id,
        ]);

        return [$customer, $product];
    }

    private function assertNotificationCount(User $user, int $count): void
    {
        $this->assertCount($count, Notification::sent($user, StudioPushNotification::class));
    }
}
