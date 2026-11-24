<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $category = Category::query()->inRandomOrder()->first();
        $catalog = [
            'Button Pin 58mm' => [
                ['Pin Peniti 58mm Matte', 'Matte', 10000],
                ['Pin Peniti 58mm Glossy', 'Glossy', 12000],
            ],
            'Vinyl Sticker' => [['Stiker Vinyl Die-Cut A6', 'Die-Cut A6', 8000]],
            'Acrylic Keychain' => [['Gantungan Kunci Akrilik 2 Sisi', 'Akrilik 2 sisi', 25000]],
            'Photocard Art Paper' => [['Photocard Laminasi Hologram', 'Art Paper Hologram', 7000]],
            'Lanyard' => [['Lanyard Custom', 'Polyester', 18000]],
        ];
        $product = fake()->randomElement($catalog[$category?->nama_kategori] ?? $catalog['Button Pin 58mm']);

        return [
            'kode_sku' => fake()->unique()->bothify('KYT-???-####'),
            'nama_produk' => $product[0],
            'varian' => $product[1],
            'harga_satuan' => $product[2],
            'stok_bahan' => fake()->numberBetween(10, 100),
            'category_id' => $category?->id,
        ];
    }
}
