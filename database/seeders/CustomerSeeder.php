<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            ['nama' => 'EEPIS English Community', 'instansi_komunitas' => 'E2C', 'email' => 'e2c@kyata.example.test', 'nomor_telepon' => '081200000101', 'alamat' => 'Kampus PENS, Surabaya', 'tier' => 'komunitas'],
            ['nama' => 'Janaka PENS', 'instansi_komunitas' => 'Janaka PENS', 'email' => 'janaka@kyata.example.test', 'nomor_telepon' => '081200000102', 'alamat' => 'Kampus PENS, Surabaya', 'tier' => 'komunitas'],
            ['nama' => 'BPH HIMIT PENS', 'instansi_komunitas' => 'HIMIT PENS', 'email' => 'himit@kyata.example.test', 'nomor_telepon' => '081200000103', 'alamat' => 'Kampus PENS, Surabaya', 'tier' => 'komunitas'],
            ['nama' => 'GameKita PENS', 'instansi_komunitas' => 'GameKita PENS', 'email' => 'gamekita@kyata.example.test', 'nomor_telepon' => '081200000104', 'alamat' => 'Kampus PENS, Surabaya', 'tier' => 'komunitas'],
            ['nama' => 'Nadia Putri', 'instansi_komunitas' => 'Umum', 'email' => 'nadia.putri@example.test', 'nomor_telepon' => '081200000201', 'alamat' => 'Surabaya, Jawa Timur', 'tier' => 'reguler'],
            ['nama' => 'Raka Pratama', 'instansi_komunitas' => 'Umum', 'email' => 'raka.pratama@example.test', 'nomor_telepon' => '081200000202', 'alamat' => 'Sidoarjo, Jawa Timur', 'tier' => 'reguler'],
            ['nama' => 'Dimas Arkan', 'instansi_komunitas' => 'Umum', 'email' => 'dimas.arkan@example.test', 'nomor_telepon' => '081200000203', 'alamat' => 'Gresik, Jawa Timur', 'tier' => 'reguler'],
        ];

        foreach ($customers as $customer) {
            Customer::updateOrCreate(
                ['email' => $customer['email']],
                [...$customer, 'status' => 'aktif'],
            );
        }
    }
}
