<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_install_manifest_and_icons_are_valid(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame('Kyata Art Studio', $manifest['name']);
        $this->assertSame('Kyata', $manifest['short_name']);
        $this->assertSame('/dashboard', $manifest['start_url']);
        $this->assertSame('/', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('#23365c', $manifest['theme_color']);
        $this->assertSame('#e8effc', $manifest['background_color']);
        $this->assertCount(2, $manifest['icons']);

        foreach ($manifest['icons'] as $icon) {
            $path = public_path(ltrim($icon['src'], '/'));
            $this->assertFileExists($path);
            $image = getimagesize($path);
            $size = (int) explode('x', $icon['sizes'])[0];

            $this->assertSame([$size, $size], [$image[0], $image[1]]);
            $this->assertSame('image/png', $image['mime']);
            $this->assertSame('any maskable', $icon['purpose']);
        }

        $appleIcon = getimagesize(public_path('images/icons/apple-touch-icon.png'));
        $this->assertSame([180, 180], [$appleIcon[0], $appleIcon[1]]);
        $this->assertFileExists(public_path('sw.js'));
    }

    public function test_dashboard_renders_pwa_metadata_and_bottom_navigation(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('<link rel="manifest" href="/manifest.json">', false)
            ->assertSee('name="vapid-public-key"', false)
            ->assertSee('<link rel="apple-touch-icon" href="/images/icons/apple-touch-icon.png">', false)
            ->assertSee('<nav class="mobile-bottom-nav" aria-label="Navigasi bawah">', false);
        $html = $response->getContent();
        preg_match('/<nav class="mobile-bottom-nav".*?<\/nav>/s', $html, $navigation);

        $this->assertNotEmpty($navigation);
        $this->assertSame(4, preg_match_all('/class="mobile-nav-link\b/', $navigation[0]));
        $this->assertSame(1, preg_match_all('/class="mobile-stock-trigger\b/', $navigation[0]));
        $this->assertStringContainsString('mobile-stock-menu', $navigation[0]);
        $this->assertStringContainsString('Bahan Baku', $navigation[0]);
        $this->assertStringContainsString('Dashboard', $navigation[0]);
        $this->assertStringContainsString('Order', $navigation[0]);
        $this->assertStringContainsString('Stock', $navigation[0]);
        $this->assertStringContainsString('Pelanggan', $navigation[0]);
        $this->assertStringContainsString('Laporan', $navigation[0]);
    }

    public function test_staff_pwa_start_url_redirects_to_orders_instead_of_admin_dashboard(): void
    {
        $staff = User::factory()->create(['role' => 'petugas']);

        $this->actingAs($staff)
            ->get(route('dashboard'))
            ->assertRedirect(route('orders.index'));
    }

    public function test_staff_bottom_navigation_does_not_link_to_admin_pages(): void
    {
        $staff = User::factory()->create(['role' => 'petugas']);

        $response = $this->actingAs($staff)
            ->get(route('orders.index'))
            ->assertOk();
        $html = $response->getContent();
        preg_match('/<nav class="mobile-bottom-nav".*?<\/nav>/s', $html, $navigation);

        $this->assertNotEmpty($navigation);
        $this->assertSame(2, preg_match_all('/class="mobile-nav-link\b/', $navigation[0]));
        $this->assertSame(1, preg_match_all('/class="mobile-stock-trigger\b/', $navigation[0]));
        $this->assertStringContainsString('Produk Jual', $navigation[0]);
        $this->assertStringNotContainsString('Bahan Baku', $navigation[0]);
        $this->assertStringNotContainsString('Dashboard', $navigation[0]);
        $this->assertStringNotContainsString('Laporan', $navigation[0]);
    }
}
