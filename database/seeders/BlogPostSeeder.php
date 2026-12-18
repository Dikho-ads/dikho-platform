<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use Illuminate\Database\Seeder;

class BlogPostSeeder extends Seeder
{
    /**
     * The first blog guides from database/seeders/data/blog_posts.json, published, in en, hi and mr.
     * A guide that already exists (same slug) is left alone, so edits made in /admin/blog stay.
     */
    public function run(): void
    {
        $rows = json_decode(file_get_contents(database_path('seeders/data/blog_posts.json')), true, flags: JSON_THROW_ON_ERROR);

        foreach ($rows as $row) {
            BlogPost::query()->firstOrCreate(['slug' => $row['slug']], [
                'topic' => $row['topic'],
                'title' => $row['title'],
                'summary' => $row['summary'],
                'body' => $row['body'],
                'reading_minutes' => BlogPost::readingMinutes($row['body']['en']),
                'status' => 'published',
                'published_at' => $row['published_at'],
            ]);
        }
    }
}
