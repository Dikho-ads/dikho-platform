<?php

namespace Database\Factories;

use App\Models\FreeGrant;
use App\Models\User;
use App\Services\EmailAddress;
use App\Services\FreePosts;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FreeGrant>
 */
class FreeGrantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'email_key' => EmailAddress::fingerprint(fake()->unique()->safeEmail()),
            'phone_key' => EmailAddress::fingerprint(fake()->unique()->numerify('98########')),
            'device_key' => null,
            'ip_key' => null,
            'posts' => FreePosts::LIMIT,
            'refused_because' => null,
            'created_at' => now(),
        ];
    }

    /**
     * A grant that was refused because the identity had already been used.
     */
    public function refused(string $because = 'email'): static
    {
        return $this->state(fn (): array => ['posts' => 0, 'refused_because' => $because]);
    }
}
