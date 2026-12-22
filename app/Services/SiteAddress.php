<?php

namespace App\Services;

use App\Models\Shop;
use App\Models\ShopSlugRedirect;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A business's website address: /business/<slug>. Made automatically from the name (and area or city when the name is
 * taken), unique, editable by the owner; every old address keeps redirecting to the business, so links and printed QR
 * codes never break. An old address of one business can never be taken by another.
 */
class SiteAddress
{
    public const MIN = 3;

    public const MAX = 60;

    /** Words that are pages of Dikho or could mislead visitors. */
    public const RESERVED = [
        'admin', 'api', 'app', 'about', 'blog', 'business', 'contact', 'dikho', 'edit', 'feedback', 'help', 'login', 'logout',
        'new', 'offer', 'offers', 'preview', 'pricing', 'privacy', 'qr', 'register', 'settings', 'setup', 'signup', 'sitemap',
        'support', 'terms', 'test', 'www', 'official', 'google', 'whatsapp', 'instagram', 'facebook',
    ];

    /** Devanagari letters in Latin, for addresses from Hindi / Marathi names. */
    private const CONSONANTS = [
        'क' => 'k', 'ख' => 'kh', 'ग' => 'g', 'घ' => 'gh', 'ङ' => 'n', 'च' => 'ch', 'छ' => 'chh', 'ज' => 'j', 'झ' => 'jh', 'ञ' => 'n',
        'ट' => 't', 'ठ' => 'th', 'ड' => 'd', 'ढ' => 'dh', 'ण' => 'n', 'त' => 't', 'थ' => 'th', 'द' => 'd', 'ध' => 'dh', 'न' => 'n',
        'प' => 'p', 'फ' => 'ph', 'ब' => 'b', 'भ' => 'bh', 'म' => 'm', 'य' => 'y', 'र' => 'r', 'ल' => 'l', 'ळ' => 'l', 'व' => 'v',
        'श' => 'sh', 'ष' => 'sh', 'स' => 's', 'ह' => 'h', 'क़' => 'q', 'ख़' => 'kh', 'ग़' => 'g', 'ज़' => 'z', 'ड़' => 'd', 'ढ़' => 'rh', 'फ़' => 'f',
    ];

    private const VOWELS = [
        'अ' => 'a', 'आ' => 'a', 'इ' => 'i', 'ई' => 'i', 'उ' => 'u', 'ऊ' => 'u', 'ऋ' => 'ri', 'ए' => 'e', 'ऐ' => 'ai', 'ओ' => 'o', 'औ' => 'au',
        'ऑ' => 'o', 'ॲ' => 'a',
    ];

    private const SIGNS = [
        'ा' => 'a', 'ि' => 'i', 'ी' => 'i', 'ु' => 'u', 'ू' => 'u', 'ृ' => 'ri', 'े' => 'e', 'ै' => 'ai', 'ो' => 'o', 'ौ' => 'au', 'ॉ' => 'o', 'ॅ' => 'e',
    ];

    /**
     * The address a new business starts with.
     */
    public function generate(string $name, ?string $nameLocal = null, ?string $area = null, ?string $city = null, ?Shop $for = null): string
    {
        foreach ($this->candidates($name, $nameLocal, $area, $city) as $slug) {
            if ($this->isAvailable($slug, $for)) {
                return $slug;
            }
        }

        $base = $this->candidates($name, $nameLocal, $area, $city)[0] ?? 'business';
        for ($n = 2; ; $n++) {
            $slug = Str::limit($base, self::MAX - strlen((string) $n) - 1, '').'-'.$n;
            if ($this->isAvailable($slug, $for)) {
                return $slug;
            }
        }
    }

    /**
     * Once setup knows the area and city: a better automatic address, unless the owner chose one or the site was
     * already shared.
     */
    public function settle(Shop $shop): void
    {
        if (! empty($shop->site['address_by_owner']) || $shop->site_published_at || $shop->slugRedirects()->exists()) {
            return;
        }
        $better = $this->generate($shop->name, $shop->name_local, $shop->area, $shop->city, $shop);
        if ($better !== $shop->slug) {
            $shop->update(['slug' => $better]);
        }
    }

    /**
     * What the owner typed, as an address: lower case, Latin letters, digits and dashes.
     */
    public function normalise(string $value): string
    {
        $value = $this->latin($value);
        $slug = Str::slug(Str::ascii($value), '-');

        return trim(Str::limit($slug, self::MAX, ''), '-');
    }

    /**
     * Why an address cannot be used, or null when it can.
     *
     * @return 'short'|'long'|'format'|'reserved'|'taken'|null
     */
    public function problem(string $slug, ?Shop $for = null): ?string
    {
        if (strlen($slug) < self::MIN) {
            return 'short';
        }
        if (strlen($slug) > self::MAX) {
            return 'long';
        }
        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || ctype_digit(str_replace('-', '', $slug))) {
            return 'format';
        }
        if (in_array($slug, self::RESERVED, true)) {
            return 'reserved';
        }
        $owner = $this->ownerOf($slug);
        if ($owner !== null && $owner !== $for?->id) {
            return 'taken';
        }

        return null;
    }

    public function isAvailable(string $slug, ?Shop $for = null): bool
    {
        return $this->problem($slug, $for) === null;
    }

    /**
     * Free addresses that fit the business, the current one excluded.
     *
     * @return list<string>
     */
    public function suggestions(Shop $shop, ?string $wanted = null, int $limit = 3): array
    {
        $out = [];
        $pool = $this->candidates($wanted ?: $shop->name, $wanted ? null : $shop->name_local, $shop->area, $shop->city);
        if ($wanted) {
            array_push($pool, ...$this->candidates($shop->name, $shop->name_local, $shop->area, $shop->city));
        }
        foreach (array_unique($pool) as $slug) {
            if ($slug !== $shop->slug && $this->isAvailable($slug, $shop)) {
                $out[] = $slug;
            }
            if (count($out) >= $limit) {
                break;
            }
        }

        return $out;
    }

    /**
     * Moves the website to a new address; the old one keeps redirecting.
     */
    public function change(Shop $shop, string $slug): Shop
    {
        if ($slug === $shop->slug) {
            return $shop;
        }

        DB::transaction(function () use ($shop, $slug): void {
            $shop->slugRedirects()->where('slug', $slug)->delete();
            ShopSlugRedirect::query()->firstOrCreate(['slug' => $shop->slug], ['shop_id' => $shop->id]);
            $site = $shop->site ?? [];
            $site['address_by_owner'] = true;
            $shop->update(['slug' => $slug, 'site' => $site]);
        });

        return $shop->refresh();
    }

    /**
     * The business behind an address, following old addresses.
     *
     * @return array{shop: Shop, moved: bool}|null
     */
    public function resolve(string $slug): ?array
    {
        $shop = Shop::query()->where('slug', $slug)->first();
        if ($shop) {
            return ['shop' => $shop, 'moved' => false];
        }
        $redirect = ShopSlugRedirect::query()->with('shop')->where('slug', $slug)->first();

        return $redirect?->shop ? ['shop' => $redirect->shop, 'moved' => true] : null;
    }

    /**
     * @return list<string>
     */
    private function candidates(string $name, ?string $nameLocal, ?string $area, ?string $city): array
    {
        $base = $this->normalise($name);
        if (strlen($base) < self::MIN && $nameLocal) {
            $base = $this->normalise($nameLocal);
        }
        if (strlen($base) < self::MIN) {
            $base = trim('business-'.$base, '-');
        }
        $area = $area ? $this->normalise($area) : '';
        $city = $city ? $this->normalise($city) : '';
        $join = fn (string ...$parts): string => trim(Str::limit(implode('-', array_filter($parts)), self::MAX, ''), '-');

        return array_values(array_unique(array_filter([
            $base,
            $join($base, $city),
            $join($base, $area),
            $join($base, $area, $city),
        ], fn (string $s): bool => strlen($s) >= self::MIN)));
    }

    /** Shop id that uses or used this address. */
    private function ownerOf(string $slug): ?int
    {
        $id = Shop::query()->where('slug', $slug)->value('id')
            ?? ShopSlugRedirect::query()->where('slug', $slug)->value('shop_id');

        return $id === null ? null : (int) $id;
    }

    /**
     * Devanagari to plain Latin letters ("श्री गणेश मिठाई" → "shri ganesh mithai"); other text is left alone.
     */
    private function latin(string $text): string
    {
        if (! preg_match('/\p{Devanagari}/u', $text)) {
            return $text;
        }
        $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $out = '';
        $count = count($chars);
        for ($i = 0; $i < $count; $i++) {
            $c = $chars[$i];
            if ($i + 1 < $count && $chars[$i + 1] === '़' && isset(self::CONSONANTS[$c.'़'])) {
                $c .= '़';
                $i++;
            }
            if (isset(self::CONSONANTS[$c])) {
                $out .= self::CONSONANTS[$c];
                $next = $chars[$i + 1] ?? '';
                if ($next === '्') {
                    $i++;
                } elseif (isset(self::SIGNS[$next])) {
                    $out .= self::SIGNS[$next];
                    $i++;
                } elseif (preg_match('/\p{Devanagari}/u', $next) && ! in_array($next, ['ं', 'ँ', 'ः'], true)) {
                    $out .= 'a';
                } elseif (in_array($next, ['ं', 'ँ'], true)) {
                    $out .= 'a';
                }
            } elseif (isset(self::VOWELS[$c])) {
                $out .= self::VOWELS[$c];
            } elseif ($c === 'ं' || $c === 'ँ') {
                $out .= 'n';
            } elseif ($c === 'ः' || $c === '्' || $c === '़') {
                continue;
            } elseif (preg_match('/[\x{0966}-\x{096F}]/u', $c)) {
                $out .= (string) (mb_ord($c) - 0x0966);
            } else {
                $out .= $c;
            }
        }

        return $out;
    }
}
