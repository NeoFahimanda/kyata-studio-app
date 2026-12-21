<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_order_creation_deducts_stock_and_status_transitions_restore_or_complete(): void
    {
        $user = User::factory()->create(['role' => 'petugas']);
        $customer = Customer::create([
            'nama' => 'Pelanggan Uji',
            'instansi_komunitas' => 'HIMIT',
            'email' => 'himit@example.test',
            'nomor_telepon' => '08123456789',
            'alamat' => 'Alamat Uji',
            'tier' => 'komunitas',
            'status' => 'aktif',
        ]);
        $category = Category::create(['nama_kategori' => 'Button Pin 58mm']);
        $product = Product::create([
            'kode_sku' => 'KYT-PIN-58',
            'nama_produk' => 'Button Pin 58mm',
            'varian' => 'Glossy',
            'harga_satuan' => 15000,
            'stok_bahan' => 5,
            'category_id' => $category->id,
        ]);
        $this->actingAs($user);

        $this->post(route('orders.store'), [
            'customer_id' => $customer->id,
            'tanggal_order' => today()->toDateString(),
            'deadline_produksi' => today()->addWeek()->toDateString(),
            'items' => [['product_id' => $product->id, 'jumlah' => 2, 'catatan_desain' => 'Desain A']],
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(3, $product->fresh()->stok_bahan);
        $this->assertSame(30000, $order->total_harga);
        $this->assertSame(15000, $order->orderItems->first()->harga_deal);

        $this->put(route('orders.status', $order), ['status' => 'dibatalkan'])
            ->assertRedirect(route('orders.show', $order));
        $this->assertSame(5, $product->fresh()->stok_bahan);

        $this->post(route('orders.store'), [
            'customer_id' => $customer->id,
            'tanggal_order' => today()->toDateString(),
            'deadline_produksi' => today()->addWeek()->toDateString(),
            'items' => [['product_id' => $product->id, 'jumlah' => 1]],
        ])->assertRedirect();
        $completed = Order::where('status', 'menunggu_dp')->firstOrFail();

        foreach (['diproses', 'siap_diambil', 'dikirim'] as $status) {
            $this->put(route('orders.status', $completed), ['status' => $status])
                ->assertRedirect(route('orders.show', $completed));
            if ($status === 'dikirim') {
                $this->get(route('orders.show', $completed))
                    ->assertOk()
                    ->assertSee('data-confirm-block-title="Pembayaran belum lunas"', false)
                    ->assertSee('data-confirm-block-message="Pelunasan diperlukan sebelum order dapat diselesaikan. Sisa tagihan Rp 15.000."', false);
                $this->get(route('orders.index'))
                    ->assertOk()
                    ->assertSee($completed->kode_order);
            }
        }

        $this->put(route('orders.status', $completed), ['status' => 'selesai'])
            ->assertSessionHasErrors('status');
        $this->assertDatabaseHas('orders', ['id' => $completed->id, 'status' => 'dikirim']);
        $completed->update(['payment_status' => 'lunas']);
        $this->put(route('orders.status', $completed), ['status' => 'selesai'])
            ->assertRedirect(route('orders.show', $completed));

        $this->assertDatabaseHas('orders', [
            'id' => $completed->id,
            'status' => 'selesai',
        ]);
        $this->assertSame(today()->toDateString(), $completed->fresh()->tanggal_selesai->toDateString());
        $this->get(route('orders.show', $completed))
            ->assertOk()
            ->assertSee('class="badge badge-selesai"', false)
            ->assertSee('Desain');
    }

    public function test_web_order_shortage_returns_validation_error_without_persisting_transaction(): void
    {
        $user = User::factory()->create(['role' => 'petugas']);
        $customer = Customer::create([
            'nama' => 'Pelanggan Uji',
            'instansi_komunitas' => 'Umum',
            'email' => 'umum@example.test',
            'nomor_telepon' => '08123456789',
            'alamat' => 'Alamat Uji',
            'tier' => 'reguler',
            'status' => 'aktif',
        ]);
        $category = Category::create(['nama_kategori' => 'Photocard Art Paper']);
        $product = Product::create([
            'kode_sku' => 'KYT-PC-01',
            'nama_produk' => 'Photocard',
            'varian' => 'Matte',
            'harga_satuan' => 5000,
            'stok_bahan' => 1,
            'category_id' => $category->id,
        ]);

        $this->actingAs($user)->post(route('orders.store'), [
            'customer_id' => $customer->id,
            'tanggal_order' => today()->toDateString(),
            'deadline_produksi' => today()->addWeek()->toDateString(),
            'items' => [['product_id' => $product->id, 'jumlah' => 2]],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(1, $product->fresh()->stok_bahan);
    }
}
