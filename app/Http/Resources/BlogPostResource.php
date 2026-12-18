<?php

namespace App\Http\Resources;

use App\Models\BlogPost;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A blog post for readers, in the language the request asks for (English when that language has
 * no text). The body comes as safe HTML, and only on the single-post endpoint.
 *
 * @mixin BlogPost
 */
class BlogPostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = in_array(app()->getLocale(), BlogPost::LANGUAGES, true) ? app()->getLocale() : 'en';

        return [
            'slug' => $this->slug,
            'topic' => $this->topic,
            'language' => $this->languageFor('title', $locale),
            'title' => $this->text('title', $locale),
            'summary' => $this->text('summary', $locale),
            'reading_minutes' => $this->reading_minutes,
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'body_html' => $this->when($request->routeIs('api.blog.show'), fn (): string => BlogPost::toHtml($this->text('body', $locale))),
            'body_language' => $this->when($request->routeIs('api.blog.show'), fn (): string => $this->languageFor('body', $locale)),
        ];
    }
}
