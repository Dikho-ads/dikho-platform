<?php

namespace Database\Factories;

use App\Models\BlogPost;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BlogPost>
 */
class BlogPostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = 'How to '.fake()->words(4, true);

        return [
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(1, 99999),
            'topic' => 'general',
            'title' => ['en' => ucfirst($title), 'hi' => 'हिंदी शीर्षक', 'mr' => 'मराठी शीर्षक'],
            'summary' => ['en' => 'A short guide for shop owners.', 'hi' => 'दुकानदारों के लिए छोटी गाइड।', 'mr' => 'दुकानदारांसाठी छोटी माहिती.'],
            'body' => ['en' => "## Step one\n\nDo the first thing.\n\n- A point\n- Another point", 'hi' => "## पहला कदम\n\nपहला काम कीजिए।", 'mr' => "## पहिली पायरी\n\nपहिलं काम करा."],
            'reading_minutes' => 2,
            'status' => 'draft',
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => ['status' => 'published', 'published_at' => now()->subDay()]);
    }
}
