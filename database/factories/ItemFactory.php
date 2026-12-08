<?php

namespace Database\Factories;

use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Item> */
class ItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'jenis' => fake()->randomElement([Item::JENIS_HILANG, Item::JENIS_DITEMUKAN]),
            'nama' => fake()->words(2, true),
            'kategori' => fake()->randomElement(Item::KATEGORI),
            'tanggal' => fake()->dateTimeBetween('-30 days', 'now')->format('Y-m-d'),
            'lokasi' => fake()->randomElement(['Perpustakaan', 'Area Kantin', 'Ruang Kelas']),
            'deskripsi' => fake()->sentence(),
            'ciri_rahasia' => fake()->sentence(),
            'status' => Item::STATUS_MENUNGGU,
        ];
    }

    public function hilang(): static { return $this->state(['jenis' => Item::JENIS_HILANG]); }
    public function ditemukan(): static { return $this->state(['jenis' => Item::JENIS_DITEMUKAN]); }
    public function terverifikasi(): static { return $this->state(['status' => Item::STATUS_TERVERIFIKASI]); }
    public function dikembalikan(): static { return $this->state(['status' => Item::STATUS_DIKEMBALIKAN]); }
}
