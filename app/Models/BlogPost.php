<?php

namespace App\Models;

use Database\Factories\BlogPostFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A guide on the public blog. Title, summary and body hold one text per language
 * (en, hi, mr); the body is markdown. Only published posts with a past publish date are public.
 */
#[Fillable(['slug', 'topic', 'title', 'summary', 'body', 'reading_minutes', 'status', 'published_at', 'author_id'])]
class BlogPost extends Model
{
    /** @use HasFactory<BlogPostFactory> */
    use HasFactory;

    public const LANGUAGES = ['en', 'hi', 'mr'];

    public const TOPICS = ['google', 'whatsapp', 'reviews', 'festivals', 'marketing', 'general'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'title' => 'array',
            'summary' => 'array',
            'body' => 'array',
            'reading_minutes' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * Posts anyone can read: published, with a publish date that has come.
     *
     * @param  Builder<BlogPost>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    /**
     * The text of a field in a language, falling back to English when that language is empty.
     *
     * @param  'title'|'summary'|'body'  $field
     */
    public function text(string $field, string $locale): string
    {
        $values = $this->{$field} ?? [];

        return trim((string) (($values[$locale] ?? '') !== '' ? $values[$locale] : ($values['en'] ?? '')));
    }

    /**
     * The language a field is actually shown in (the asked one, or English as the fallback).
     */
    public function languageFor(string $field, string $locale): string
    {
        return trim((string) ($this->{$field}[$locale] ?? '')) !== '' ? $locale : 'en';
    }

    /**
     * Markdown to safe HTML: raw HTML in the markdown is removed and unsafe links are dropped.
     */
    public static function toHtml(string $markdown): string
    {
        return (string) Str::markdown($markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    /**
     * About 200 words a minute, at least one minute.
     */
    public static function readingMinutes(string $markdown): int
    {
        $words = count(preg_split('/\s+/u', trim(strip_tags($markdown)), -1, PREG_SPLIT_NO_EMPTY) ?: []);

        return max(1, min(60, (int) ceil($words / 200)));
    }
}
