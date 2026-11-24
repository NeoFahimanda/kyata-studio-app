<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $orders = [
            [
                'kode_order' => 'KYT-DEMO-001',
                'customer' => 'e2c@kyata.example.test',
                'tanggal_order' => now()->subDays(2),
                'deadline_produksi' => now()->addDays(3),
                'status' => 'diproses',
                'items' => [['sku' => 'KYT-PIN-58-MAT', 'jumlah' => 50, 'catatan' => 'Desain pin acara E2C']],
            ],
            [
                'kode_order' => 'KYT-DEMO-002',
                'customer' => 'janaka@kyata.example.test',
                'tanggal_order' => now()->subDays(5),
                'deadline_produksi' => now()->addDay(),
                'status' => 'siap_diambil',
                'items' => [
                    ['sku' => 'KYT-STK-DCA6', 'jumlah' => 30, 'catatan' => 'Die-cut logo Janaka'],
                    ['sku' => 'KYT-PC-HOLO', 'jumlah' => 30, 'catatan' => 'Photocard desain Janaka'],
                ],
            ],
            [
                'kode_order' => 'KYT-DEMO-003',
                'customer' => 'gamekita@kyata.example.test',
                'tanggal_order' => now()->subDays(10),
                'deadline_produksi' => now()->subDays(4),
                'status' => 'selesai',
                'items' => [
                    ['sku' => 'KYT-KEY-2S', 'jumlah' => 10, 'catatan' => 'Gantungan maskot GameKita'],
                    ['sku' => 'KYT-PC-HOLO', 'jumlah' => 10, 'catatan' => 'Photocard hologram'],
                ],
            ],
        ];

        $petugas = User::where('email', 'petugas@kyata.studio')->firstOrFail();

        foreach ($orders as $sample) {
            if (Order::where('kode_order', $sample['kode_order'])->exists()) {
                continue;
            }

            DB::transaction(function () use ($sample, $petugas) {
                $order = Order::create([
                    'kode_order' => $sample['kode_order'],
                    'customer_id' => Customer::where('email', $sample['customer'])->firstOrFail()->id,
                    'user_id' => $petugas->id,
                    'tanggal_order' => $sample['tanggal_order']->toDateString(),
                    'deadline_produksi' => $sample['deadline_produksi']->toDateString(),
                    'tanggal_selesai' => $sample['status'] === 'selesai'
                        ? $sample['deadline_produksi']->copy()->toDateString()
                        : null,
                    'total_harga' => 0,
                    'status' => $sample['status'],
                ]);

                $total = 0;
                foreach ($sample['items'] as $item) {
                    $product = Product::where('kode_sku', $item['sku'])->lockForUpdate()->firstOrFail();
                    if ($product->stok_bahan < $item['jumlah']) {
                        throw new RuntimeException("Stok {$product->nama_produk} tidak cukup untuk data demo.");
                    }

                    $product->decrement('stok_bahan', $item['jumlah']);
                    $order->orderItems()->create([
                        'product_id' => $product->id,
                        'jumlah' => $item['jumlah'],
                        'harga_deal' => $product->harga_satuan,
                        'catatan_desain' => $item['catatan'],
                    ]);
                    $total += $item['jumlah'] * $product->harga_satuan;
                }

                $order->update(['total_harga' => $total]);
            });
        }
    }
}
