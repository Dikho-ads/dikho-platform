<?php

namespace App\Services;

use App\Models\ContentItem;
use App\Models\Media;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Support\Facades\Storage;

/**
 * How platform records look to dikho-backend (contract: dikho-backend docs/ARCHITECTURE.md, section 8).
 */
final class BackendMapping
{
    public const INDUSTRIES = [
        'mobile' => 'mobile_shop',
        'kirana' => 'grocery',
        'sweets' => 'sweets',
        'salon' => 'beauty_salon',
        'clinic' => 'healthcare_clinic',
        'coaching' => 'coaching_classes',
    ];

    public const VISUAL_TYPES = ['post', 'status', 'carousel', 'reel', 'ad', 'google_post', 'print'];

    public const REGION = 'maharashtra';

    /** Most photos one design request may carry. */
    public const MAX_PHOTOS = 4;

    /** Customer stages and how the AI reads them. */
    private const CUSTOMER_STAGES = ['new' => 'New customers', 'regular' => 'Regulars', 'at_risk' => 'Not seen for a while', 'lapsed' => 'Lapsed (stopped coming)'];

    private const RATIO_FORMATS = ['4:5' => 'portrait_4_5', '1:1' => 'square', '9:16' => 'story_9_16', 'A5' => 'a4_portrait'];

    public static function industry(string $category): string
    {
        return self::INDUSTRIES[$category] ?? 'general';
    }

    /**
     * Event weights keyed by industry, turned back into platform categories.
     *
     * @param  array<string, mixed>  $weights
     * @return array<string, float>
     */
    public static function categoryWeights(array $weights): array
    {
        $out = [];
        foreach (self::INDUSTRIES as $category => $industry) {
            if (isset($weights[$industry]) && is_numeric($weights[$industry])) {
                $out[$category] = round(max(0, min(1, (float) $weights[$industry])), 2);
            }
        }

        return $out;
    }

    public static function isVisual(string $type): bool
    {
        return in_array($type, self::VISUAL_TYPES, true);
    }

    public static function format(ContentItem $item): ?string
    {
        return match ($item->type) {
            'status', 'reel' => 'story_9_16',
            'print' => 'a4_portrait',
            default => self::RATIO_FORMATS[$item->ratio] ?? null,
        };
    }

    /**
     * @return array<string, mixed>
     */
    public static function shop(Shop $shop): array
    {
        $brand = $shop->brand ?? [];
        $languages = array_values(array_intersect($shop->languages ?? [], ['en', 'hi', 'mr'])) ?: ['en'];
        $colors = array_values(array_filter($brand['colors'] ?? [], fn ($c): bool => is_string($c) && preg_match('/^#[0-9a-f]{3,8}$/i', $c) === 1));

        return [
            'name' => $shop->name,
            'nameLocal' => $shop->name_local,
            'category' => $shop->category,
            'industry' => self::industry($shop->category),
            'city' => $shop->city,
            'area' => $shop->area,
            'address' => implode(', ', array_filter([$shop->address, $shop->landmark])) ?: null,
            'pincode' => $shop->pincode,
            'region' => self::REGION,
            'phone' => $shop->phone,
            'whatsapp' => $shop->whatsapp,
            'languages' => $languages,
            'language' => $languages[0],
            'tagline' => filled($brand['tagline'] ?? null) ? (string) $brand['tagline'] : null,
            'colors' => $colors ?: null,
            // How posts should speak, then how they should look (Settings › Brand).
            'tone' => implode('; ', array_filter([
                filled($brand['voice'] ?? null) ? 'voice: '.$brand['voice'] : null,
                filled($brand['feel'] ?? null) ? 'look: '.mb_strtolower((string) $brand['feel']) : null,
            ])) ?: null,
            'logoUrl' => $shop->logo_path ? Storage::disk('public')->url($shop->logo_path) : null,
            'products' => $shop->products->map(fn (Product $p): array => [
                'name' => $p->name,
                'price' => self::rupees($p->price_paise),
                'mrp' => self::rupees($p->mrp_paise),
                'offer' => $p->offer,
                'isHero' => $p->is_hero,
            ])->values()->all(),
            'goal' => $shop->goal,
            'audience' => $shop->audience ?: null,
            'customers' => self::customers($shop),
            'autoCreatives' => $shop->isSetupComplete(),
        ];
    }

    /**
     * How many customers the business has in each stage, so the AI knows who it is talking to.
     *
     * @return array{total: int, groups: list<array{key: string, label: string, count: int}>}
     */
    public static function customers(Shop $shop): array
    {
        $counts = $shop->customers()->selectRaw('stage, count(*) as total')->groupBy('stage')->pluck('total', 'stage');
        $groups = [];
        foreach (self::CUSTOMER_STAGES as $stage => $label) {
            if ((int) ($counts[$stage] ?? 0) > 0) {
                $groups[] = ['key' => $stage, 'label' => $label, 'count' => (int) $counts[$stage]];
            }
        }

        return ['total' => (int) $counts->sum(), 'groups' => $groups];
    }

    /**
     * @return array<string, mixed>
     */
    public static function designRequest(ContentItem $item): array
    {
        return array_filter([
            'shopRef' => (string) $item->shop_id,
            'externalRef' => 'content:'.$item->id,
            'brief' => [
                'type' => $item->type,
                'title' => $item->title,
                'hook' => $item->hook,
                'subline' => $item->subline,
                'cta' => $item->cta,
                'terms' => $item->terms,
                'angle' => $item->angle,
                'occasion' => $item->occasion ? ['slug' => $item->occasion->slug, 'name' => $item->occasion->name] : null,
                'product' => $item->product ? ['name' => $item->product->name, 'price' => self::rupees($item->product->price_paise), 'offer' => $item->product->offer] : null,
            ],
            'language' => $item->language,
            'format' => self::format($item),
            'variants' => (int) config('services.dikho_backend.design_variants', 1),
            'scheduledFor' => $item->scheduled_at?->toIso8601String(),
            'photos' => self::ownerPhotos($item),
            'postCopy' => true,
            'postCopyLater' => true,
        ], fn ($value): bool => $value !== null && $value !== []);
    }

    /**
     * Public URLs of the photos the owner chose for this post, so the design uses their own pictures.
     *
     * @return list<string>
     */
    public static function ownerPhotos(ContentItem $item): array
    {
        $ids = array_values(array_filter((array) ($item->design_meta['photo_ids'] ?? []), 'is_int'));
        if ($ids === []) {
            return [];
        }

        return $item->shop->media()->whereIn('id', $ids)->whereIn('kind', ContentDesigns::PHOTO_KINDS)->orderBy('sort')->orderBy('id')->limit(self::MAX_PHOTOS)
            ->get()
            ->map(fn (Media $m): string => Storage::disk('public')->url($m->path))
            ->all();
    }

    private static function rupees(?int $paise): ?string
    {
        return $paise === null ? null : '₹'.number_format($paise / 100, $paise % 100 === 0 ? 0 : 2);
    }
}
