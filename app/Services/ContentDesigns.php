<?php

namespace App\Services;

use App\Exceptions\DikhoBackendException;
use App\Models\ContentItem;
use App\Models\Occasion;
use App\Models\Shop;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Storage;

/**
 * Finished designs for content items, made by dikho-backend. A request marks the item "making";
 * the result arrives by webhook (or the refresh command), the image is copied to the public disk.
 */
class ContentDesigns
{
    public const TIMEOUT_MINUTES = 30;

    public function __construct(private DikhoBackend $backend, private CopyWriter $writer, private OccasionSync $occasions) {}

    public function request(ContentItem $item): ContentItem
    {
        $item->loadMissing('shop.products', 'occasion', 'product');
        $payload = BackendMapping::designRequest($item);

        try {
            $creative = $this->backend->createCreative($payload);
        } catch (DikhoBackendException $e) {
            if (! in_array($e->status, [404, 422], true)) {
                throw $e;
            }
            // The backend may not know this shop yet (its sync is queued or failed): send it and try once more.
            $this->backend->upsertShop((string) $item->shop_id, BackendMapping::shop($item->shop));
            $creative = $this->backend->createCreative($payload);
        }

        return $this->started($item, $creative, []);
    }

    public function edit(ContentItem $item, string $instruction): ContentItem
    {
        $item->loadMissing('shop');
        $creative = $this->backend->editCreative((string) $item->design_creative_id, $instruction, BackendMapping::ownerPhotos($item));

        return $this->started($item, $creative, ['instruction' => $instruction]);
    }

    /**
     * The owner likes another of the options better: asks the backend to make it the current design.
     */
    public function select(ContentItem $item, string $designId): ContentItem
    {
        $known = collect((array) ($item->design_meta['choices'] ?? []))->contains(fn ($c): bool => is_array($c) && ($c['id'] ?? null) === $designId);
        if (! $known || blank($item->design_creative_id)) {
            throw new \InvalidArgumentException('Unknown design option.');
        }

        $creative = $this->backend->selectCreative((string) $item->design_creative_id, $designId);

        return $this->apply($creative, $item, notify: false) ?? $item;
    }

    /**
     * Applies a creative view from dikho-backend to the item it belongs to.
     *
     * @param  array<string, mixed>  $creative
     */
    public function apply(array $creative, ?ContentItem $item = null, bool $notify = true): ?ContentItem
    {
        $id = (string) ($creative['id'] ?? '');
        $item ??= $id === '' ? null : ContentItem::query()->where('design_creative_id', $id)->first();
        if (! $item || $item->design_creative_id !== $id) {
            return null;
        }

        $status = $creative['status'] ?? null;
        $design = is_array($creative['design'] ?? null) ? $creative['design'] : [];

        if ($status === 'failed' || ($status === 'done' && blank($design['imageUrl'] ?? null))) {
            return $this->fail($item, (string) ($creative['error'] ?? '') ?: 'No image came back.', $notify);
        }
        if ($status !== 'done') {
            return $item;
        }

        $image = $this->backend->download((string) $design['imageUrl']);
        $extension = match ($image['type']) {
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            default => 'png',
        };
        $revision = max(1, (int) ($design['revision'] ?? 1));
        $options = $this->usableOptions($creative['options'] ?? null);
        $designId = (string) ($design['designId'] ?? '');
        $path = $this->designPath($item, $revision, $extension, count($options) > 1 ? $designId : null);
        $alreadyShown = $item->design_status === 'ready' && $item->design_path === $path;

        Storage::disk('public')->put($path, $image['body']);
        $choices = count($options) > 1 ? $this->storeChoices($item, $options, $designId, $path, $revision) : [];
        $this->deleteUnused($item, [$path, ...array_column($choices, 'path')]);

        $item->forceFill([
            'design_status' => 'ready',
            'design_path' => $path,
            'design_meta' => [
                'revision' => $revision,
                'width' => $design['width'] ?? null,
                'height' => $design['height'] ?? null,
                'template' => is_array($design['template'] ?? null) ? array_intersect_key($design['template'], array_flip(['id', 'title', 'version'])) : null,
                'qa' => is_array($design['qa'] ?? null) ? array_intersect_key($design['qa'], array_flip(['score', 'verdict'])) : null,
                'credits' => $this->credits($design['credits'] ?? []),
                'needs_photo' => array_values(array_filter((array) ($design['needsPhoto'] ?? []), 'is_string')),
                'post_copy' => $this->postCopy($creative['postCopy'] ?? null),
                'reply' => is_string($creative['reply'] ?? null) ? $creative['reply'] : null,
                'options' => count($options),
                'choices' => $choices,
                'photo_ids' => array_values(array_filter((array) ($item->design_meta['photo_ids'] ?? []), 'is_int')),
            ],
        ])->save();

        if ($notify && ! $alreadyShown) {
            $item->shop->feed()->create([
                'kind' => 'design',
                'title' => __('Your design is ready', [], 'en'),
                'body' => $item->title,
                'link' => '/app/studio/editor?id='.$item->id,
                'created_at' => now(),
            ]);
        }

        return $item;
    }

    /**
     * An autonomous festival design: becomes a draft for the owner to approve (charged as today).
     *
     * @param  array<string, mixed>  $data
     */
    public function acceptSuggestion(array $data): ?ContentItem
    {
        $shop = Shop::query()->find((int) ($data['shopRef'] ?? 0));
        $creative = is_array($data['creative'] ?? null) ? $data['creative'] : [];
        $event = is_array($data['event'] ?? null) ? $data['event'] : [];
        $creativeId = (string) ($creative['id'] ?? '');
        if (! $shop || $creativeId === '' || ($creative['status'] ?? null) !== 'done') {
            return null;
        }

        $existing = ContentItem::query()->where('design_creative_id', $creativeId)->first();
        if ($existing) {
            return $existing;
        }

        $occasion = filled($event['slug'] ?? null)
            ? (Occasion::query()->where('slug', $event['slug'])->first() ?? $this->occasions->upsertOne($event))
            : null;
        $design = is_array($creative['design'] ?? null) ? $creative['design'] : [];
        $aspect = ($design['height'] ?? 0) > 0 ? (float) $design['width'] / (float) $design['height'] : 0.8;
        $type = $aspect < 0.7 ? 'status' : 'post';
        $language = in_array($shop->languages[0] ?? 'en', ['en', 'hi', 'mr'], true) ? $shop->languages[0] : 'en';
        $name = (string) (match ($language) {
            'hi' => $event['nameHi'] ?? null,
            'mr' => $event['nameMr'] ?? null,
            default => null,
        } ?? $event['name'] ?? $occasion?->name ?? __('Festival', [], 'en'));
        $hook = (string) (is_array($event['greetings'] ?? null) ? ($event['greetings'][$language] ?? $name) : $name);
        $startsOn = filled($event['startsOn'] ?? null) ? CarbonImmutable::parse((string) $event['startsOn'])->setTime(9, 0) : null;
        [$score, $checks] = $this->writer->trustCheck($shop, $hook, '', '', $language, 'festival');
        $caption = $this->postCopy($creative['postCopy'] ?? null)['caption'] ?? null;

        $item = $shop->contentItems()->create([
            'occasion_id' => $occasion?->id,
            'type' => $type,
            'angle' => 'festival',
            'stage' => 'awareness',
            'language' => $language,
            'title' => mb_substr($name, 0, 120),
            'hook' => mb_substr($hook, 0, 160),
            'caption' => $caption ? mb_substr($caption, 0, 2200) : null,
            'ratio' => $type === 'status' ? '9:16' : ($aspect > 0.95 ? '1:1' : '4:5'),
            'theme' => 'festive',
            'photo_slot' => $occasion?->photo_slot ?? 'occasion-'.str((string) ($event['slug'] ?? 'festival'))->slug(),
            'status' => 'draft',
            'source' => 'auto',
            'scheduled_at' => $startsOn && $startsOn->isFuture() ? $startsOn : now()->addHour()->startOfHour(),
            'channels' => ['whatsapp_status', 'instagram', 'facebook'],
            'credits' => 0,
            'trust_score' => $score,
            'trust_checks' => $checks,
            'design_creative_id' => $creativeId,
        ]);

        $this->apply($creative, $item, notify: false);

        $shop->feed()->create([
            'kind' => 'suggestion',
            'title' => __('A festival design is ready for you', [], 'en'),
            'body' => $item->title,
            'link' => '/app/studio/editor?id='.$item->id,
            'created_at' => now(),
        ]);

        return $item->refresh();
    }

    /**
     * Items still "making" when no webhook came: asks the backend, gives up after the timeout.
     */
    public function refresh(ContentItem $item): ContentItem
    {
        try {
            $creative = $this->backend->creative((string) $item->design_creative_id);
        } catch (DikhoBackendException $e) {
            if ($e->isNotFound()) {
                return $this->fail($item, 'The design job was not found.');
            }
            throw $e;
        }

        $item = $this->apply($creative, $item) ?? $item;
        $requested = isset($item->design_meta['requested_at']) ? CarbonImmutable::parse($item->design_meta['requested_at']) : $item->updated_at;
        if ($item->design_status === 'making' && $requested?->lt(now()->subMinutes(self::TIMEOUT_MINUTES))) {
            return $this->fail($item, 'The design took too long.');
        }

        return $item;
    }

    /**
     * @param  array<string, mixed>  $creative
     * @param  array<string, mixed>  $extra
     */
    private function started(ContentItem $item, array $creative, array $extra): ContentItem
    {
        $id = (string) ($creative['id'] ?? '');
        if ($id === '') {
            throw new DikhoBackendException('dikho-backend design request: no creative id in the answer.');
        }

        $meta = array_diff_key($item->design_meta ?? [], array_flip(['error', 'instruction']));
        $item->forceFill([
            'design_status' => 'making',
            'design_creative_id' => $id,
            'design_meta' => ['requested_at' => now()->toIso8601String()] + $extra + $meta,
        ])->save();

        if (in_array($creative['status'] ?? null, ['done', 'failed'], true)) {
            return $this->apply($creative, $item) ?? $item;
        }

        return $item;
    }

    /**
     * The design options that carry a design id and a picture.
     *
     * @return list<array<string, mixed>>
     */
    private function usableOptions(mixed $options): array
    {
        return array_values(array_filter((array) $options, fn ($o): bool => is_array($o) && filled($o['designId'] ?? null) && filled($o['imageUrl'] ?? null)));
    }

    private function designPath(ContentItem $item, int $revision, string $extension, ?string $designId): string
    {
        $key = $designId === null ? '' : '-'.substr(md5($designId), 0, 6);

        return "designs/{$item->shop_id}/{$item->id}-{$revision}{$key}.{$extension}";
    }

    /**
     * Saves the pictures of every option next to the chosen one, so the owner can compare them. An option whose
     * picture cannot be fetched is left out; the chosen design never depends on it.
     *
     * @param  list<array<string, mixed>>  $options
     * @return list<array{id: string, path: string, template: string|null, score: int|float|null, selected: bool}>
     */
    private function storeChoices(ContentItem $item, array $options, string $chosenId, string $chosenPath, int $revision): array
    {
        $choices = [];
        foreach ($options as $option) {
            $id = (string) $option['designId'];
            $path = $chosenPath;
            if ($id !== $chosenId) {
                try {
                    $image = $this->backend->download((string) $option['imageUrl']);
                } catch (DikhoBackendException) {
                    continue;
                }
                $extension = match ($image['type']) {
                    'image/jpeg' => 'jpg',
                    'image/webp' => 'webp',
                    default => 'png',
                };
                $path = $this->designPath($item, $revision, $extension, $id);
                Storage::disk('public')->put($path, $image['body']);
            }
            $qa = is_array($option['qa'] ?? null) ? ($option['qa']['score'] ?? null) : null;
            $choices[] = [
                'id' => $id,
                'path' => $path,
                'template' => is_array($option['template'] ?? null) ? ($option['template']['title'] ?? null) : null,
                'score' => is_numeric($qa) ? $qa + 0 : null,
                'selected' => $id === $chosenId,
            ];
        }

        return $choices;
    }

    /**
     * Removes the pictures of the earlier design and options, except the ones still in use.
     *
     * @param  list<string>  $keep
     */
    private function deleteUnused(ContentItem $item, array $keep): void
    {
        $old = array_filter([$item->design_path, ...array_column((array) ($item->design_meta['choices'] ?? []), 'path')]);
        foreach (array_diff(array_unique($old), $keep) as $path) {
            Storage::disk('public')->delete($path);
        }
    }

    private function fail(ContentItem $item, string $error, bool $notify = true): ContentItem
    {
        $wasFailed = $item->design_status === 'failed';
        $item->forceFill([
            'design_status' => 'failed',
            'design_meta' => ['error' => mb_substr($error, 0, 500)] + ($item->design_meta ?? []),
        ])->save();

        if ($notify && ! $wasFailed) {
            $item->shop->feed()->create([
                'kind' => 'design',
                'title' => __('A design could not be made', [], 'en'),
                'body' => $item->title,
                'link' => '/app/studio/editor?id='.$item->id,
                'created_at' => now(),
            ]);
        }

        return $item;
    }

    /**
     * @return list<array{slot: string|null, text: string, photographer: string|null, profile_url: string|null, photo_url: string|null}>
     */
    private function credits(mixed $credits): array
    {
        $out = [];
        foreach ((array) $credits as $credit) {
            if (is_array($credit) && filled($credit['text'] ?? null)) {
                $out[] = [
                    'slot' => isset($credit['slot']) ? (string) $credit['slot'] : null,
                    'text' => (string) $credit['text'],
                    'photographer' => isset($credit['photographer']) ? (string) $credit['photographer'] : null,
                    'profile_url' => $this->httpUrl($credit['profileUrl'] ?? null),
                    'photo_url' => $this->httpUrl($credit['photoUrl'] ?? null),
                ];
            }
        }

        return $out;
    }

    /**
     * @return array{caption: string|null, hashtags: list<string>, whatsapp: string|null}|null
     */
    private function postCopy(mixed $copy): ?array
    {
        if (! is_array($copy)) {
            return null;
        }

        return [
            'caption' => is_string($copy['caption'] ?? null) ? $copy['caption'] : null,
            'hashtags' => array_values(array_filter((array) ($copy['hashtags'] ?? []), 'is_string')),
            'whatsapp' => is_string($copy['whatsapp'] ?? null) ? $copy['whatsapp'] : null,
        ];
    }

    private function httpUrl(mixed $url): ?string
    {
        return is_string($url) && preg_match('#^https?://#i', $url) ? $url : null;
    }
}
