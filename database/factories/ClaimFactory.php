<?php

namespace Database\Factories;

use App\Models\Claim;
use App\Models\Item;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Claim> */
class ClaimFactory extends Factory
{
    public function definition(): array
    {
        return [
            'item_id' => Item::factory()->ditemukan()->terverifikasi(),
            'user_id' => User::factory(),
            'bukti_teks' => fake()->sentence(),
            'bukti_foto' => 'bukti-klaim/dummy.jpg',
            'status' => Claim::STATUS_MENUNGGU,
        ];
    }
}
