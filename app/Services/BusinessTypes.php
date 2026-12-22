<?php

namespace App\Services;

use App\Models\Shop;
use Illuminate\Support\Str;

/**
 * The business types in config/business.php: labels in the owner's language, what each type
 * decides (template, playbook, backend industry, schema.org type) and the instant keyword match
 * that setup shows before the AI suggestion arrives.
 */
final class BusinessTypes
{
    public const DEFAULT_TYPE = 'other';

    public function exists(?string $type): bool
    {
        return $type !== null && config("business.types.{$type}") !== null;
    }

    /**
     * @return array{group: string, label: array<string, string>, playbook: string, industry: string, schema: string, keywords: list<string>}|null
     */
    public function type(?string $type): ?array
    {
        return $type ? config("business.types.{$type}") : null;
    }

    public function label(?string $type, ?string $locale = null): string
    {
        return $this->pick($this->type($type)['label'] ?? null, $locale) ?? Str::headline((string) $type);
    }

    public function groupOf(?string $type): ?string
    {
        return $this->type($type)['group'] ?? null;
    }

    public function groupLabel(?string $group, ?string $locale = null): string
    {
        return $this->pick(config("business.groups.{$group}.label"), $locale) ?? Str::headline((string) $group);
    }

    /** The template a type uses unless the shop picked another. */
    /**
     * The design made for a business type: every type has its own (a base layout with the type's colours and fonts,
     * web/app/utils/site-designs.ts) under the type's key. Unknown types get their group's base layout.
     */
    public function templateFor(?string $type): string
    {
        if ($type !== null && config("business.types.{$type}") !== null) {
            return $type;
        }

        return $this->layoutFor($type);
    }

    /** The base layout made for the type's group. */
    public function layoutFor(?string $type): string
    {
        $group = $this->groupOf($type) ?? 'services';

        return config("business.groups.{$group}.template", 'counsel');
    }

    /** Whether the key names a design: a base layout or a business type's design. */
    public function isDesign(?string $key): bool
    {
        return $key !== null && $key !== '' && (config("business.templates.{$key}") !== null || config("business.types.{$key}") !== null);
    }

    /**
     * Every design key: the base layouts, then one per business type.
     *
     * @return list<string>
     */
    public function designKeys(): array
    {
        return [...array_keys(config('business.templates')), ...array_keys(config('business.types'))];
    }

    public function playbookFor(?string $type): string
    {
        return $this->type($type)['playbook'] ?? 'general';
    }

    public function industryFor(?string $type): string
    {
        return $this->type($type)['industry'] ?? 'general';
    }

    public function schemaFor(?string $type): string
    {
        return $this->type($type)['schema'] ?? 'LocalBusiness';
    }

    /** The shop's template: its own choice when valid, else its type's. */
    public function shopTemplate(Shop $shop): string
    {
        $chosen = $shop->site_template;

        return $this->isDesign($chosen) ? $chosen : $this->templateFor($shop->business_type);
    }

    /**
     * Columns a shop gets from its type. `category` keeps the playbook key that older code reads.
     *
     * @return array{business_type: string, main_category: string, category: string}
     */
    public function columnsFor(string $type): array
    {
        return [
            'business_type' => $type,
            'main_category' => (string) $this->groupOf($type),
            'category' => $this->playbookFor($type),
        ];
    }

    /**
     * Everything setup needs to show the picker: groups with their types, in the owner's language.
     *
     * @return array{groups: list<array<string, mixed>>, templates: list<array<string, string>>}
     */
    public function catalog(?string $locale = null): array
    {
        $types = collect(config('business.types'));

        return [
            'groups' => collect(config('business.groups'))->map(fn (array $group, string $key): array => [
                'key' => $key,
                'label' => $this->pick($group['label'], $locale),
                'icon' => $group['icon'],
                'template' => $group['template'],
                'types' => $types->filter(fn (array $type): bool => $type['group'] === $key)
                    ->map(fn (array $type, string $typeKey): array => [
                        'key' => $typeKey,
                        'label' => $this->pick($type['label'], $locale),
                        'template' => $this->templateFor($typeKey),
                    ])->values()->all(),
            ])->values()->all(),
            'templates' => [
                ...collect(config('business.templates'))->map(fn (array $t, string $key): array => ['key' => $key] + $t)->values()->all(),
                ...$types->map(fn (array $type, string $typeKey): array => [
                    'key' => $typeKey,
                    'name' => $this->pick($type['label'], $locale),
                    'for' => $this->groupLabel($type['group'], $locale),
                    'groups' => [$type['group']],
                    'type' => $typeKey,
                ])->values()->all(),
            ],
        ];
    }

    /**
     * Instant keyword match on what the owner typed (name and a line about the business).
     * Longer, more specific keywords score higher; a keyword in the name counts a little more.
     *
     * @return list<array{type: string, score: float}>
     */
    public function match(string $name, string $about = '', int $limit = 3): array
    {
        $name = $this->normalise($name);
        $about = $this->normalise($about);
        if ($name === '' && $about === '') {
            return [];
        }

        $scores = [];
        foreach (config('business.types') as $key => $type) {
            $score = 0.0;
            foreach ($type['keywords'] as $keyword) {
                $needle = $this->normalise($keyword);
                if ($needle === '') {
                    continue;
                }
                $weight = 1 + min(3, mb_strlen($needle) / 6) + substr_count($needle, ' ');
                if ($this->contains($about, $needle)) {
                    $score += $weight;
                }
                if ($this->contains($name, $needle)) {
                    $score += $weight * 1.25;
                }
            }
            if ($score > 0) {
                $scores[$key] = $score;
            }
        }

        arsort($scores);
        $top = max($scores ?: [1]);

        return collect($scores)->take($limit)
            ->map(fn (float $score, string $type): array => ['type' => $type, 'score' => round(min(1, $score / max(4, $top)), 2)])
            ->values()->all();
    }

    private function contains(string $haystack, string $needle): bool
    {
        if ($haystack === '') {
            return false;
        }

        // Latin keywords match whole words; Devanagari ones match anywhere (no reliable word breaks).
        return preg_match('/\p{Devanagari}/u', $needle)
            ? str_contains($haystack, $needle)
            : (bool) preg_match('/(^|[^\p{L}\p{N}])'.preg_quote($needle, '/').'([^\p{L}\p{N}]|$)/u', $haystack);
    }

    private function normalise(string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', mb_strtolower(str_replace(['-', '_', '&', '/'], ' ', $text))) ?? '');
    }

    /**
     * @param  array<string, string>|null  $labels
     */
    private function pick(?array $labels, ?string $locale): ?string
    {
        if (! $labels) {
            return null;
        }
        $locale ??= app()->getLocale();

        return $labels[$locale] ?? $labels['en'] ?? null;
    }
}
