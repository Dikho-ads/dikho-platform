<?php

namespace App\Http\Resources;

use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A blog post for the admin editor: every language as written (markdown body), plus status.
 *
 * @mixin BlogPost
 */
class AdminBlogPostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $byLanguage = fn (?array $values): array => collect(BlogPost::LANGUAGES)->mapWithKeys(fn (string $l): array => [$l => (string) ($values[$l] ?? '')])->all();

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'topic' => $this->topic,
            'title' => $byLanguage($this->title),
            'summary' => $byLanguage($this->summary),
            'body' => $byLanguage($this->body),
            'reading_minutes' => $this->reading_minutes,
            'status' => $this->status,
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'author' => $this->author ? ['id' => $this->author->id, 'name' => $this->author->name] : null,
        ];
    }
}
