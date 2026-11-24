<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $samples = [
            ['sku' => 'KYT-PIN-58-MAT', 'name' => 'Pin Peniti 58mm Matte', 'variant' => 'Matte', 'price' => 10000, 'stock' => 500, 'category' => 'Button Pin 58mm'],
            ['sku' => 'KYT-PIN-58-GLS', 'name' => 'Pin Peniti 58mm Glossy', 'variant' => 'Glossy', 'price' => 12000, 'stock' => 300, 'category' => 'Button Pin 58mm'],
            ['sku' => 'KYT-STK-DCA6', 'name' => 'Stiker Vinyl Die-Cut A6', 'variant' => 'Die-Cut A6', 'price' => 8000, 'stock' => 300, 'category' => 'Vinyl Sticker'],
            ['sku' => 'KYT-KEY-2S', 'name' => 'Gantungan Kunci Akrilik 2 Sisi', 'variant' => 'Akrilik 2 sisi', 'price' => 25000, 'stock' => 150, 'category' => 'Acrylic Keychain'],
            ['sku' => 'KYT-PC-HOLO', 'name' => 'Photocard Laminasi Hologram', 'variant' => 'Art Paper Hologram', 'price' => 7000, 'stock' => 500, 'category' => 'Photocard Art Paper'],
        ];

        foreach ($samples as $sample) {
            $category = Category::where('nama_kategori', $sample['category'])->firstOrFail();
            Product::firstOrCreate(['kode_sku' => $sample['sku']], [
                'nama_produk' => $sample['name'],
                'varian' => $sample['variant'],
                'harga_satuan' => $sample['price'],
                'stok_bahan' => $sample['stock'],
                'category_id' => $category->id,
            ]);
        }
    }
}
