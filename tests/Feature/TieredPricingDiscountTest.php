<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderReportService;
use App\Services\StatsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TieredPricingDiscountTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_replace_product_price_tiers(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = Category::create(['nama_kategori' => 'Pin']);
        $productData = $this->productData($category);

        $this->actingAs($admin)
            ->post(route('products.store'), $productData + [
                'price_tiers' => [
                    ['min_qty' => 10, 'unit_price' => 10000],
                    ['min_qty' => 25, 'unit_price' => 8000],
                ],
            ])->assertRedirect(route('products.index'));

        $product = Product::where('kode_sku', $productData['kode_sku'])->firstOrFail();
        $this->assertSame([10, 25], $product->priceTiers->pluck('min_qty')->all());
        $this->assertSame(8000, $product->resolveUnitPrice(25));
        $this->assertSame(8000, Product::findOrFail($product->id)->resolveUnitPrice(25));
        $this->assertSame(12000, $product->resolveUnitPrice(9));

        $this->put(route('products.update', $product), $productData + [
            'price_tiers' => [
                ['min_qty' => 15, 'unit_price' => 9000],
            ],
        ])->assertRedirect(route('products.index'));

        $this->assertDatabaseCount('product_price_tiers', 1);
        $this->assertSame(9000, $product->fresh()->resolveUnitPrice(15));

        $this->put(route('products.update', $product), $productData + [
            'price_tiers' => [
                ['min_qty' => 10, 'unit_price' => 10000],
                ['min_qty' => 10, 'unit_price' => 9000],
            ],
        ])->assertSessionHasErrors('price_tiers.1.min_qty');
        $this->assertDatabaseCount('product_price_tiers', 1);
    }

    public function test_order_uses_tiers_and_only_admin_can_override_price_or_apply_discount(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $staff = User::factory()->create(['role' => 'petugas']);
        $customer = $this->createCustomer();
        $product = $this->createTieredProduct();

        $this->actingAs($staff)
            ->get(route('orders.create'))
            ->assertOk()
            ->assertSee('Harga grosir ≥')
            ->assertDontSee('name="discount_amount"', false);

        $this->post(route('orders.store'), array_merge($this->orderData($customer, $product, 25), [
            'items' => [[
                'product_id' => $product->id,
                'jumlah' => 25,
                'harga_deal' => 1,
                'harga_manual' => '1',
                'catatan_desain' => '',
            ]],
            'discount_amount' => 50000,
            'discount_note' => 'Tidak boleh untuk petugas',
        ]))->assertRedirect();

        $staffOrder = Order::where('user_id', $staff->id)->firstOrFail();
        $this->assertSame(8000, $staffOrder->orderItems->first()->harga_deal);
        $this->assertSame(200000, $staffOrder->total_harga);
        $this->assertSame(0, $staffOrder->discount_amount);
        $this->assertNull($staffOrder->discount_note);

        $this->actingAs($admin)
            ->post(route('orders.store'), array_merge($this->orderData($customer, $product, 10), [
                'items' => [[
                    'product_id' => $product->id,
                    'jumlah' => 10,
                    'harga_deal' => 7000,
                    'harga_manual' => '1',
                ]],
                'discount_amount' => 5000,
                'discount_note' => 'Promo acara',
            ]))->assertRedirect();

        $adminOrder = Order::where('user_id', $admin->id)->firstOrFail();
        $this->assertSame(7000, $adminOrder->orderItems->first()->harga_deal);
        $this->assertSame(70000, $adminOrder->total_harga);
        $this->assertSame(65000, $adminOrder->grand_total);
        $this->assertSame(5000, $adminOrder->discount_amount);
        $this->assertSame(3000, Order::make([
            'total_harga' => 70000,
            'discount_amount' => 80000,
            'ongkos_kirim' => 3000,
        ])->grand_total);

        $this->put(route('orders.payment', $adminOrder), [
            'payment_status' => 'dp',
            'nominal_dp' => 10000,
            'ongkos_kirim' => 3000,
            'discount_amount' => 6000,
            'discount_note' => 'Diskon direvisi',
        ])->assertRedirect();
        $adminOrder->refresh();
        $this->assertSame(67000, $adminOrder->grand_total);

        $this->actingAs($staff)->put(route('orders.payment', $adminOrder), [
            'payment_status' => 'dp',
            'nominal_dp' => 10000,
            'ongkos_kirim' => 3000,
            'discount_amount' => 1,
            'discount_note' => 'Tidak boleh',
        ])->assertRedirect();
        $this->assertSame(6000, $adminOrder->fresh()->discount_amount);
        $this->assertSame('Diskon direvisi', $adminOrder->fresh()->discount_note);

        $this->actingAs($admin)
            ->get(route('orders.show', $adminOrder))
            ->assertOk()
            ->assertSee('Subtotal')
            ->assertSee('- Rp 6.000')
            ->assertSee('Diskon direvisi')
            ->assertSee('Rp 67.000');

        $adminOrder->load(['customer', 'user', 'orderItems.product']);
        $invoiceHtml = view('orders.invoice-pdf', ['order' => $adminOrder])->render();
        $this->assertStringContainsString('Discount:', $invoiceHtml);
        $this->assertStringContainsString('Diskon direvisi', $invoiceHtml);
        $this->assertStringContainsString('- Rp 6.000', $invoiceHtml);
        $this->assertStringContainsString('Rp 67.000', $invoiceHtml);

        $this->assertSame(267000, app(StatsService::class)->getSummary()['total_omzet']);
        $this->assertSame(267000, app(StatsService::class)->getSummary()['omzet_bulan_ini']);
        $this->assertSame(267000, app(StatsService::class)->getMonthlyRevenue(1)[0]['total_omzet']);
        $this->assertSame(267000, app(OrderReportService::class)->getSummary()['total_omzet']);
    }

    public function test_api_orders_apply_the_same_quantity_price_tiers(): void
    {
        $user = User::factory()->create(['role' => 'petugas']);
        $customer = $this->createCustomer();
        $product = $this->createTieredProduct();

        $this->actingAs($user)->postJson('/api/orders', [
            'customer_id' => $customer->id,
            'tanggal_order' => today()->toDateString(),
            'deadline_produksi' => today()->addWeek()->toDateString(),
            'items' => [['product_id' => $product->id, 'jumlah' => 25]],
        ])->assertCreated()
            ->assertJsonPath('data.total_harga', 200000)
            ->assertJsonPath('data.items.0.harga_deal', 8000)
            ->assertJsonPath('data.discount_amount', 0);
    }

    private function productData(Category $category): array
    {
        return [
            'kode_sku' => 'KYT-TIER-01',
            'nama_produk' => 'Produk Bertingkat',
            'varian' => 'Glossy',
            'harga_satuan' => 12000,
            'stok_bahan' => 100,
            'category_id' => $category->id,
            'foto_produk' => '',
        ];
    }

    private function createCustomer(): Customer
    {
        return Customer::create([
            'nama' => 'Pelanggan Uji',
            'instansi_komunitas' => 'Komunitas',
            'email' => 'tier-'.uniqid().'@example.test',
            'nomor_telepon' => '08123456789',
            'alamat' => 'Alamat Uji',
            'tier' => 'komunitas',
            'status' => 'aktif',
        ]);
    }

    private function createTieredProduct(): Product
    {
        $category = Category::create(['nama_kategori' => 'Produk']);
        $product = Product::create([
            'kode_sku' => 'KYT-TIER-'.uniqid(),
            'nama_produk' => 'Produk Bertingkat',
            'varian' => 'Glossy',
            'harga_satuan' => 12000,
            'stok_bahan' => 100,
            'category_id' => $category->id,
        ]);
        $product->priceTiers()->createMany([
            ['min_qty' => 10, 'unit_price' => 10000],
            ['min_qty' => 20, 'unit_price' => 8000],
        ]);

        return $product;
    }

    private function orderData(Customer $customer, Product $product, int $quantity): array
    {
        return [
            'customer_id' => $customer->id,
            'tanggal_order' => today()->toDateString(),
            'deadline_produksi' => today()->addWeek()->toDateString(),
            'items' => [[
                'product_id' => $product->id,
                'jumlah' => $quantity,
            ]],
        ];
    }
}
