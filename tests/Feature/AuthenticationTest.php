<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_seeder_creates_demo_admin_and_petugas_accounts(): void
    {
        $this->seed(UserSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@kyata.studio',
            'name' => 'Yuki / Neo',
            'role' => 'admin',
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'petugas@kyata.studio',
            'name' => 'Aila',
            'role' => 'petugas',
        ]);
    }

    public function test_guests_are_redirected_and_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create([
            'email' => 'petugas@example.test',
            'password' => 'password',
            'role' => 'petugas',
        ]);

        $this->get(route('products.index'))
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Ingat saya');

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'invalid-password',
        ])->assertSessionHasErrors(['email' => 'Email atau password salah.']);

        $this->withSession(['url.intended' => route('dashboard')])->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect(route('orders.index'))
            ->assertSessionHas('success');

        $this->assertAuthenticatedAs($user);
        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee($user->name)
            ->assertSee('Petugas')
            ->assertSee('Profil');

        $this->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('success');

        $this->assertGuest();
        $this->get(route('products.index'))->assertRedirect(route('login'));
    }

    public function test_only_admins_can_access_categories(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($petugas)
            ->get(route('categories.index'))
            ->assertForbidden();

        $this->get(route('products.index'))
            ->assertOk()
            ->assertDontSee(route('categories.index'));

        $this->actingAs($admin)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee(route('categories.index'));

        $this->actingAs($admin)
            ->get(route('categories.index'))
            ->assertOk();
    }

    public function test_petugas_can_manage_orders_and_customers_but_not_catalog_or_reports(): void
    {
        $petugas = User::factory()->create(['role' => 'petugas']);

        $this->actingAs($petugas)
            ->get(route('products.index'))
            ->assertOk()
            ->assertSee('class="nav-icon"', false)
            ->assertDontSee('nav-index', false)
            ->assertDontSee(route('products.create'));

        $this->get(route('products.create'))->assertForbidden();
        $this->get(route('products.edit', 1))->assertForbidden();
        $this->get(route('customers.index'))->assertOk();
        $this->get(route('orders.index'))->assertOk();
        $this->get(route('dashboard'))->assertRedirect(route('orders.index'));
        $this->get(route('orders.report'))->assertForbidden();

        $this->assertFalse(Route::has('orders.destroy'));
    }

    public function test_order_can_use_the_selected_pic_and_defaults_to_the_authenticated_user(): void
    {
        $user = User::factory()->create(['role' => 'petugas']);
        $selectedPic = User::factory()->create(['role' => 'admin']);
        $customer = Customer::create([
            'nama' => 'Pelanggan Uji',
            'instansi_komunitas' => 'E2C',
            'email' => 'anggota@example.test',
            'nomor_telepon' => '08123456789',
            'alamat' => 'Alamat Uji',
            'tier' => 'komunitas',
            'status' => 'aktif',
        ]);
        $category = Category::create(['nama_kategori' => 'Fiksi', 'deskripsi' => 'Kategori uji']);
        $product = Product::create([
            'kode_sku' => 'KYT-PIN-58',
            'nama_produk' => 'Button Pin 58mm',
            'varian' => 'Glossy',
            'harga_satuan' => 12000,
            'stok_bahan' => 5,
            'category_id' => $category->id,
        ]);

        $this->actingAs($user)
            ->get(route('orders.create'))
            ->assertOk()
            ->assertSee('name="user_id"', false)
            ->assertSee($selectedPic->name);

        $this->post(route('orders.store'), [
            'customer_id' => $customer->id,
            'user_id' => $selectedPic->id,
            'tanggal_order' => today()->toDateString(),
            'deadline_produksi' => today()->addWeek()->toDateString(),
            'items' => [['product_id' => $product->id, 'jumlah' => 1]],
        ])->assertRedirect();

        $this->assertDatabaseHas('orders', [
            'customer_id' => $customer->id,
            'user_id' => $selectedPic->id,
        ]);
    }

    public function test_user_can_change_password_from_profile_after_verifying_current_password(): void
    {
        $user = User::factory()->create([
            'password' => 'old-password',
            'role' => 'petugas',
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('Ganti Password');

        $this->post(route('profile.password.update'), [
            'current_password' => 'incorrect',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertSessionHasErrors('current_password');

        $this->post(route('profile.password.update'), [
            'current_password' => 'old-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertRedirect(route('profile.show'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    public function test_user_can_change_their_name_from_profile(): void
    {
        $user = User::factory()->create(['name' => 'Nama Lama']);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Ganti Nama')
            ->assertSee('Nama Lama');

        $this->post(route('profile.name.update'), ['name' => 'Nama Baru'])
            ->assertRedirect(route('profile.show'))
            ->assertSessionHas('success', 'Nama profil berhasil diperbarui.');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru',
        ]);

        $this->get(route('profile.show'))
            ->assertOk()
            ->assertSee('Nama Baru');
    }
}
