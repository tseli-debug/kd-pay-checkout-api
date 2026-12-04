<?php

namespace Database\Factories;

use App\Models\MerchantAccount;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MerchantAccount>
 */
class MerchantAccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'merchant_id' => User::factory(),
            'name' => fake()->company(),
            'country_code' => 'LS',
            'provider' => 'mpesa',
            'short_code' => fake()->unique()->numerify('######'),
            'currency' => 'LSL',
            'is_active' => true,
        ];
    }

    public function verified(): static
    {
        return $this->state(fn (array $attributes): array => ['verified_at' => now()]);
    }
}
