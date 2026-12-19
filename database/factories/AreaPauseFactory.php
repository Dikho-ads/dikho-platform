<?php

namespace Database\Factories;

use App\Models\AreaPause;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AreaPause>
 */
class AreaPauseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => fake()->unique()->slug(2),
            'regions' => ['pune'],
            'starts_on' => today()->toDateString(),
            'ends_on' => today()->addDays(3)->toDateString(),
            'sensitivity' => 'disaster',
            'title' => ['en' => 'Floods in Pune', 'hi' => 'पुणे में बाढ़', 'mr' => 'पुण्यात पूर'],
            'guidance' => ['en' => 'Hold cheerful offers for a few days.', 'hi' => 'कुछ दिन खुशी वाले ऑफ़र रोक दें।', 'mr' => 'काही दिवस आनंदाच्या ऑफर थांबवा.'],
        ];
    }
}
