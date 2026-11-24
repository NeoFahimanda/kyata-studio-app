<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_builds_a_complete_demo_dataset_and_is_repeatable(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, Category::count());
        $this->assertSame(5, Product::count());
        $this->assertSame(7, Customer::count());
        $this->assertSame(3, Order::count());
        $this->assertSame(2, User::count());
        $this->assertSame(5, OrderItem::count());
        $this->assertSame('id_ID', config('app.faker_locale'));

        $admin = User::where('email', 'admin@kyata.studio')->firstOrFail();
        $this->assertSame('Yuki / Neo', $admin->name);
        $this->assertDatabaseHas('users', ['email' => 'petugas@kyata.studio', 'name' => 'Aila']);
        $this->assertDatabaseHas('customers', ['email' => 'e2c@kyata.example.test', 'tier' => 'komunitas']);
        $this->assertDatabaseHas('orders', ['kode_order' => 'KYT-DEMO-001', 'status' => 'diproses']);
        $this->assertDatabaseHas('orders', ['kode_order' => 'KYT-DEMO-002', 'status' => 'siap_diambil']);
        $this->assertDatabaseHas('orders', ['kode_order' => 'KYT-DEMO-003', 'status' => 'selesai']);
        $this->actingAs($admin)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('Pin Peniti 58mm Matte');

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, Category::count());
        $this->assertSame(5, Product::count());
        $this->assertSame(7, Customer::count());
        $this->assertSame(3, Order::count());
        $this->assertSame(2, User::count());
    }
}
