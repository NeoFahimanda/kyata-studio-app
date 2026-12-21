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

class DashboardReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_local_stats_tasks_active_orders_and_revenue_chart(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = $this->createCustomer();
        $staff = User::factory()->create(['role' => 'petugas']);
        Category::create(['nama_kategori' => 'Produk Uji']);
        Product::create([
            'kode_sku' => 'KYT-TEST-01',
            'nama_produk' => 'Produk Uji',
            'varian' => 'Merah',
            'harga_satuan' => 125000,
            'stok_bahan' => 10,
            'category_id' => Category::firstOrFail()->id,
        ]);
        $this->createOrder($customer, $staff, 'menunggu_dp', today()->toDateString(), 125000, 'KYT-TEST-ORDER');
        $this->createOrder($customer, $staff, 'dibatalkan', today()->toDateString(), 90000, 'KYT-TEST-CANCELLED');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total Produk')
            ->assertSee('Total Pelanggan')
            ->assertSee('Order Aktif')
            ->assertSee('Rp 125.000')
            ->assertSee('Belum diproses')
            ->assertSee('KYT-TEST-ORDER — Nama Pelanggan Uji')
            ->assertSee('Deadline: '.today()->addWeek()->format('d/m/Y'))
            ->assertSee('Proses')
            ->assertSee('Grafik Omzet Bulanan')
            ->assertSee('https://cdn.jsdelivr.net/npm/chart.js')
            ->assertDontSee('Invoice belum jadi')
            ->assertDontSee('API statistik tidak tersedia');
    }

    public function test_dashboard_shows_friendly_empty_state_when_no_tasks_wait(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Semua task beres! Tidak ada pengerjaan yang menunggu.');
    }

    public function test_report_reads_paginated_orders_from_database(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = $this->createCustomer();
        $staff = User::factory()->create(['role' => 'petugas']);

        for ($index = 1; $index <= 11; $index++) {
            $this->createOrder(
                $customer,
                $staff,
                'diproses',
                today()->toDateString(),
                36000,
                sprintf('KYT-REPORT-%02d', $index),
            );
        }

        $this->assertCount(11, app(OrderReportService::class)->getOrders());

        $this->actingAs($admin)
            ->get(route('orders.report', ['page' => 2]))
            ->assertOk()
            ->assertSee('Nama Pelanggan Uji')
            ->assertSee('Petugas')
            ->assertSee('Rp 36.000')
            ->assertSee('Halaman 2 dari 2')
            ->assertSee(route('orders.report', ['page' => 1]));
    }

    public function test_order_tabs_filter_statuses_show_counts_and_keep_tab_in_pagination(): void
    {
        $staff = User::factory()->create(['role' => 'petugas']);
        $customer = $this->createCustomer();

        for ($index = 1; $index <= 11; $index++) {
            $this->createOrder(
                $customer,
                $staff,
                'diproses',
                today()->addDays($index)->toDateString(),
                1000,
                sprintf('KYT-ACTIVE-%02d', $index),
            );
        }
        $this->createOrder($customer, $staff, 'selesai', today()->toDateString(), 1000, 'KYT-DONE');
        $this->createOrder($customer, $staff, 'dibatalkan', today()->toDateString(), 1000, 'KYT-CANCELLED');

        $this->actingAs($staff)
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('KYT-ACTIVE-01')
            ->assertDontSee('KYT-DONE')
            ->assertSee('>11</span>', false)
            ->assertSee('tab=aktif');

        $this->get(route('orders.index', ['tab' => 'selesai']))
            ->assertOk()
            ->assertSee('KYT-DONE')
            ->assertSee('KYT-CANCELLED')
            ->assertDontSee('KYT-ACTIVE-01')
            ->assertSee('>2</span>', false);
    }

    public function test_monthly_revenue_groups_dates_and_excludes_cancelled_and_old_orders(): void
    {
        $staff = User::factory()->create(['role' => 'petugas']);
        $customer = $this->createCustomer();
        $this->createOrder($customer, $staff, 'diproses', now()->subMonths(5)->startOfMonth()->toDateString(), 25000);
        $this->createOrder($customer, $staff, 'menunggu_dp', today()->toDateString(), 125000);
        $this->createOrder($customer, $staff, 'dibatalkan', today()->toDateString(), 90000);
        $this->createOrder($customer, $staff, 'selesai', now()->subMonths(6)->startOfMonth()->toDateString(), 50000);

        $monthlyRevenue = app(StatsService::class)->getMonthlyRevenue(6);
        $monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
        $firstMonth = now()->subMonths(5);

        $this->assertCount(6, $monthlyRevenue);
        $this->assertSame(
            $monthLabels[$firstMonth->month - 1].' '.$firstMonth->year,
            $monthlyRevenue[0]['label'],
        );
        $this->assertSame(25000, $monthlyRevenue[0]['total_omzet']);
        $this->assertSame(125000, $monthlyRevenue[5]['total_omzet']);
    }

    private function createCustomer(): Customer
    {
        return Customer::create([
            'nama' => 'Nama Pelanggan Uji',
            'instansi_komunitas' => 'Komunitas Uji',
            'email' => 'pelanggan-'.uniqid().'@example.test',
            'nomor_telepon' => '08123456789',
            'alamat' => 'Alamat Uji',
            'tier' => 'komunitas',
            'status' => 'aktif',
        ]);
    }

    private function createOrder(
        Customer $customer,
        User $staff,
        string $status,
        string $orderDate,
        int $total,
        ?string $code = null,
    ): Order {
        return Order::create([
            'kode_order' => $code ?? 'KYT-TEST-'.uniqid(),
            'customer_id' => $customer->id,
            'user_id' => $staff->id,
            'tanggal_order' => $orderDate,
            'deadline_produksi' => today()->addWeek()->toDateString(),
            'total_harga' => $total,
            'status' => $status,
        ]);
    }
}
