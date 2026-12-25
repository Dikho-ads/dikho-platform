<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Feedback;
use App\Models\Media;
use App\Models\Product;
use App\Models\Shop;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

/**
 * Turns a shop into what the website needs: SiteSettings for the owner's editor and PublicSite
 * for the public page (see docs/work/real-platform-build/API.md). Also signs preview links.
 */
class SitePresenter
{
    public const DAYS = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];

    /** @var array<string, list<string>> */
    private const DAY_NAMES = [
        'en' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
        'hi' => ['सोम', 'मंगल', 'बुध', 'गुरु', 'शुक्र', 'शनि', 'रवि'],
        'mr' => ['सोम', 'मंगळ', 'बुध', 'गुरु', 'शुक्र', 'शनि', 'रवि'],
    ];

    /** @var array<string, array<string, string>> */
    private const WORDS = [
        'en' => [
            'every_day' => 'Every day', 'except' => 'Every day except :day', 'closed' => 'Closed',
            'open_till' => 'Open till :time', 'opens_at' => 'Opens at :time', 'opens_tomorrow' => 'Opens tomorrow at :time', 'opens_on' => 'Opens :day at :time',
            'hello' => 'Hello :shop, I saw your website.', 'customer' => 'Customer', 'title' => ':name – :type in :city', 'title_area' => ':name – :type in :area, :city', 'title_plain' => ':name – :type',
            'seo_call' => 'Call or WhatsApp :phone.', 'seo_plain' => ':name, :type in :place.',
        ],
        'hi' => [
            'every_day' => 'रोज़', 'except' => ':day को छोड़कर रोज़', 'closed' => 'बंद',
            'open_till' => ':time तक खुला', 'opens_at' => ':time बजे खुलेगा', 'opens_tomorrow' => 'कल :time खुलेगा', 'opens_on' => ':day को :time खुलेगा',
            'hello' => 'नमस्ते :shop, मैंने आपकी वेबसाइट देखी।', 'customer' => 'ग्राहक', 'title' => ':name – :city में :type', 'title_area' => ':name – :area, :city में :type', 'title_plain' => ':name – :type',
            'seo_call' => 'कॉल या WhatsApp करें: :phone', 'seo_plain' => ':name, :place में :type।',
        ],
        'mr' => [
            'every_day' => 'रोज', 'except' => ':day वगळता रोज', 'closed' => 'बंद',
            'open_till' => ':time पर्यंत उघडे', 'opens_at' => ':time ला उघडेल', 'opens_tomorrow' => 'उद्या :time ला उघडेल', 'opens_on' => ':day ला :time ला उघडेल',
            'hello' => 'नमस्कार :shop, मी तुमची वेबसाइट पाहिली.', 'customer' => 'ग्राहक', 'title' => ':name – :city मधील :type', 'title_area' => ':name – :area, :city मधील :type', 'title_plain' => ':name – :type',
            'seo_call' => 'कॉल किंवा WhatsApp करा: :phone', 'seo_plain' => ':name, :place मधील :type.',
        ],
    ];

    public function __construct(private BusinessTypes $types, private SiteRules $rules, private SiteCustom $custom) {}

    /**
     * What the owner can edit, with the defaults a new site starts from.
     *
     * @return array<string, mixed>
     */
    public function settings(Shop $shop): array
    {
        $site = $shop->site ?? [];
        $lang = ConsentText::language($shop);
        $photos = $shop->media()->where('kind', 'photo')->orderBy('sort')->orderBy('id')->pluck('id')->all();
        $cover = $shop->media()->where('kind', 'cover')->latest('id')->value('id');

        return [
            'template' => $this->types->shopTemplate($shop),
            'group' => $this->types->groupOf($shop->business_type ?: BusinessTypes::DEFAULT_TYPE),
            'slug' => $shop->slug,
            'old_addresses' => $shop->slugRedirects()->latest('id')->pluck('slug')->all(),
            'published' => $shop->isSitePublished(),
            'published_at' => $shop->site_published_at?->toIso8601String(),
            'url' => "/business/{$shop->slug}",
            'views_30d' => (int) $shop->dailyMetrics()->where('channel', 'website')->where('date', '>=', now()->subDays(30)->toDateString())->sum('views'),
            'tagline' => $site['tagline'] ?? null,
            'about' => $site['about'] ?? null,
            'highlights' => array_values($site['highlights'] ?? []),
            'services' => array_values($site['services'] ?? []),
            'steps' => array_values($site['steps'] ?? []),
            'faqs' => array_values($site['faqs'] ?? []),
            'brands' => array_values($site['brands'] ?? []),
            'hours' => $this->hoursSetting($shop, $lang),
            'socials' => [
                'instagram' => $site['socials']['instagram'] ?? null,
                'facebook' => $site['socials']['facebook'] ?? null,
                'youtube' => $site['socials']['youtube'] ?? null,
                'website' => $site['socials']['website'] ?? null,
            ],
            'google_review_url' => $site['google_review_url'] ?? null,
            'maps_url' => $site['maps_url'] ?? null,
            'lat' => isset($site['lat']) ? (float) $site['lat'] : null,
            'lng' => isset($site['lng']) ? (float) $site['lng'] : null,
            'cover_id' => $site['cover_id'] ?? $cover,
            'gallery_ids' => isset($site['gallery_ids']) && is_array($site['gallery_ids']) ? array_values($site['gallery_ids']) : $photos,
            'show_reviews' => (bool) ($site['show_reviews'] ?? true),
            'show_prices' => (bool) ($site['show_prices'] ?? true),
            'show_enquiry' => (bool) ($site['show_enquiry'] ?? true),
            'faq_basics' => (bool) ($site['faq_basics'] ?? true),
            'enquiry_prompt' => $site['enquiry_prompt'] ?? null,
            'offer' => is_array($site['offer'] ?? null) ? $site['offer'] : null,
            'legal' => $this->rules->savedLegal($shop, $shop->media()->where('kind', 'certificate')->get()),
            'rates' => array_values($site['rates'] ?? []),
            'rates_updated_on' => $site['rates_updated_on'] ?? null,
            'people' => array_values($site['people'] ?? []),
            'rules' => $this->rules->forShop($shop),
            'custom' => (object) ($site['custom'] ?? []),
        ];
    }

    /**
     * The public page's data. `$lang` (en|hi|mr) is used only when the shop offers it; `$template`
     * overrides the shop's template (preview only).
     *
     * @return array<string, mixed>
     */
    public function publicSite(Shop $shop, ?string $lang = null, ?string $template = null): array
    {
        $site = $shop->site ?? [];
        $lang = ConsentText::language($shop, $lang);
        $words = self::WORDS[$lang];
        $showPrices = (bool) ($site['show_prices'] ?? true);
        $type = $shop->business_type ?: BusinessTypes::DEFAULT_TYPE;
        $group = $this->types->groupOf($type);
        $typeLabel = $this->types->label($type, $lang);
        $media = $shop->media()->orderBy('sort')->orderBy('id')->get();

        $logo = $shop->logo_path ? '/storage/'.ltrim($shop->logo_path, '/') : $media->where('kind', 'logo')->last()?->url();
        $coverMedia = isset($site['cover_id']) ? $media->firstWhere('id', $site['cover_id']) : null;
        $coverMedia ??= $media->where('kind', 'cover')->last();
        $cover = $coverMedia?->url();

        $galleryIds = isset($site['gallery_ids']) && is_array($site['gallery_ids']) ? $site['gallery_ids'] : null;
        $gallery = $media->where('kind', 'photo')
            ->when($galleryIds !== null, fn ($items) => $items->whereIn('id', $galleryIds)->sortBy(fn (Media $m): int => (int) array_search($m->id, $galleryIds, true)))
            ->map(fn (Media $m): array => ['url' => $m->url(), 'caption' => $m->caption])
            ->values()->all();

        $hours = $this->resolveHours($shop, $lang);
        $about = $this->blankToNull($site['about'] ?? null);
        $tagline = $this->blankToNull($site['tagline'] ?? null);
        $image = $cover ?? $logo;
        $city = $this->blankToNull($shop->city);
        $name = trim($shop->name);
        $rules = $this->rules->forShop($shop);
        $offers = $rules['offers'] ? $this->offers($shop, $lang) : [];

        return [
            'slug' => $shop->slug,
            'name' => $name,
            'name_local' => $this->blankToNull($shop->name_local),
            'locale' => $lang,
            'languages' => array_values(array_intersect($shop->languages ?? ['en'], ConsentText::LANGUAGES)) ?: ['en'],
            'template' => $this->types->isDesign($template) ? $template : $this->types->shopTemplate($shop),
            'custom' => $this->custom->public($shop, $media),
            'type' => [
                'key' => $type,
                'label' => $typeLabel,
                'group' => $group,
                'group_label' => $this->types->groupLabel($group, $lang),
                'schema' => $this->types->schemaFor($type),
            ],
            'tagline' => $tagline,
            'about' => $about,
            'since_year' => $shop->since_year,
            'years' => $shop->since_year ? max(1, now()->year - $shop->since_year) : null,
            'logo_url' => $logo,
            'cover_url' => $cover,
            'contact' => $this->contact($shop, $lang),
            'address' => $this->address($shop, $site),
            'hours' => $hours['rows'],
            'open_now' => $hours['open_now'],
            'rating' => $rules['reviews'] ? $this->rating($shop) : null,
            'highlights' => $this->pairs($site['highlights'] ?? [], 'title', 'text'),
            'services' => $this->services($site['services'] ?? [], $showPrices),
            'steps' => $this->pairs($site['steps'] ?? [], 'title', 'text'),
            'products' => $this->products($shop, $showPrices),
            'gallery' => $gallery,
            'reviews' => $rules['reviews'] && ($site['show_reviews'] ?? true) ? $this->reviews($shop, $lang) : [],
            'faqs' => $this->pairs($site['faqs'] ?? [], 'q', 'a'),
            'faq_basics' => (bool) ($site['faq_basics'] ?? true),
            'show_enquiry' => (bool) ($site['show_enquiry'] ?? true),
            'brands' => array_values(array_filter(array_map(fn ($b): string => trim((string) $b), $site['brands'] ?? []), fn (string $b): bool => $b !== '')),
            'offer' => $offers[0] ?? null,
            'offers' => $offers,
            'socials' => [
                'instagram' => $this->blankToNull($site['socials']['instagram'] ?? null),
                'facebook' => $this->blankToNull($site['socials']['facebook'] ?? null),
                'youtube' => $this->blankToNull($site['socials']['youtube'] ?? null),
                'website' => $this->blankToNull($site['socials']['website'] ?? null),
            ],
            'google_review_url' => $rules['reviews'] ? $this->blankToNull($site['google_review_url'] ?? null) : null,
            'feedback_url' => $rules['reviews'] ? "/business/{$shop->slug}/feedback" : null,
            'enquiry_prompt' => $this->blankToNull($site['enquiry_prompt'] ?? null),
            'consent_text' => ConsentText::for($shop, $lang),
            'legal' => $this->rules->publicLegal($shop, $media),
            'rates' => $rules['rates'] ? array_values($site['rates'] ?? []) : [],
            'rates_updated_on' => $rules['rates'] && ! empty($site['rates_updated_on']) ? Carbon::parse($site['rates_updated_on'])->locale($lang)->translatedFormat('j M Y') : null,
            'people' => $rules['people'] ? array_values($site['people'] ?? []) : [],
            'seo' => [
                'title' => $this->seoTitle($words, $name, $typeLabel, $this->blankToNull($shop->area), $city),
                'description' => $this->seoDescription($words, $tagline, $about, $name, $typeLabel, $this->blankToNull($shop->area), $city, $shop->phone),
                'opening_hours' => $hours['spec'],
                'canonical' => $this->frontendUrl()."/business/{$shop->slug}",
                'image' => $image ? $this->frontendUrl().$image : null,
            ],
        ];
    }

    /**
     * A link the owner can open before the site is published; valid for a day.
     */
    public function previewUrl(Shop $shop): string
    {
        return "/business/{$shop->slug}?preview=".$this->previewToken($shop);
    }

    public function previewToken(Shop $shop): string
    {
        $expires = now()->addDay()->timestamp;

        return $expires.'.'.$this->signature($shop->slug, $expires);
    }

    public function isValidPreview(Shop $shop, mixed $token): bool
    {
        if (! is_string($token) || ! preg_match('/^(\d{9,12})\.([a-f0-9]{32})$/', $token, $m)) {
            return false;
        }

        return (int) $m[1] >= now()->timestamp && hash_equals($this->signature($shop->slug, (int) $m[1]), $m[2]);
    }

    /** "₹1,499" with Indian digit grouping; null when there is no price. */
    public function money(?int $paise): ?string
    {
        if ($paise === null || $paise <= 0) {
            return null;
        }
        $rupees = (string) intdiv($paise, 100);
        if (strlen($rupees) > 3) {
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($rupees, 0, -3));
            $rupees = $rest.','.substr($rupees, -3);
        }
        $paiseLeft = $paise % 100;

        return '₹'.$rupees.($paiseLeft ? sprintf('.%02d', $paiseLeft) : '');
    }

    private function signature(string $slug, int $expires): string
    {
        return substr(hash_hmac('sha256', "site-preview|{$slug}|{$expires}", (string) config('app.key')), 0, 32);
    }

    private function frontendUrl(): string
    {
        return rtrim(trim(explode(',', (string) config('app.frontend_url'))[0]), '/');
    }

    private function blankToNull(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * @param  array<int, mixed>  $items
     * @return list<array<string, string>>
     */
    private function pairs(array $items, string $a, string $b): array
    {
        $out = [];
        foreach ($items as $item) {
            $first = is_array($item) ? trim((string) ($item[$a] ?? '')) : '';
            if ($first !== '') {
                $out[] = [$a => $first, $b => trim((string) ($item[$b] ?? ''))];
            }
        }

        return $out;
    }

    /**
     * @param  array<int, mixed>  $items
     * @return list<array{name: string, detail: string|null, price: string|null}>
     */
    private function services(array $items, bool $showPrices): array
    {
        $out = [];
        foreach ($items as $item) {
            $name = is_array($item) ? trim((string) ($item['name'] ?? '')) : '';
            if ($name === '') {
                continue;
            }
            $price = $showPrices ? $this->blankToNull($item['price'] ?? null) : null;
            if ($price !== null && is_numeric($price)) {
                $price = '₹'.$price;
            }
            $out[] = ['name' => $name, 'detail' => $this->blankToNull($item['detail'] ?? null), 'price' => $price];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function products(Shop $shop, bool $showPrices): array
    {
        return $shop->products()->with('media')->orderBy('sort')->orderBy('id')->get()->map(function (Product $product) use ($showPrices): array {
            $price = $showPrices ? $this->money($product->price_paise) : null;
            $mrp = $price !== null && (int) $product->mrp_paise > (int) $product->price_paise ? $this->money($product->mrp_paise) : null;

            return [
                'id' => $product->id,
                'name' => $product->name,
                'description' => $this->blankToNull($product->description),
                'price' => $price,
                'mrp' => $mrp,
                'offer' => $this->blankToNull($product->offer),
                'image_url' => $product->media?->url(),
                'category' => null,
                'label' => $product->label ?: null,
            ];
        })->all();
    }

    /**
     * @return array{phone: ?string, whatsapp: ?string, tel_link: ?string, whatsapp_link: ?string}
     */
    private function contact(Shop $shop, string $lang): array
    {
        $phone = LeadService::normalisePhone($shop->phone);
        $whatsapp = LeadService::normalisePhone($shop->whatsapp);

        return [
            'phone' => $phone,
            'whatsapp' => $whatsapp,
            'tel_link' => LeadService::telLink($phone ?? $whatsapp),
            'whatsapp_link' => LeadService::whatsappLink($whatsapp ?? $phone, strtr(self::WORDS[$lang]['hello'], [':shop' => $shop->name])),
        ];
    }

    /**
     * @param  array<string, mixed>  $site
     * @return array<string, mixed>
     */
    private function address(Shop $shop, array $site): array
    {
        $parts = [];
        foreach ([$shop->address, $shop->area, $shop->city] as $part) {
            $part = trim((string) $part);
            if ($part !== '' && ! collect($parts)->contains(fn (string $p): bool => mb_stripos($p, $part) !== false)) {
                $parts[] = $part;
            }
        }
        $line = implode(', ', $parts);
        if ($line !== '' && $shop->pincode) {
            $line .= ' '.$shop->pincode;
        }
        $lat = isset($site['lat']) && is_numeric($site['lat']) ? (float) $site['lat'] : null;
        $lng = isset($site['lng']) && is_numeric($site['lng']) ? (float) $site['lng'] : null;
        $hasPoint = $lat !== null && $lng !== null;
        $place = $hasPoint ? "{$lat},{$lng}" : rawurlencode(trim($shop->name.', '.$line, ', '));
        $known = $hasPoint || $line !== '';

        return [
            'line' => $line !== '' ? $line : null,
            'area' => $this->blankToNull($shop->area),
            'city' => $this->blankToNull($shop->city),
            'pincode' => $this->blankToNull($shop->pincode),
            'landmark' => $this->blankToNull($shop->landmark),
            'lat' => $lat,
            'lng' => $lng,
            'maps_url' => $this->blankToNull($site['maps_url'] ?? null) ?? ($known ? "https://www.google.com/maps/search/?api=1&query={$place}" : null),
            'directions_url' => $known ? "https://www.google.com/maps/dir/?api=1&destination={$place}" : null,
        ];
    }

    /**
     * @return array{value: float, count: int, source: string}|null
     */
    private function rating(Shop $shop): ?array
    {
        if ($shop->rating && $shop->reviews_count > 0) {
            return ['value' => round((float) $shop->rating, 1), 'count' => (int) $shop->reviews_count, 'source' => 'Google'];
        }
        $count = $shop->feedback()->count();
        if ($count >= 3) {
            return ['value' => round((float) $shop->feedback()->avg('rating'), 1), 'count' => $count, 'source' => 'Dikho'];
        }

        return null;
    }

    /**
     * @return list<array{name: string, rating: int, text: string, when: string, source: string}>
     */
    private function reviews(Shop $shop, string $lang): array
    {
        return $shop->feedback()->where('show_on_site', true)->whereNotNull('comment')->where('comment', '!=', '')
            ->latest()->orderByDesc('id')->limit(12)->get()
            ->map(fn (Feedback $f): array => [
                'name' => $this->blankToNull($f->name) ?? self::WORDS[$lang]['customer'],
                'rating' => (int) $f->rating,
                'text' => trim((string) $f->comment),
                'when' => Carbon::instance($f->created_at)->locale($lang)->diffForHumans(),
                'source' => self::WORDS[$lang]['customer'],
            ])->all();
    }

    /**
     * The customer review page (/business/{slug}/feedback). It works for every business: it wears the website's
     * design when the business has a website (a paid plan and the site published), otherwise Dikho's plain review page
     * with the business's logo and brand colour.
     *
     * @return array<string, mixed>
     */
    public function feedbackPage(Shop $shop, ?string $lang = null): array
    {
        $site = $shop->site ?? [];
        $lang = ConsentText::language($shop, $lang);
        $type = $shop->business_type ?: BusinessTypes::DEFAULT_TYPE;
        $logo = $shop->logo_path ? '/storage/'.ltrim($shop->logo_path, '/') : $shop->media()->where('kind', 'logo')->latest('id')->first()?->url();
        $withSite = $shop->isSitePublished() && ! $shop->isOnFreePlan();
        $colors = array_values(array_filter((array) ($shop->brand['colors'] ?? []), fn ($c): bool => is_string($c) && preg_match('/^#[0-9a-f]{6}$/i', $c) === 1));

        return [
            'slug' => $shop->slug,
            'name' => trim($shop->name),
            'name_local' => $this->blankToNull($shop->name_local),
            'locale' => $lang,
            'logo_url' => $logo,
            'brand_color' => $colors[0] ?? null,
            'google_review_url' => $this->blankToNull($site['google_review_url'] ?? null),
            'type' => ['key' => $type, 'group' => $this->types->groupOf($type), 'label' => $this->types->label($type, $lang)],
            'city' => $this->blankToNull($shop->city),
            // the website's design, only when the business has a website
            'template' => $withSite ? $this->types->shopTemplate($shop) : null,
            'custom' => $withSite ? $this->custom->style($shop) : null,
            'site_url' => $shop->isSitePublished() ? "/business/{$shop->slug}" : null,
        ];
    }

    /**
     * Offers shown on the website, each with its own page: the owner's banner first, then live campaigns with an
     * offer. Expired ones are left out.
     *
     * @return list<array{key: string, title: string, detail: string|null, ends_on: string|null, ends_on_date: string|null, url: string, image_url: string|null}>
     */
    private function offers(Shop $shop, string $lang): array
    {
        $today = now()->toDateString();
        $out = [];
        $banner = $shop->site['offer'] ?? null;
        if (is_array($banner) && filled($banner['title'] ?? null) && (empty($banner['ends_on']) || $banner['ends_on'] >= $today)) {
            $out[] = $this->offerRow($shop, 'main', (string) $banner['title'], $banner['detail'] ?? null, $banner['ends_on'] ?? null, $lang, null);
        }

        $campaigns = $shop->campaigns()->where('status', 'live')
            ->whereDate('starts_on', '<=', $today)->whereDate('ends_on', '>=', $today)
            ->whereNotNull('offer')->where('offer', '!=', '')->orderBy('ends_on')->limit(6)->get();
        foreach ($campaigns as $campaign) {
            /** @var Campaign $campaign */
            $picture = $campaign->items()->whereNotNull('design_path')->latest('id')->value('design_path');
            $out[] = $this->offerRow(
                $shop, 'c'.$campaign->id, trim((string) $campaign->offer), $campaign->name, Carbon::instance($campaign->ends_on)->toDateString(), $lang,
                $picture ? parse_url(Storage::disk('public')->url((string) $picture), PHP_URL_PATH) : null,
            );
        }

        return $out;
    }

    /**
     * @return array{key: string, title: string, detail: string|null, ends_on: string|null, ends_on_date: string|null, url: string, image_url: string|null}
     */
    private function offerRow(Shop $shop, string $key, string $title, mixed $detail, ?string $endsOn, string $lang, ?string $image): array
    {
        return [
            'key' => $key,
            'title' => trim($title),
            'detail' => $this->blankToNull($detail),
            'ends_on' => $endsOn ? Carbon::parse($endsOn)->locale($lang)->translatedFormat('j M') : null,
            'ends_on_date' => $endsOn,
            'url' => "/business/{$shop->slug}/offer/{$key}",
            'image_url' => $image,
        ];
    }

    /**
     * Search title, at most about 65 characters so Google shows it whole: name, type, area and city, dropping the
     * area (then the city) when too long.
     *
     * @param  array<string, string>  $words
     */
    private function seoTitle(array $words, string $name, string $typeLabel, ?string $area, ?string $city): string
    {
        $vars = [':name' => $name, ':type' => $typeLabel, ':area' => (string) $area, ':city' => (string) $city];
        $tries = [];
        if ($area !== null && $city !== null && mb_strtolower($area) !== mb_strtolower($city)) {
            $tries[] = $words['title_area'];
        }
        if ($city !== null) {
            $tries[] = $words['title'];
        }
        $tries[] = $words['title_plain'];
        foreach ($tries as $pattern) {
            $title = strtr($pattern, $vars);
            if (mb_strlen($title) <= 65) {
                return $title;
            }
        }

        return strtr($words['title_plain'], $vars);
    }

    /**
     * Search description, at most 160 characters: what the owner wrote (cut at a sentence or a word, never mid-word),
     * and the phone number when there is room, since people searching for a shop nearby usually want to call.
     *
     * @param  array<string, string>  $words
     */
    private function seoDescription(array $words, ?string $tagline, ?string $about, string $name, string $typeLabel, ?string $area, ?string $city, ?string $phone): string
    {
        $place = implode(', ', array_filter([$area, $city])) ?: $typeLabel;
        $text = $about ?? $tagline ?? strtr($words['seo_plain'], [':name' => $name, ':type' => $typeLabel, ':place' => $place]);
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text) > 155) {
            $cut = mb_substr($text, 0, 155);
            $sentence = max((int) mb_strrpos($cut, '. '), (int) mb_strrpos($cut, '। '));
            $text = $sentence >= 80 ? mb_substr($cut, 0, $sentence + 1) : rtrim(mb_substr($cut, 0, (int) mb_strrpos($cut, ' ')), ' ,;:–-').'…';
        }
        $digits = $phone ? substr((string) preg_replace('/\D/', '', $phone), -10) : '';
        if (strlen($digits) === 10) {
            $call = strtr($words['seo_call'], [':phone' => '+91 '.substr($digits, 0, 5).' '.substr($digits, 5)]);
            if (mb_strlen($text) + 1 + mb_strlen($call) <= 160) {
                $text .= ' '.$call;
            }
        }

        return $text;
    }

    /**
     * The week as schema.org opening hours: days with the same times together.
     *
     * @param  array<int, array{0: int, 1: int}|null>  $schedule  weekday (0 = Monday) => opens/closes in minutes
     * @return list<array{days: list<string>, opens: string, closes: string}>
     */
    private function openingHoursSpec(array $schedule): array
    {
        $names = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
        $time = fn (int $m): string => sprintf('%02d:%02d', intdiv($m, 60) % 24, $m % 60);
        $groups = [];
        foreach ($schedule as $day => $window) {
            if ($window === null) {
                continue;
            }
            $key = $window[0].'-'.$window[1];
            $groups[$key] ??= ['days' => [], 'opens' => $time($window[0]), 'closes' => $time($window[1])];
            $groups[$key]['days'][] = $names[$day];
        }

        return array_values($groups);
    }

    /**
     * The hours the owner entered, or ones made from the shop's opening time and weekly off.
     *
     * @return list<array<string, mixed>>
     */
    private function hoursSetting(Shop $shop, string $lang): array
    {
        $stored = array_values(array_filter($shop->site['hours'] ?? [], 'is_array'));
        if ($stored === []) {
            return $this->derivedHours($shop, $lang)['rows'];
        }

        return array_map(fn (array $row): array => [
            'days' => (string) ($row['days'] ?? ''),
            'opens' => $row['opens'] ?? null,
            'closes' => $row['closes'] ?? null,
        ] + (! empty($row['closed']) ? ['closed' => true] : []), $stored);
    }

    /**
     * @return array{rows: list<array<string, mixed>>, schedule: array<int, array{0: int, 1: int}|null>}
     */
    private function derivedHours(Shop $shop, string $lang): array
    {
        $opens = $shop->opens_at ? substr((string) $shop->opens_at, 0, 5) : null;
        $closes = $shop->closes_at ? substr((string) $shop->closes_at, 0, 5) : null;
        if (! $opens || ! $closes) {
            return ['rows' => [], 'schedule' => []];
        }
        $words = self::WORDS[$lang];
        $names = self::DAY_NAMES[$lang];
        $off = $shop->weekly_off ? array_search($shop->weekly_off, self::DAYS, true) : false;
        $window = [$this->minutes($opens), $this->minutes($closes)];
        $schedule = array_fill(0, 7, $window);

        if ($off === false) {
            return ['rows' => [['days' => $words['every_day'], 'opens' => $opens, 'closes' => $closes]], 'schedule' => $schedule];
        }
        $schedule[$off] = null;
        $label = $off === 6 ? $names[0].'–'.$names[5] : strtr($words['except'], [':day' => $names[$off]]);

        return [
            'rows' => [
                ['days' => $label, 'opens' => $opens, 'closes' => $closes],
                ['days' => $names[$off], 'opens' => null, 'closes' => null, 'closed' => true],
            ],
            'schedule' => $schedule,
        ];
    }

    /**
     * Public hours rows and whether the shop is open right now (null when the days cannot be understood).
     *
     * @return array{rows: list<array{days: string, time: string}>, open_now: array{open: bool, label: string}|null}
     */
    private function resolveHours(Shop $shop, string $lang): array
    {
        $words = self::WORDS[$lang];
        $stored = array_values(array_filter($shop->site['hours'] ?? [], 'is_array'));

        if ($stored !== []) {
            $rows = $stored;
            $schedule = array_fill(0, 7, null);
            foreach ($stored as $row) {
                $days = $this->parseDays((string) ($row['days'] ?? ''));
                if ($days === null) {
                    $schedule = null;
                    break;
                }
                if (empty($row['closed']) && ! empty($row['opens']) && ! empty($row['closes'])) {
                    foreach ($days as $d) {
                        $schedule[$d] = [$this->minutes($row['opens']), $this->minutes($row['closes'])];
                    }
                }
            }
        } else {
            $derived = $this->derivedHours($shop, $lang);
            $rows = $derived['rows'];
            $schedule = $derived['schedule'] === [] ? null : $derived['schedule'];
        }

        $public = [];
        foreach ($rows as $row) {
            $days = trim((string) ($row['days'] ?? ''));
            if ($days === '') {
                continue;
            }
            if (! empty($row['closed'])) {
                $public[] = ['days' => $days, 'time' => $words['closed']];
            } elseif (! empty($row['opens']) && ! empty($row['closes'])) {
                $public[] = ['days' => $days, 'time' => $this->clock($row['opens']).' – '.$this->clock($row['closes'])];
            }
        }

        return ['rows' => $public, 'open_now' => $schedule ? $this->openNow($schedule, $lang) : null, 'spec' => $schedule ? $this->openingHoursSpec($schedule) : []];
    }

    /**
     * @param  array<int, array{0: int, 1: int}|null>  $schedule  weekday (0 = Monday) => opens/closes in minutes
     * @return array{open: bool, label: string}|null
     */
    private function openNow(array $schedule, string $lang): ?array
    {
        $words = self::WORDS[$lang];
        $now = CarbonImmutable::now();
        $day = $now->dayOfWeekIso - 1;
        $minute = $now->hour * 60 + $now->minute;
        $format = fn (int $m): string => $this->clock(sprintf('%02d:%02d', intdiv($m, 60) % 24, $m % 60));

        $yesterday = $schedule[($day + 6) % 7] ?? null;
        if ($yesterday && $yesterday[1] <= $yesterday[0] && $minute < $yesterday[1]) {
            return ['open' => true, 'label' => strtr($words['open_till'], [':time' => $format($yesterday[1])])];
        }

        $today = $schedule[$day] ?? null;
        if ($today) {
            [$opens, $closes] = $today;
            if ($closes <= $opens) {
                $closes += 1440;
            }
            if ($minute >= $opens && $minute < $closes) {
                return ['open' => true, 'label' => strtr($words['open_till'], [':time' => $format($closes)])];
            }
            if ($minute < $opens) {
                return ['open' => false, 'label' => strtr($words['opens_at'], [':time' => $format($opens)])];
            }
        }

        for ($ahead = 1; $ahead <= 7; $ahead++) {
            $next = $schedule[($day + $ahead) % 7] ?? null;
            if ($next) {
                $key = $ahead === 1 ? 'opens_tomorrow' : 'opens_on';

                return ['open' => false, 'label' => strtr($words[$key], [':time' => $format($next[0]), ':day' => self::DAY_NAMES[$lang][($day + $ahead) % 7]])];
            }
        }

        return null;
    }

    private function minutes(string $time): int
    {
        [$h, $m] = array_pad(explode(':', substr($time, 0, 5)), 2, '0');

        return ((int) $h) * 60 + (int) $m;
    }

    private function clock(string $time): string
    {
        return Carbon::createFromFormat('H:i', substr($time, 0, 5))->format('g:i A');
    }

    /**
     * Weekday numbers (0 = Monday) a free-text day label covers ("Mon–Sat", "Every day", "Sun"), or null.
     *
     * @return list<int>|null
     */
    private function parseDays(string $label): ?array
    {
        $text = mb_strtolower(trim($label));
        if ($text === '') {
            return null;
        }
        if (preg_match('/every ?day|daily|all days|रोज|सभी दिन|सर्व दिवस/u', $text)) {
            return range(0, 6);
        }

        $needles = [
            'mon' => 0, 'tue' => 1, 'wed' => 2, 'thu' => 3, 'fri' => 4, 'sat' => 5, 'sun' => 6,
            'सोम' => 0, 'मंगल' => 1, 'मंगळ' => 1, 'बुध' => 2, 'गुरु' => 3, 'गुरू' => 3, 'शुक्र' => 4, 'शनि' => 5, 'रवि' => 6,
        ];
        if (! preg_match_all('/(?<![a-z])(?:mon|tue|wed|thu|fri|sat|sun)[a-z]*|सोम|मंगल|मंगळ|बुध|गुरु|गुरू|शुक्र|शनि|रवि/u', $text, $found)) {
            return null;
        }
        $indexes = array_map(fn (string $token): int => $needles[$token] ?? $needles[mb_substr($token, 0, 3)] ?? 0, $found[0]);

        if (count($indexes) !== 2 || ! preg_match('/[-–—]|\bto\b|\sसे\s|\sते\s/u', $text)) {
            return array_values(array_unique($indexes));
        }
        $days = [];
        for ($d = $indexes[0]; count($days) < 7; $d = ($d + 1) % 7) {
            $days[] = $d;
            if ($d === $indexes[1]) {
                break;
            }
        }

        return $days;
    }
}
