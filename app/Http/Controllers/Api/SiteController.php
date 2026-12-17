<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Services\SitePresenter;
use App\Services\StarterSite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The owner's view of their website: what it says, which template, and whether it is public.
 */
class SiteController extends Controller
{
    /** Settings kept inside shops.site (the rest live in their own columns). */
    private const SITE_KEYS = [
        'tagline', 'about', 'highlights', 'services', 'steps', 'faqs', 'brands', 'hours', 'socials', 'google_review_url',
        'maps_url', 'lat', 'lng', 'cover_id', 'gallery_ids', 'show_reviews', 'show_prices', 'enquiry_prompt',
    ];

    public function __construct(private SitePresenter $presenter) {}

    public function show(Request $request): JsonResponse
    {
        return $this->respond($this->shop($request));
    }

    public function update(Request $request): JsonResponse
    {
        $shop = $this->shop($request);
        $data = $request->validate($this->rules($shop));

        $site = $shop->site ?? [];
        $edited = [];
        foreach (self::SITE_KEYS as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }
            $value = $this->clean($key, $data[$key]);
            if (in_array($key, StarterSite::FIELDS, true) && ($site[$key] ?? null) != $value) {
                $edited[] = $key;
            }
            $site[$key] = $value;
        }
        $site = StarterSite::markEdited($site, $edited);

        $attributes = ['site' => $site];
        if (array_key_exists('template', $data)) {
            $attributes['site_template'] = $data['template'];
        }
        if (array_key_exists('published', $data)) {
            $attributes['site_published_at'] = $data['published'] ? ($shop->site_published_at ?? now()) : null;
        }
        $shop->update($attributes);

        return $this->respond($shop);
    }

    public function publish(Request $request): JsonResponse
    {
        $shop = $this->shop($request);
        $shop->update(['site_published_at' => $shop->site_published_at ?? now()]);

        return $this->respond($shop);
    }

    public function unpublish(Request $request): JsonResponse
    {
        $shop = $this->shop($request);
        $shop->update(['site_published_at' => null]);

        return $this->respond($shop);
    }

    private function respond(Shop $shop): JsonResponse
    {
        $shop = $shop->refresh();

        return response()->json([
            'data' => $this->presenter->settings($shop),
            'preview' => $this->presenter->publicSite($shop),
            'preview_url' => $this->presenter->previewUrl($shop),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(Shop $shop): array
    {
        $ownMedia = fn (array $kinds) => Rule::exists('media', 'id')->where('shop_id', $shop->id)->whereIn('kind', $kinds);
        $time = ['nullable', 'date_format:H:i'];

        return [
            'template' => ['sometimes', 'nullable', Rule::in(array_keys(config('business.templates')))],
            'published' => ['sometimes', 'boolean'],
            'tagline' => ['sometimes', 'nullable', 'string', 'max:120'],
            'about' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'highlights' => ['sometimes', 'array', 'max:8'],
            'highlights.*.title' => ['nullable', 'string', 'max:80'],
            'highlights.*.text' => ['nullable', 'string', 'max:300'],
            'services' => ['sometimes', 'array', 'max:30'],
            'services.*.name' => ['nullable', 'string', 'max:80'],
            'services.*.detail' => ['nullable', 'string', 'max:200'],
            'services.*.price' => ['nullable', 'string', 'max:40'],
            'steps' => ['sometimes', 'array', 'max:8'],
            'steps.*.title' => ['nullable', 'string', 'max:80'],
            'steps.*.text' => ['nullable', 'string', 'max:300'],
            'faqs' => ['sometimes', 'array', 'max:12'],
            'faqs.*.q' => ['nullable', 'string', 'max:200'],
            'faqs.*.a' => ['nullable', 'string', 'max:800'],
            'brands' => ['sometimes', 'array', 'max:30'],
            'brands.*' => ['nullable', 'string', 'max:40'],
            'hours' => ['sometimes', 'array', 'max:8'],
            'hours.*.days' => ['nullable', 'string', 'max:40'],
            'hours.*.opens' => $time,
            'hours.*.closes' => $time,
            'hours.*.closed' => ['nullable', 'boolean'],
            'socials' => ['sometimes', 'array'],
            'socials.instagram' => ['nullable', 'string', 'max:200'],
            'socials.facebook' => ['nullable', 'string', 'max:200'],
            'socials.youtube' => ['nullable', 'string', 'max:200'],
            'socials.website' => ['nullable', 'string', 'max:200'],
            'google_review_url' => ['sometimes', 'nullable', 'url:http,https', 'max:300'],
            'maps_url' => ['sometimes', 'nullable', 'url:http,https', 'max:300'],
            'lat' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'lng' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'cover_id' => ['sometimes', 'nullable', 'integer', $ownMedia(['cover', 'photo'])],
            'gallery_ids' => ['sometimes', 'array', 'max:40'],
            'gallery_ids.*' => ['integer', $ownMedia(['photo'])],
            'show_reviews' => ['sometimes', 'boolean'],
            'show_prices' => ['sometimes', 'boolean'],
            'enquiry_prompt' => ['sometimes', 'nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Trims text, drops empty rows and fixes the shape of each setting.
     */
    private function clean(string $key, mixed $value): mixed
    {
        $text = fn (mixed $v): ?string => is_string($v) && trim($v) !== '' ? trim($v) : null;

        return match ($key) {
            'tagline', 'about', 'enquiry_prompt', 'google_review_url', 'maps_url' => $text($value),
            'highlights', 'steps' => $this->rows($value, 'title', 'text'),
            'faqs' => $this->rows($value, 'q', 'a'),
            'services' => array_values(array_filter(array_map(fn (array $s): array => [
                'name' => trim((string) $s['name']),
                'detail' => $text($s['detail'] ?? null) ?? '',
                'price' => $text($s['price'] ?? null),
            ], (array) $value), fn (array $s): bool => $s['name'] !== '')),
            'brands' => array_values(array_unique(array_filter(array_map(fn ($b): string => trim((string) $b), (array) $value), fn (string $b): bool => $b !== ''))),
            'hours' => array_values(array_map(fn (array $h): array => [
                'days' => trim((string) $h['days']),
                'opens' => ! empty($h['closed']) ? null : ($h['opens'] ?? null),
                'closes' => ! empty($h['closed']) ? null : ($h['closes'] ?? null),
                'closed' => ! empty($h['closed']),
            ], array_filter((array) $value, fn (array $h): bool => filled($h['days'] ?? null)))),
            'socials' => [
                'instagram' => $this->social($value['instagram'] ?? null, 'https://www.instagram.com/'),
                'facebook' => $this->social($value['facebook'] ?? null, 'https://www.facebook.com/'),
                'youtube' => $this->social($value['youtube'] ?? null, 'https://www.youtube.com/'),
                'website' => $this->social($value['website'] ?? null, null),
            ],
            'lat', 'lng' => $value === null ? null : round((float) $value, 6),
            'cover_id' => $value === null ? null : (int) $value,
            'gallery_ids' => array_values(array_unique(array_map('intval', (array) $value))),
            'show_reviews', 'show_prices' => (bool) $value,
            default => $value,
        };
    }

    /**
     * @return list<array<string, string>>
     */
    private function rows(mixed $value, string $a, string $b): array
    {
        return array_values(array_filter(array_map(fn (array $row): array => [
            $a => trim((string) $row[$a]),
            $b => trim((string) ($row[$b] ?? '')),
        ], (array) $value), fn (array $row): bool => $row[$a] !== ''));
    }

    /**
     * A link from what the owner typed: a full address, a domain, or just an Instagram-style handle.
     */
    private function social(mixed $value, ?string $base): ?string
    {
        $value = is_string($value) ? trim($value) : '';
        if ($value === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $value)) {
            return $value;
        }
        if ($base !== null && preg_match('/^@?[A-Za-z0-9._-]+$/', $value)) {
            return $base.ltrim($value, '@');
        }

        return 'https://'.ltrim($value, '/');
    }
}
