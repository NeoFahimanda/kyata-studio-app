<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Material;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaterialStockTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_delete_materials(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $payload = $this->materialPayload();

        $this->actingAs($admin)
            ->get(route('materials.create'))
            ->assertOk();

        $this->post(route('materials.store'), $payload)
            ->assertRedirect();

        $material = Material::firstOrFail();
        $this->assertDatabaseHas('materials', [
            'id' => $material->id,
            'code' => 'MAT-001',
            'stock' => 0,
        ]);

        $this->get(route('materials.index'))->assertOk()->assertSee('Bahan Uji');
        $this->get(route('materials.show', $material))->assertOk()->assertSee('Catat Mutasi Stok');
        $this->get(route('materials.edit', $material))->assertOk();
        $this->put(route('materials.update', $material), array_replace($payload, ['name' => 'Bahan Updated']))
            ->assertRedirect(route('materials.show', $material));
        $this->assertSame('Bahan Updated', $material->fresh()->name);

        $this->delete(route('materials.destroy', $material))
            ->assertRedirect(route('materials.index'));
        $this->assertDatabaseMissing('materials', ['id' => $material->id]);
    }

    public function test_only_admin_can_manage_materials(): void
    {
        $staff = User::factory()->create(['role' => 'petugas']);

        $this->actingAs($staff)
            ->get(route('materials.index'))
            ->assertForbidden();
    }

    public function test_stock_movements_update_stock_atomically_and_adjustment_records_signed_difference(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $material = Material::create($this->materialPayload() + ['stock' => 10]);
        $this->actingAs($admin);

        $this->post(route('materials.movements.store', $material), [
            'type' => 'masuk',
            'quantity' => 4,
            'reference' => 'PO-01',
        ])->assertRedirect();
        $this->assertSame(14, $material->fresh()->stock);

        $this->post(route('materials.movements.store', $material), [
            'type' => 'keluar',
            'quantity' => 5,
            'notes' => '',
        ])->assertRedirect();
        $this->assertSame(9, $material->fresh()->stock);

        $this->from(route('materials.show', $material))
            ->post(route('materials.movements.store', $material), [
                'type' => 'penyesuaian',
                'quantity' => 8,
            ])
            ->assertSessionHasErrors('notes');
        $this->from(route('materials.show', $material))
            ->post(route('materials.movements.store', $material), [
                'type' => 'penyesuaian',
                'quantity' => 8,
                'notes' => 'abc',
            ])
            ->assertSessionHasErrors('notes');
        $this->assertSame(9, $material->fresh()->stock);

        $this->from(route('materials.show', $material))
            ->post(route('materials.movements.store', $material), [
                'type' => 'keluar',
                'quantity' => 10,
            ])
            ->assertSessionHasErrors('quantity');
        $this->assertSame(9, $material->fresh()->stock);

        $this->post(route('materials.movements.store', $material), [
            'type' => 'penyesuaian',
            'quantity' => 3,
            'notes' => 'Hitung fisik',
        ])->assertRedirect();
        $this->assertSame(3, $material->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'material_id' => $material->id,
            'type' => 'penyesuaian',
            'quantity' => -6,
            'user_id' => $admin->id,
        ]);
        $this->assertSame(3, StockMovement::where('material_id', $material->id)->count());
    }

    public function test_dashboard_lists_materials_at_or_below_minimum_stock(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Material::create(array_replace($this->materialPayload(), [
            'code' => 'MAT-LOW',
            'name' => 'Bahan Menipis',
            'stock' => 2,
            'min_stock_alert' => 3,
        ]));
        Material::create(array_replace($this->materialPayload(), [
            'code' => 'MAT-SAFE',
            'name' => 'Bahan Aman',
            'stock' => 4,
            'min_stock_alert' => 3,
        ]));

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Restock bahan')
            ->assertSee('MAT-LOW — Bahan Menipis')
            ->assertDontSee('MAT-SAFE — Bahan Aman');
    }

    public function test_order_design_upload_replacement_and_download_work_on_public_disk(): void
    {
        Storage::fake('public');
        $staff = User::factory()->create(['role' => 'petugas']);
        $order = $this->createOrder($staff);

        $this->actingAs($staff)
            ->put(route('orders.design.update', $order), [
                'design_file' => UploadedFile::fake()->create('first.pdf', 10, 'application/pdf'),
            ])
            ->assertRedirect(route('orders.show', $order));

        $firstPath = $order->fresh()->design_file_path;
        Storage::disk('public')->assertExists($firstPath);
        $this->assertSame('first.pdf', $order->fresh()->design_file_name);

        $this->put(route('orders.design.update', $order), [
            'design_file' => UploadedFile::fake()->create('replacement.pdf', 10, 'application/pdf'),
        ])->assertRedirect(route('orders.show', $order));

        $replacement = $order->fresh();
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($replacement->design_file_path);
        $this->assertSame('replacement.pdf', $replacement->design_file_name);

        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Lihat Desain')
            ->assertSee(asset('storage/'.$replacement->design_file_path), false);
        $this->get(route('orders.design.download', $order))->assertOk();

        $replacement->update(['design_file_path' => "designs/{$order->id}/missing.pdf"]);
        $this->put(route('orders.design.update', $order), [
            'design_file' => UploadedFile::fake()->create('after-missing.pdf', 10, 'application/pdf'),
        ])->assertRedirect(route('orders.show', $order));
        Storage::disk('public')->assertExists($order->fresh()->design_file_path);
    }

    private function materialPayload(): array
    {
        return [
            'code' => 'MAT-001',
            'name' => 'Bahan Uji',
            'category' => 'bahan_baku',
            'unit' => 'pcs',
            'min_stock_alert' => 2,
            'unit_cost' => 1500,
            'location' => 'Rak A',
            'notes' => 'Catatan uji',
        ];
    }

    private function createOrder(User $staff): Order
    {
        $customer = Customer::create([
            'nama' => 'Pelanggan Uji',
            'instansi_komunitas' => 'Komunitas Uji',
            'email' => 'design-'.uniqid().'@example.test',
            'nomor_telepon' => '08123456789',
            'alamat' => 'Alamat Uji',
            'tier' => 'reguler',
            'status' => 'aktif',
        ]);

        return Order::create([
            'kode_order' => 'KYT-DESIGN-'.uniqid(),
            'customer_id' => $customer->id,
            'user_id' => $staff->id,
            'tanggal_order' => today()->toDateString(),
            'deadline_produksi' => today()->addWeek()->toDateString(),
            'total_harga' => 10000,
        ]);
    }
}
