<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shop_id' => Shop::factory(),
            'name' => fake()->firstName().' '.fake()->lastName(),
            'phone' => fake()->randomElement(['9', '8', '7']).fake()->unique()->numerify('#########'),
            'stage' => 'regular',
            'status' => 'won',
            'whatsapp_consent' => true,
            'visits' => 3,
            'last_visit_on' => now()->subDays(10)->toDateString(),
        ];
    }

    public function lapsed(): static
    {
        return $this->state(fn (): array => ['stage' => 'lapsed', 'last_visit_on' => now()->subDays(60)->toDateString()]);
    }

    /**
     * Someone who asked but has not bought yet.
     */
    public function lead(string $status = 'new'): static
    {
        return $this->state(fn (): array => ['status' => $status, 'stage' => 'new', 'visits' => 0, 'last_visit_on' => null, 'whatsapp_consent' => false, 'source' => 'website']);
    }
}
