<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_api_deducts_stock_and_calculates_price_snapshot_total(): void
    {
        [$customer, $user, $product] = $this->createOrderData();
        $otherUser = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'user_id' => $otherUser->id,
            'tanggal_order' => today()->toDateString(),
            'deadline_produksi' => today()->addWeek()->toDateString(),
            'items' => [
                ['product_id' => $product->id, 'jumlah' => 3, 'catatan_desain' => 'File A'],
            ],
        ])->assertCreated()
            ->assertJsonPath('data.total_harga', 36000)
            ->assertJsonPath('data.items.0.harga_deal', 12000)
            ->assertJsonPath('data.items.0.catatan_desain', 'File A')
            ->assertJsonPath('data.status', 'menunggu_dp');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'stok_bahan' => 7]);
        $this->assertDatabaseHas('orders', [
            'kode_order' => 'KYT-'.today()->format('Ymd').'-01',
            'total_harga' => 36000,
            'user_id' => $user->id,
        ]);
    }

    public function test_insufficient_stock_returns_named_422_and_rolls_back_order_and_stock(): void
    {
        [$customer, $user, $product] = $this->createOrderData();

        $this->actingAs($user)->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'tanggal_order' => today()->toDateString(),
            'deadline_produksi' => today()->addWeek()->toDateString(),
            'items' => [
                ['product_id' => $product->id, 'jumlah' => 11],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('items')
            ->assertJsonPath('errors.items.0', 'Stok bahan Vinyl Sticker tidak mencukupi (tersedia: 10).');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stok_bahan' => 10]);
    }

    public function test_status_api_stamps_completion_and_restocks_only_a_preproduction_cancellation(): void
    {
        [$customer, $user, $product] = $this->createOrderData();
        $order = $this->createOrder($customer, $user, $product, 4);
        $product->decrement('stok_bahan', 4);

        $this->actingAs($user)->putJson("/api/orders/{$order->id}/status", ['status' => 'diproses'])->assertOk();
        $this->putJson("/api/orders/{$order->id}/status", ['status' => 'siap_diambil'])->assertOk();
        $this->putJson("/api/orders/{$order->id}/status", ['status' => 'dikirim'])->assertOk();
        $this->putJson("/api/orders/{$order->id}/status", ['status' => 'selesai'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'dikirim']);
        $order->update(['payment_status' => 'lunas']);
        $this->putJson("/api/orders/{$order->id}/status", ['status' => 'selesai'])
            ->assertOk()
            ->assertJsonPath('data.tanggal_selesai', today()->toDateString());
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'selesai',
        ]);

        $cancelled = $this->createOrder($customer, $user, $product, 2);
        $product->refresh()->decrement('stok_bahan', 2);
        $this->putJson("/api/orders/{$cancelled->id}/status", ['status' => 'dibatalkan'])
            ->assertOk()
            ->assertJsonPath('data.status', 'dibatalkan');
        $this->assertSame(6, $product->fresh()->stok_bahan);

        $this->putJson("/api/orders/{$order->id}/status", ['status' => 'dibatalkan'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_stats_and_order_report_api_return_pagination_and_non_cancelled_revenue(): void
    {
        [$customer, $user, $product] = $this->createOrderData();
        $admin = User::factory()->create(['role' => 'admin']);
        $order = $this->createOrder($customer, $user, $product, 2, 'diproses');
        $this->createOrder($customer, $user, $product, 3, 'dibatalkan');
        $shipped = $this->createOrder($customer, $user, $product, 1, 'dikirim');
        $shipped->update(['tanggal_order' => today()->subDay()]);

        $this->actingAs($admin)->getJson('/api/stats')
            ->assertOk()
            ->assertExactJson([
                'total_produk' => 1,
                'total_pelanggan' => 1,
                'order_aktif' => 2,
                'total_omzet' => 36000,
                'omzet_bulan_ini' => 36000,
            ]);

        $this->getJson('/api/orders/report')
            ->assertOk()
            ->assertJsonStructure(['data', 'links', 'meta'])
            ->assertJsonFragment(['kode_order' => $order->kode_order])
            ->assertJsonFragment(['jumlah' => 2]);
    }

    public function test_api_requires_login_and_staff_cannot_access_admin_endpoints(): void
    {
        $this->getJson('/api/products')->assertUnauthorized();

        $petugas = User::factory()->create(['role' => 'petugas']);
        $this->actingAs($petugas)
            ->getJson('/api/stats')
            ->assertForbidden();
        $this->postJson('/api/products', [])->assertForbidden();
        $this->getJson('/api/orders')->assertForbidden();
        $this->getJson('/api/customers')->assertOk();
    }

    private function createOrderData(): array
    {
        $category = Category::create(['nama_kategori' => 'Vinyl Sticker']);
        $customer = Customer::create([
            'nama' => 'Pelanggan Uji',
            'instansi_komunitas' => 'E2C',
            'email' => 'pelanggan@example.test',
            'nomor_telepon' => '08123456789',
            'alamat' => 'Alamat Uji',
            'tier' => 'komunitas',
            'status' => 'aktif',
        ]);
        $user = User::factory()->create(['role' => 'petugas']);
        $product = Product::create([
            'kode_sku' => 'KYT-STK-001',
            'nama_produk' => 'Vinyl Sticker',
            'varian' => 'Hologram',
            'harga_satuan' => 12000,
            'stok_bahan' => 10,
            'category_id' => $category->id,
        ]);

        return [$customer, $user, $product];
    }

    private function createOrder(Customer $customer, User $user, Product $product, int $quantity, string $status = 'menunggu_dp'): Order
    {
        $order = Order::create([
            'kode_order' => Order::generateCode(),
            'customer_id' => $customer->id,
            'user_id' => $user->id,
            'tanggal_order' => today(),
            'deadline_produksi' => today()->addWeek(),
            'total_harga' => $quantity * $product->harga_satuan,
            'status' => $status,
        ]);
        $order->orderItems()->create([
            'product_id' => $product->id,
            'jumlah' => $quantity,
            'harga_deal' => $product->harga_satuan,
        ]);

        return $order;
    }
}
