<?php

namespace Database\Factories;

use App\Models\Feedback;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Feedback>
 */
class FeedbackFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shop_id' => Shop::factory(),
            'name' => fake()->firstName(),
            'rating' => 5,
            'comment' => 'Good service and fair price.',
            'source' => 'website',
        ];
    }

    public function unhappy(): static
    {
        return $this->state(fn (): array => ['rating' => 2, 'comment' => 'Had to wait a long time.']);
    }
}
