<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DashboardReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_statistics_fetched_from_internal_api(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $baseUrl = config('services.internal_api.base_url');
        Http::fake([
            $baseUrl.'/api/stats' => Http::response([
                'total_produk' => 4,
                'total_pelanggan' => 15,
                'order_aktif' => 3,
                'omzet_bulan_ini' => 125000,
            ]),
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Total Produk')
            ->assertSee('Total Pelanggan')
            ->assertSee('Order Aktif')
            ->assertSee('Rp 125.000')
            ->assertSee(route('orders.report'));

        Http::assertSent(fn (ClientRequest $request) => $request->url() === $baseUrl.'/api/stats');
    }

    public function test_report_displays_api_orders_and_uses_requested_page(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $baseUrl = config('services.internal_api.base_url');
        Http::fake([
            $baseUrl.'/api/orders*' => Http::response([
                'data' => [[
                    'id' => 12,
                    'kode_order' => 'KYT-20261118-01',
                    'customer' => ['id' => 3, 'nama' => 'Pelanggan Demo'],
                    'petugas' => ['id' => 2, 'name' => 'Petugas Demo'],
                    'items' => [['product_id' => 9, 'nama_produk' => 'Button Pin', 'jumlah' => 3]],
                    'tanggal_order' => '2026-11-18',
                    'deadline_produksi' => '2026-11-25',
                    'total_harga' => 36000,
                    'status' => 'diproses',
                ]],
                'meta' => ['current_page' => 2, 'last_page' => 3],
            ]),
        ]);

        $this->actingAs($user)
            ->get(route('orders.report', ['page' => 2]))
            ->assertOk()
            ->assertSee('Pelanggan Demo')
            ->assertSee('Petugas Demo')
            ->assertSee('Button Pin')
            ->assertSee('Rp 36.000')
            ->assertSee('Halaman 2 dari 3')
            ->assertSee(route('orders.report', ['page' => 1]))
            ->assertSee(route('orders.report', ['page' => 3]));

        Http::assertSent(fn (ClientRequest $request) => $request->url() === $baseUrl.'/api/orders?page=2');
    }

    public function test_dashboard_forwards_the_session_cookie_to_the_local_api(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        $baseUrl = config('services.internal_api.base_url');
        $cookie = config('session.cookie').'=encrypted-session-value';
        Http::fake([$baseUrl.'/api/stats' => Http::response([
            'total_produk' => 0,
            'total_pelanggan' => 0,
            'order_aktif' => 0,
            'omzet_bulan_ini' => 0,
        ])]);

        $this->actingAs($user)
            ->withHeader('Cookie', $cookie)
            ->get(route('dashboard'))
            ->assertOk();

        Http::assertSent(fn (ClientRequest $request) => $request->header('Cookie') === [$cookie]);
    }

    public function test_dashboard_and_report_show_fallback_when_internal_api_cannot_connect(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Http::fake(fn () => throw new ConnectionException('Connection refused.'));

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('API statistik tidak tersedia')
            ->assertSee('Total Produk')
            ->assertSee('Omzet Bulan Ini');

        $this->get(route('orders.report'))
            ->assertOk()
            ->assertSee('API laporan tidak tersedia')
            ->assertSee('Belum ada order.');
    }

    public function test_dashboard_and_report_show_fallback_for_unsuccessful_api_responses(): void
    {
        $user = User::factory()->create(['role' => 'admin']);
        Http::fake(['*' => Http::response(['message' => 'Unavailable'], 503)]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()->assertSee('API statistik tidak tersedia');
        $this->get(route('orders.report'))
            ->assertOk()->assertSee('API laporan tidak tersedia')
            ->assertSee('Belum ada order.');
    }
}
