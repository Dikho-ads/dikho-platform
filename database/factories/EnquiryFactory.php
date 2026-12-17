<?php

namespace Database\Factories;

use App\Models\Enquiry;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enquiry>
 */
class EnquiryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shop_id' => Shop::factory(),
            'source' => 'website',
            'name' => fake()->firstName().' '.fake()->lastName(),
            'phone' => fake()->randomElement(['9', '8', '7']).fake()->numerify('#########'),
            'message' => 'Is this available today? Please share the price.',
            'status' => 'new',
        ];
    }

    public function replied(): static
    {
        return $this->state(fn (): array => ['status' => 'replied', 'handled_at' => now()]);
    }
}
