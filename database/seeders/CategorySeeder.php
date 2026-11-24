<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['nama_kategori' => 'Button Pin 58mm', 'deskripsi' => 'Button pin custom ukuran 58mm.'],
            ['nama_kategori' => 'Vinyl Sticker', 'deskripsi' => 'Stiker vinyl dengan pilihan finishing.'],
            ['nama_kategori' => 'Acrylic Keychain', 'deskripsi' => 'Gantungan kunci akrilik custom.'],
            ['nama_kategori' => 'Photocard Art Paper', 'deskripsi' => 'Photocard berbahan art paper dengan finishing custom.'],
            ['nama_kategori' => 'Lanyard', 'deskripsi' => 'Lanyard custom untuk komunitas dan acara.'],
        ] as $category) {
            Category::updateOrCreate(['nama_kategori' => $category['nama_kategori']], $category);
        }
    }
}
