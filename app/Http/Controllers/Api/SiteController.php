<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Services\BusinessTypes;
use App\Services\MediaStore;
use App\Services\SiteAddress;
use App\Services\SiteCustom;
use App\Services\SitePresenter;
use App\Services\SiteRules;
use App\Services\StarterSite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The owner's view of their website: what it says, which template, and whether it is public.
 */
class SiteController extends Controller
{
    /** Settings kept inside shops.site (the rest live in their own columns). */
    private const SITE_KEYS = [
        'tagline', 'about', 'highlights', 'services', 'steps', 'faqs', 'brands', 'hours', 'socials', 'google_review_url',
        'maps_url', 'lat', 'lng', 'cover_id', 'gallery_ids', 'show_reviews', 'show_prices', 'enquiry_prompt', 'offer',
        'legal', 'rates', 'people', 'faq_basics', 'show_enquiry',
    ];

    public function __construct(private SitePresenter $presenter, private SiteAddress $address, private SiteRules $siteRules, private SiteCustom $custom) {}

    public function show(Request $request): JsonResponse
    {
        return $this->respond($this->shop($request));
    }

    public function update(Request $request, MediaStore $media): JsonResponse
    {
        $shop = $this->shop($request);
        $data = $request->validate($this->rules($shop, $request->input('legal')), $this->siteRules->messages());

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
            if ($key === 'rates' && ($site['rates'] ?? []) != $value) {
                $site['rates_updated_on'] = $value === [] ? null : now()->toDateString();
            }
            $site[$key] = $value;
        }
        if (array_key_exists('custom', $data)) {
            $site['custom'] = $this->custom->merge($site['custom'] ?? [], $data['custom']);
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
        if (array_key_exists('legal', $data)) {
            $media->pruneCertificates($shop);
        }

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

    /**
     * Whether an address can be used, and free ones that fit the business.
     */
    public function checkAddress(Request $request): JsonResponse
    {
        $shop = $this->shop($request);
        $data = $request->validate(['slug' => ['required', 'string', 'max:200']]);
        $slug = $this->address->normalise($data['slug']);
        $problem = $slug === $shop->slug ? null : $this->address->problem($slug, $shop);

        return response()->json([
            'slug' => $slug,
            'current' => $slug === $shop->slug,
            'available' => $problem === null,
            'problem' => $problem,
            'message' => $problem ? $this->addressMessage($problem) : null,
            'suggestions' => $problem ? $this->address->suggestions($shop, $data['slug']) : [],
        ]);
    }

    /**
     * Moves the website to a new address. The old address keeps working and sends visitors to the new one.
     */
    public function changeAddress(Request $request): JsonResponse
    {
        $shop = $this->shop($request);
        $data = $request->validate(['slug' => ['required', 'string', 'max:200']]);
        $slug = $this->address->normalise($data['slug']);
        $problem = $slug === $shop->slug ? null : $this->address->problem($slug, $shop);
        if ($problem !== null) {
            throw ValidationException::withMessages(['slug' => $this->addressMessage($problem)]);
        }

        return $this->respond($this->address->change($shop, $slug));
    }

    private function addressMessage(string $problem): string
    {
        return match ($problem) {
            'short' => __('Use at least :n letters or numbers.', ['n' => SiteAddress::MIN]),
            'long' => __('Use at most :n letters or numbers.', ['n' => SiteAddress::MAX]),
            'format' => __('Use English letters and numbers, with dashes between words.'),
            'reserved' => __('This word is kept for Dikho pages. Try another.'),
            default => __('Another business already uses this address. Try one of these.'),
        };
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
     * @param  mixed  $legal  the legal details as sent
     * @return array<string, mixed>
     */
    private function rules(Shop $shop, mixed $legal = null): array
    {
        $ownMedia = fn (array $kinds) => Rule::exists('media', 'id')->where('shop_id', $shop->id)->whereIn('kind', $kinds);
        $time = ['nullable', 'date_format:H:i'];

        return [
            'template' => ['sometimes', 'nullable', Rule::in(app(BusinessTypes::class)->designKeys())],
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
            'show_enquiry' => ['sometimes', 'boolean'],
            'faq_basics' => ['sometimes', 'boolean'],
            'enquiry_prompt' => ['sometimes', 'nullable', 'string', 'max:100'],
            'offer' => ['sometimes', 'nullable', 'array'],
            'offer.title' => ['required_with:offer', 'nullable', 'string', 'max:80'],
            'offer.detail' => ['nullable', 'string', 'max:160'],
            'offer.ends_on' => ['nullable', 'date_format:Y-m-d'],
        ] + $this->siteRules->validation($shop, $legal) + $this->custom->validation($shop);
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
            'legal' => $this->siteRules->clean($value),
            'rates' => $this->siteRules->cleanRates($value),
            'people' => $this->siteRules->cleanPeople($value),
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
            'show_reviews', 'show_prices', 'show_enquiry', 'faq_basics' => (bool) $value,
            'offer' => is_array($value) && $text($value['title'] ?? null) !== null ? [
                'title' => $text($value['title']),
                'detail' => $text($value['detail'] ?? null),
                'ends_on' => $text($value['ends_on'] ?? null),
            ] : null,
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
