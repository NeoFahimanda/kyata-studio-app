<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        $nama = fake()->name();

        return [
            'nama' => $nama,
            'instansi_komunitas' => fake()->randomElement(['E2C', 'Janaka', 'HIMIT', 'Umum']),
            'email' => Str::slug($nama, '.').fake()->unique()->numerify('###').'@example.test',
            'nomor_telepon' => fake()->numerify('08##########'),
            'alamat' => fake()->address(),
            'tier' => fake()->randomElement(['reguler', 'komunitas']),
            'status' => fake()->randomElement(['aktif', 'aktif', 'aktif', 'nonaktif']),
        ];
    }
}
