<?php

namespace App\Services;

use App\Models\Insight;
use App\Models\Shop;

/**
 * AI insights from dikho-backend: stored as sent, shown in the owner's language. Texts may come
 * as plain strings or as {en, hi, mr}; a list may hold insights or records that wrap them.
 */
class ShopInsights
{
    public const KINDS = ['shop', 'market'];

    private const KEEP_PER_KIND = 10;

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): ?Insight
    {
        $shop = Shop::query()->find((int) ($data['shopRef'] ?? 0));
        $kind = $data['kind'] ?? null;
        $items = array_values(array_filter((array) ($data['insights'] ?? []), 'is_array'));
        if (! $shop || ! in_array($kind, self::KINDS, true) || ! $items) {
            return null;
        }

        $insight = $shop->insights()->create(['kind' => $kind, 'items' => $items, 'created_at' => now()]);

        $keep = $shop->insights()->where('kind', $kind)->latest('id')->limit(self::KEEP_PER_KIND)->pluck('id');
        $shop->insights()->where('kind', $kind)->whereNotIn('id', $keep)->delete();

        $presented = $this->present($insight, 'en');
        $shop->feed()->create([
            'kind' => 'insight',
            'title' => $kind === 'shop' ? __('New ideas from your results', [], 'en') : __('What is happening in your market', [], 'en'),
            'body' => mb_substr((string) ($presented['headline'] ?? $presented['items'][0]['title'] ?? ''), 0, 250) ?: null,
            'link' => '/app/results',
            'created_at' => now(),
        ]);

        return $insight;
    }

    /**
     * @return array{shop: array<string, mixed>|null, market: array<string, mixed>|null}
     */
    public function latest(Shop $shop, string $locale): array
    {
        $out = ['shop' => null, 'market' => null];
        foreach (self::KINDS as $kind) {
            $row = $shop->insights()->where('kind', $kind)->latest('id')->first();
            $out[$kind] = $row ? $this->present($row, $locale) : null;
        }

        return $out;
    }

    /**
     * @return array{kind: string, headline: string|null, items: list<array<string, mixed>>, created_at: string|null}
     */
    public function present(Insight $row, string $locale): array
    {
        $headline = null;
        $items = [];
        foreach ($row->items as $entry) {
            if (is_array($entry['insights'] ?? null)) {
                $headline ??= $this->text($entry['headline'] ?? $entry['summary'] ?? null, $locale);
                foreach ($entry['insights'] as $inner) {
                    if (is_array($inner)) {
                        $items[] = $this->item($inner, $locale);
                    }
                }
            } else {
                $items[] = $this->item($entry, $locale);
            }
        }

        return [
            'kind' => $row->kind,
            'headline' => $headline,
            'items' => array_values(array_filter($items, fn (array $i): bool => $i['title'] !== null || $i['body'] !== null)),
            'created_at' => $row->created_at?->toIso8601String(),
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{title: string|null, body: string|null, action: string|null, trend: string|null, metric: string|null, sources: list<array{url: string, title: string}>}
     */
    private function item(array $item, string $locale): array
    {
        $sources = [];
        foreach ((array) ($item['sources'] ?? []) as $source) {
            $url = is_array($source) ? (string) ($source['url'] ?? '') : '';
            if (preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL)) {
                $sources[] = ['url' => $url, 'title' => (string) ($source['title'] ?? '') ?: (string) parse_url($url, PHP_URL_HOST)];
            }
        }

        return [
            'title' => $this->text($item['title'] ?? null, $locale),
            'body' => $this->text($item['body'] ?? null, $locale),
            'action' => $this->text($item['action'] ?? null, $locale),
            'trend' => in_array($item['trend'] ?? null, ['up', 'down', 'flat'], true) ? $item['trend'] : null,
            'metric' => is_string($item['metric'] ?? null) ? $item['metric'] : null,
            'sources' => array_slice($sources, 0, 5),
        ];
    }

    private function text(mixed $value, string $locale): ?string
    {
        if (is_array($value)) {
            $value = $value[$locale] ?? $value['en'] ?? (array_values(array_filter($value, 'is_string'))[0] ?? null);
        }

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
