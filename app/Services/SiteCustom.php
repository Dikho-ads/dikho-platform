<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Shop;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * How an owner makes a website design their own: colours, fonts, the first screen, the main button, and which sections show,
 * in what order, under what name and with which photo, with sections of their own between them. Kept in `site.custom`.
 * Anything left empty follows the design (web/app/utils/site-sections.ts), so a new design still changes the rest.
 */
class SiteCustom
{
    /** Sections every design has. */
    public const SECTIONS = ['about', 'products', 'services', 'trade', 'why', 'photos', 'steps', 'reviews', 'faq', 'ask', 'visit'];

    /** Layouts a section can take, beside the design's own. */
    public const LOOKS = [
        'about' => ['statement', 'split'],
        'products' => ['grid', 'menu'],
        'services' => ['rows', 'cards', 'index', 'prices'],
        'reviews' => ['cards', 'quote'],
        'visit' => ['over', 'side'],
        'own' => ['split', 'flip', 'center'],
    ];

    public const FONTS = ['modern', 'clean', 'friendly', 'round', 'elegant', 'classic', 'royal', 'warm', 'bold', 'strong', 'sporty', 'local'];

    /** What a section may not hide: details the law asks for (SiteRules). */
    private const ALWAYS = ['trade'];

    private const MAX_OWN = 6;

    private const HEX = '/^#[0-9a-f]{6}$/i';

    /**
     * @return array<string, mixed>
     */
    public function validation(Shop $shop): array
    {
        $ownPhoto = function (string $attribute, mixed $value, Closure $fail) use ($shop): void {
            // 0 means: no photo here
            if ((int) $value !== 0 && ! $shop->media()->whereKey((int) $value)->exists()) {
                $fail(__('Choose one of your own photos.'));
            }
        };

        return [
            'custom' => ['sometimes', 'nullable', 'array'],
            'custom.accent' => ['nullable', 'string', 'regex:'.self::HEX],
            'custom.dark' => ['nullable', 'string', 'regex:'.self::HEX],
            'custom.fonts' => ['nullable', Rule::in(self::FONTS)],
            'custom.corners' => ['nullable', Rule::in(['square', 'soft', 'round'])],
            'custom.mode' => ['nullable', Rule::in(['light', 'dark'])],
            'custom.hero' => ['nullable', 'array'],
            'custom.hero.title' => ['nullable', 'string', 'max:80'],
            'custom.hero.text' => ['nullable', 'string', 'max:160'],
            'custom.hero.second' => ['nullable', Rule::in(['products', 'services', 'call', 'visit', 'none'])],
            'custom.hero.facts' => ['nullable', 'boolean'],
            'custom.hero.line' => ['nullable', 'boolean'],
            'custom.button' => ['nullable', 'array'],
            'custom.button.text' => ['nullable', 'string', 'max:40'],
            'custom.button.short' => ['nullable', 'string', 'max:18'],
            'custom.button.to' => ['nullable', Rule::in(['whatsapp', 'call', 'form'])],
            'custom.sections' => ['nullable', 'array', 'max:'.(count(self::SECTIONS) + self::MAX_OWN)],
            'custom.sections.*.key' => ['required', 'string', 'distinct', 'regex:/^(?:'.implode('|', self::SECTIONS).'|own_[a-z0-9]{1,12})$/'],
            'custom.sections.*.on' => ['nullable', 'boolean'],
            'custom.sections.*.title' => ['nullable', 'string', 'max:80'],
            'custom.sections.*.text' => ['nullable', 'string', 'max:1200'],
            'custom.sections.*.look' => ['nullable', 'string', 'max:20'],
            'custom.sections.*.tone' => ['nullable', Rule::in(['plain', 'soft', 'night'])],
            'custom.sections.*.photo_id' => ['nullable', 'integer', 'min:0', $ownPhoto],
            'custom.sections.*.button' => ['nullable', 'string', 'max:40'],
            'custom.sections.*.link' => ['nullable', 'string', 'max:300', 'regex:/^(?:main|products|services|photos|faq|visit|enquire|https?:\/\/[^\s"<>]+)$/'],
        ];
    }

    /**
     * The saved shape. Only the parts that were sent change; `null` puts a part back to the design's own.
     *
     * @param  array<string, mixed>  $saved
     * @param  array<string, mixed>|null  $sent
     * @return array<string, mixed>
     */
    public function merge(array $saved, ?array $sent): array
    {
        if ($sent === null) {
            return [];
        }

        $next = $saved;
        foreach (['accent', 'dark'] as $key) {
            if (array_key_exists($key, $sent)) {
                $next[$key] = $sent[$key] === null ? null : strtolower((string) $sent[$key]);
            }
        }
        foreach (['fonts', 'corners', 'mode'] as $key) {
            if (array_key_exists($key, $sent)) {
                $next[$key] = $sent[$key];
            }
        }
        if (array_key_exists('hero', $sent)) {
            $hero = $sent['hero'] ?? [];
            $next['hero'] = $this->filled([
                'title' => $this->text($hero['title'] ?? null),
                'text' => $this->text($hero['text'] ?? null),
                'second' => $hero['second'] ?? null,
                'facts' => ($hero['facts'] ?? true) ? null : false,
                'line' => ($hero['line'] ?? true) ? null : false,
            ]);
        }
        if (array_key_exists('button', $sent)) {
            $button = $sent['button'] ?? [];
            $next['button'] = $this->filled([
                'text' => $this->text($button['text'] ?? null),
                'short' => $this->text($button['short'] ?? null),
                'to' => $button['to'] ?? null,
            ]);
        }
        if (array_key_exists('sections', $sent)) {
            $next['sections'] = $this->sections($sent['sections'] ?? []);
        }

        return $this->filled($next);
    }

    /**
     * What the website shows: the same shape, with a link in place of each photo's id.
     *
     * @param  Collection<int, Media>  $media
     * @return array<string, mixed>|null
     */
    public function public(Shop $shop, Collection $media): ?array
    {
        $custom = $shop->site['custom'] ?? [];
        if (! is_array($custom) || $custom === []) {
            return null;
        }
        if (isset($custom['sections'])) {
            $custom['sections'] = array_map(function (array $section) use ($media): array {
                $id = $section['photo_id'] ?? null;
                unset($section['photo_id']);
                $photo = $id === 0 ? false : ($id ? $media->firstWhere('id', $id)?->url() : null);

                return $photo === null ? $section : $section + ['photo' => $photo];
            }, $custom['sections']);
        }

        return $custom;
    }

    /**
     * Colours and fonts only, for the pages beside the website (reviews).
     *
     * @return array<string, mixed>|null
     */
    public function style(Shop $shop): ?array
    {
        return array_intersect_key($shop->site['custom'] ?? [], array_flip(['accent', 'dark', 'fonts', 'corners', 'mode'])) ?: null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sections(mixed $rows): array
    {
        $out = [];
        $own = 0;
        foreach (array_filter((array) $rows, is_array(...)) as $row) {
            $key = (string) ($row['key'] ?? '');
            $isOwn = str_starts_with($key, 'own_');
            if ($isOwn && ++$own > self::MAX_OWN) {
                continue;
            }
            $looks = self::LOOKS[$isOwn ? 'own' : $key] ?? [];
            $out[] = $this->filled([
                'key' => $key,
                'on' => ($row['on'] ?? true) || in_array($key, self::ALWAYS, true) ? null : false,
                'title' => $this->text($row['title'] ?? null),
                'text' => $this->text($row['text'] ?? null),
                'look' => in_array($row['look'] ?? null, $looks, true) ? $row['look'] : null,
                'tone' => $row['tone'] ?? null,
                'photo_id' => isset($row['photo_id']) ? (int) $row['photo_id'] : null,
                'button' => $isOwn ? $this->text($row['button'] ?? null) : null,
                'link' => $isOwn ? $this->text($row['link'] ?? null) : null,
            ]);
        }

        return $out;
    }

    /**
     * Drops what is empty, so the stored details say only what the owner changed.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function filled(array $values): array
    {
        return array_filter($values, fn (mixed $value): bool => $value !== null && $value !== []);
    }

    private function text(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
