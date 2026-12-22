<?php

namespace Database\Factories;

use App\Models\Shop;
use App\Models\ShopSlugRedirect;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ShopSlugRedirect>
 */
class ShopSlugRedirectFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shop_id' => Shop::factory(),
            'slug' => 'old-'.Str::lower(Str::random(8)),
        ];
    }
}
