<?php

namespace App\Services;

use App\Exceptions\DikhoBackendException;
use App\Models\ContentItem;
use App\Models\Occasion;
use App\Models\Shop;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Finished designs for content items, made by dikho-backend. A request marks the item "making";
 * the result arrives by webhook (or the refresh command), the image is copied to the public disk.
 */
class ContentDesigns
{
    public const TIMEOUT_MINUTES = 30;

    /** A post still not made after this long is given up (the backend's own job stops after 15 minutes). */
    private const GIVE_UP_MINUTES = 20;

    /** One quick status check per poll; the waiting screen asks again anyway. */
    private const PROGRESS_TIMEOUT_SECONDS = 5;

    /** Photo kinds an owner can put on a design. */
    public const PHOTO_KINDS = ['photo', 'product', 'cover'];

    /** Earlier versions kept per design, to go back to. */
    private const HISTORY = 6;

    /** Words of a post and the design slot roles they belong in (first visible match, reading order). */
    private const WORD_ROLES = [
        'hook' => ['headline'],
        'subline' => ['subheadline', 'offer_details'],
        'cta' => ['cta'],
        'terms' => ['disclaimer'],
    ];

    public function __construct(private DikhoBackend $backend, private CopyWriter $writer, private OccasionSync $occasions) {}

    /**
     * A new AI design for the piece. With a template id: that template, one design ("try another look").
     */
    public function request(ContentItem $item, ?string $templateId = null): ContentItem
    {
        $item->loadMissing('shop.products', 'occasion', 'product');
        $payload = BackendMapping::designRequest($item);
        if ($templateId !== null) {
            $payload = ['templateId' => $templateId, 'variants' => 1] + $payload;
        }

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

        return $this->started($item, $creative, ['pending' => $templateId === null ? 'make' : 'look']);
    }

    /**
     * A change described in words, made by the AI.
     */
    public function edit(ContentItem $item, string $instruction): ContentItem
    {
        $item->loadMissing('shop');
        $creative = $this->backend->editCreative((string) $item->design_creative_id, $instruction, BackendMapping::ownerPhotos($item));

        return $this->started($item, $creative, ['instruction' => $instruction, 'pending' => 'ai']);
    }

    /**
     * How many more AI requests (new designs, AI changes, other looks) the piece may make. The owner's own edits are
     * not counted. Free businesses get fewer.
     */
    public function aiRequestsLeft(ContentItem $item): int
    {
        $item->loadMissing('shop');
        $limit = $item->shop?->isOnFreePlan()
            ? (int) config('services.dikho_backend.ai_requests_per_post_free', 3)
            : (int) config('services.dikho_backend.ai_requests_per_post', 12);

        return max(0, $limit - (int) ($item->design_meta['ai_requests'] ?? 0));
    }

    /**
     * What the owner can change on the current design (from dikho-backend), with the post's own photos to choose from.
     *
     * @return array<string, mixed>
     */
    public function fields(ContentItem $item): array
    {
        $fields = $this->backend->creativeFields((string) $item->design_creative_id);
        $tooLong = (array) ($item->design_meta['too_long'] ?? []);

        return [
            'template' => $fields['template'] ?? null,
            'language' => $fields['language'] ?? $item->language,
            'fields' => array_values(array_map(fn (array $f): array => [...$f, 'too_long' => in_array($f['slot'] ?? null, $tooLong, true)],
                array_filter((array) ($fields['fields'] ?? []), fn ($f): bool => is_array($f) && filled($f['slot'] ?? null)))),
        ];
    }

    /**
     * The owner's own changes to the design: texts and what is shown by slot, and the shop's own photos by slot.
     *
     * @param  array{texts?: array<string, string|null>, visible?: array<string, bool>, photo_ids?: array<string, int>}  $changes
     */
    public function change(ContentItem $item, array $changes): ContentItem
    {
        $item->loadMissing('shop');
        $payload = array_filter([
            'texts' => array_map(fn ($t): string => (string) $t, (array) ($changes['texts'] ?? [])),
            'visible' => array_map(fn ($v): bool => (bool) $v, (array) ($changes['visible'] ?? [])),
            'photos' => $this->photoUrls($item, (array) ($changes['photo_ids'] ?? [])),
        ], fn (array $v): bool => $v !== []);
        if ($payload === []) {
            throw new \InvalidArgumentException('Nothing to change.');
        }

        // Saved on the design at once and shown live; the picture is made when the post is final (finalize).
        $creative = $this->backend->changeCreative((string) $item->design_creative_id, [...$payload, 'draft' => true]);
        if (in_array($creative['status'] ?? null, ['queued', 'running'], true)) {
            return $this->started($item, $creative, ['pending' => 'own']); // an older backend: a run after all
        }
        $design = is_array($creative['design'] ?? null) ? $creative['design'] : [];
        $meta = array_diff_key($item->design_meta ?? [], array_flip(['error', 'change_failed']));
        $item->forceFill(['design_meta' => [
            ...$meta,
            'stale' => (bool) ($design['stale'] ?? true),
            'draft_revision' => $design['revision'] ?? null,
            'reply' => is_string($creative['reply'] ?? null) ? $creative['reply'] : null,
            'edited_at' => now()->toIso8601String(),
        ]])->save();

        return $item;
    }

    /**
     * Saved in the live editor (Advanced): the design changed, its picture not yet.
     */
    public function saved(ContentItem $item): ContentItem
    {
        $item->forceFill(['design_meta' => [...($item->design_meta ?? []), 'stale' => true, 'edited_at' => now()->toIso8601String()]])->save();

        return $item;
    }

    /**
     * The post is final (posting, scheduling, downloading, sharing): makes its picture when the design changed since
     * the last one. Unchanged = nothing to do.
     */
    public function finalize(ContentItem $item): ContentItem
    {
        if (empty($item->design_meta['stale']) && filled($item->design_path)) {
            return $item;
        }

        return $this->started($item, $this->backend->syncCreative((string) $item->design_creative_id), ['pending' => 'final']);
    }

    /**
     * The picture shows what the owner sees on the live design (no draft changes waiting for a picture).
     */
    public static function isFinal(ContentItem $item): bool
    {
        if (blank($item->design_creative_id) || $item->design_status === 'failed') {
            return true;
        }

        return $item->design_status === 'ready' && empty($item->design_meta['stale']);
    }

    /**
     * Puts the post's current words (first line, second line, button, terms) on the design, where the design has a
     * place for them. Null when the design already shows them.
     */
    public function syncWords(ContentItem $item): ?ContentItem
    {
        $texts = $this->wordChanges($item, (array) ($this->backend->creativeFields((string) $item->design_creative_id)['fields'] ?? []));

        return $texts === [] ? null : $this->change($item, ['texts' => $texts]);
    }

    /**
     * Goes back to an earlier version kept in the piece's history.
     */
    public function restore(ContentItem $item, int $revision): ContentItem
    {
        $known = collect((array) ($item->design_meta['history'] ?? []))->contains(fn ($h): bool => is_array($h) && (int) ($h['revision'] ?? 0) === $revision);
        if (! $known) {
            throw new \InvalidArgumentException('Unknown version.');
        }

        return $this->started($item, $this->backend->changeCreative((string) $item->design_creative_id, ['restore' => $revision]), ['pending' => 'restore', 'restoring' => $revision]);
    }

    /**
     * Other templates in the design's format, with their preview pictures copied to the public disk (kept a week).
     *
     * @return list<array{id: string, title: string, url: string}>
     */
    public function looks(ContentItem $item): array
    {
        $looks = [];
        foreach ($this->backend->creativeLooks((string) $item->design_creative_id) as $look) {
            $id = (string) ($look['id'] ?? '');
            if ($id === '' || preg_match('/^[A-Za-z0-9_.-]{1,120}$/', $id) !== 1) {
                continue;
            }
            $path = $this->lookPreview($id);
            if ($path !== null) {
                $looks[] = ['id' => $id, 'title' => (string) ($look['title'] ?? $id), 'url' => $this->previewUrl($item, $id)];
            }
        }

        return $looks;
    }

    /**
     * Where a design being made is: the stage in plain words and, while one design is made, its template.
     *
     * @return array{status: string, stage: string, template: array{id: string, url: string|null}|null}
     */
    public function progress(ContentItem $item): array
    {
        if ($item->design_status !== 'making' || blank($item->design_creative_id)) {
            return ['status' => (string) $item->design_status, 'stage' => $item->design_status === 'ready' ? 'done' : 'waiting', 'template' => null];
        }

        $pending = (string) ($item->design_meta['pending'] ?? 'make');
        $since = filled($item->design_meta['requested_at'] ?? null) ? max(0, (int) CarbonImmutable::parse($item->design_meta['requested_at'])->diffInSeconds(now(), true)) : null;
        $known = (array) Cache::get(self::progressKey($item), []);

        $step = 'status';
        try {
            $creative = $this->backend->creative((string) $item->design_creative_id, self::PROGRESS_TIMEOUT_SECONDS);
            if (in_array($creative['status'] ?? null, ['done', 'failed'], true)) {
                // The news may not have arrived yet: take it now, so the screen moves on.
                $step = 'picture';
                $item = $this->apply($creative, $item) ?? $item;
                Cache::forget(self::progressKey($item));

                return ['status' => (string) $item->design_status, 'stage' => $item->design_status === 'ready' ? 'done' : 'failed', 'template' => null];
            }
        } catch (DikhoBackendException $e) {
            // only the post itself missing at the backend means it is lost (a missing picture file is not)
            if ($e->isNotFound() && $step === 'status') {
                $this->fail($item, 'The design was lost. Make it again.');

                return ['status' => 'failed', 'stage' => 'failed', 'template' => null];
            }
            // Not answering (or the picture could not be fetched): say so, keep what was known, and give up in the end.
            if (Cache::add("design-backend-down-logged:{$item->id}:{$step}", true, 60)) {
                Log::warning("design progress for content {$item->id} ({$step}): {$e->getMessage()}");
            }
            if ($since !== null && $since > self::GIVE_UP_MINUTES * 60) {
                $this->fail($item, 'Making the post took too long. Try again.');

                return ['status' => 'failed', 'stage' => 'failed', 'template' => null];
            }

            return [
                'status' => 'making', 'queued' => false, 'unreachable' => true, 'retry_after' => 10, 'seconds' => $since,
                // what went wrong, on a developer's machine only
                ...(config('app.debug') ? ['detail' => "{$step}: {$e->getMessage()}"] : []),
                'stage' => (string) ($known['stage'] ?? self::stage('', $pending)), 'template' => $known['template'] ?? null,
            ];
        }

        [$step, $template] = array_pad(explode('@', (string) ($creative['step'] ?? ''), 2), 2, null);
        if (str_starts_with((string) $step, 'design:')) {
            $template = substr((string) $step, 7);
        }
        $template = is_string($template) && preg_match('/^[A-Za-z0-9_.-]{1,120}$/', $template) === 1 ? $template : null;

        if ($since !== null && $since > self::GIVE_UP_MINUTES * 60) {
            $this->fail($item, 'Making the post took too long. Try again.');

            return ['status' => 'failed', 'stage' => 'failed', 'template' => null];
        }

        $progress = [
            'status' => 'making',
            'queued' => ($creative['status'] ?? null) === 'queued',
            'unreachable' => false,
            'retry_after' => 2,
            'seconds' => $since,
            'stage' => self::stage((string) $step, $pending),
            'template' => $template === null ? null : ['id' => $template, 'url' => $this->lookPreview($template) !== null ? $this->previewUrl($item, $template) : null],
        ];
        // A refresh shows where it was, not the first step.
        Cache::put(self::progressKey($item), ['stage' => $progress['stage'], 'template' => $progress['template']], now()->addHour());

        return $progress;
    }

    private static function progressKey(ContentItem $item): string
    {
        return "design-progress:{$item->id}:".($item->design_meta['requested_at'] ?? '');
    }

    /**
     * A signed link to the design in Creative Studio's live editor.
     *
     * @return array<string, mixed>
     */
    public function canvas(ContentItem $item): array
    {
        $link = $this->backend->creativeCanvas((string) $item->design_creative_id);

        return array_intersect_key($link, array_flip(['viewUrl', 'editUrl', 'origin', 'expiresAt']));
    }

    /**
     * After the owner saved in the live editor: the saved design becomes the piece's picture.
     */
    public function sync(ContentItem $item): ContentItem
    {
        // Advanced saves no longer make a picture: the design is marked changed, the picture comes with finalize.
        return $this->saved($item);
    }

    /**
     * A step of dikho-backend's work in words the owner understands.
     */
    public static function stage(string $step, string $pending = 'make'): string
    {
        return match (true) {
            $step === '' || in_array($step, ['queued', 'starting', 'inputs', 'context', 'understand'], true) => in_array($pending, ['own', 'restore', 'final'], true) ? 'saving' : 'reading',
            in_array($step, ['search', 'select', 'find-format'], true) => 'choosing',
            str_starts_with($step, 'design:') || $step === 'write' => 'writing',
            in_array($step, ['stock', 'pick-photo'], true) || preg_match('/^(stock|picture|cutout):/', $step) === 1 => 'photos',
            $step === 'render' || str_starts_with($step, 'fit') || str_starts_with($step, 'shrink') => 'fitting',
            in_array($step, ['check', 'review', 'layout'], true) => 'checking',
            in_array($step, ['post-copy', 'store'], true) => 'finishing',
            in_array($step, ['plan', 'apply'], true) => 'changing',
            in_array($step, ['changes', 'earlier', 'saved'], true) => 'saving',
            default => 'writing',
        };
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
     * Applies a creative view from dikho-backend to the item it belongs to. A new version keeps the one before it in
     * the piece's history (same design only); a change that failed or changed nothing keeps the picture as it is.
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

        $meta = $item->design_meta ?? [];
        $runs = array_values(array_filter((array) ($creative['runs'] ?? []), 'is_array'));
        $lastRun = $runs === [] ? [] : $runs[count($runs) - 1];
        $designId = (string) ($design['designId'] ?? '');
        $revision = max(1, (int) ($design['revision'] ?? 1));
        $sameDesign = ($meta['creative_id'] ?? null) === $id && ($meta['design_id'] ?? null) === $designId;
        $reply = is_string($creative['reply'] ?? null) ? $creative['reply'] : null;
        $settled = ['pending' => null, 'restoring' => null, 'reply' => $reply, 'change_failed' => ($lastRun['status'] ?? null) === 'failed'];

        if ($sameDesign && (int) ($meta['revision'] ?? 0) === $revision && filled($item->design_path) && Storage::disk('public')->exists((string) $item->design_path)) {
            // Nothing new to show: a change that failed or changed nothing, or the same news twice.
            // The caption is written after the design is handed over, so "the same news" may bring it.
            $lateCopy = blank($meta['post_copy'] ?? null) ? $this->postCopy($creative['postCopy'] ?? null) : null;
            $final = ($meta['pending'] ?? null) === 'final' ? ['stale' => false] : []; // finalized with nothing new: the picture is current
            $item->forceFill(['design_status' => 'ready', 'design_meta' => [...array_diff_key($meta, array_flip(['error', 'instruction'])), ...$settled, ...$final, ...($lateCopy ? ['post_copy' => $lateCopy] : [])]])->save();

            return $item;
        }

        $image = $this->backend->download((string) $design['imageUrl']);
        $extension = $this->extension($image['type']);
        $designs = $this->usableDesigns([$design, ...(array) ($creative['options'] ?? [])]);
        $path = $this->designPath($item, $revision, $extension, count($designs) > 1 ? $designId : null);

        Storage::disk('public')->put($path, $image['body']);
        $choices = count($designs) > 1 ? $this->storeChoices($item, $designs, $designId, $path) : [];
        $history = $sameDesign ? $this->withEarlier($meta, (string) $item->design_path, $path) : [];
        $this->deleteUnused($item, [$path, ...array_column($choices, 'path'), ...array_column($history, 'path')]);
        $kind = ($meta['pending'] ?? null) === 'final' ? 'own' : $meta['pending'] ?? match ($lastRun['kind'] ?? null) {
            'edit' => 'ai',
            'manual' => 'own',
            default => 'make',
        };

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
                'too_long' => array_values(array_filter((array) ($design['tooLong'] ?? []), 'is_string')),
                'post_copy' => $this->postCopy($creative['postCopy'] ?? null),
                'options' => count($designs),
                'choices' => $choices,
                'history' => $history,
                'photo_ids' => array_values(array_filter((array) ($meta['photo_ids'] ?? []), 'is_int')),
                'ai_requests' => (int) ($meta['ai_requests'] ?? 0),
                'creative_id' => $id,
                'design_id' => $designId,
                'version_kind' => in_array($kind, ['make', 'look', 'ai', 'own', 'restore'], true) ? $kind : 'make',
                'ready_at' => now()->toIso8601String(),
                ...$settled,
                'change_failed' => false,
            ],
        ])->save();

        // The owner's own edits and choices are instant feedback on the screen, not news for the feed.
        if ($notify && ! in_array($kind, ['own', 'restore', 'final'], true)) {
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

        $meta = array_diff_key($item->design_meta ?? [], array_flip(['error', 'instruction', 'reply', 'change_failed']));
        if (in_array($extra['pending'] ?? null, ['make', 'look', 'ai'], true)) {
            $meta['ai_requests'] = (int) ($meta['ai_requests'] ?? 0) + 1;
        }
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
     * Designs (the current one and the options) that carry a design id and a picture, in a stable order.
     *
     * @param  list<mixed>  $designs
     * @return list<array<string, mixed>>
     */
    private function usableDesigns(array $designs): array
    {
        $usable = collect($designs)
            ->filter(fn ($d): bool => is_array($d) && filled($d['designId'] ?? null) && filled($d['imageUrl'] ?? null))
            ->unique(fn (array $d): string => (string) $d['designId'])
            ->sortBy(fn (array $d): string => (string) $d['designId'])
            ->values()
            ->all();

        return $usable;
    }

    /**
     * Each design job, revision and option gets its own file name, so a browser never shows an older picture it kept.
     */
    private function designPath(ContentItem $item, int $revision, string $extension, ?string $designId): string
    {
        $job = substr((string) preg_replace('/[^A-Za-z0-9_-]/', '', (string) $item->design_creative_id), 0, 40);
        $key = $designId === null ? '' : '-'.substr(md5($designId), 0, 6);

        return "designs/{$item->shop_id}/{$item->id}-{$job}-{$revision}{$key}.{$extension}";
    }

    private function extension(string $type): string
    {
        return match ($type) {
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            default => 'png',
        };
    }

    /**
     * Saves the picture of every design made next to the chosen one, so the owner can compare them. A picture already
     * saved for the same design and revision is reused; one that cannot be fetched is left out.
     *
     * @param  list<array<string, mixed>>  $designs
     * @return list<array{id: string, revision: int, path: string, template: string|null, score: int|float|null, selected: bool}>
     */
    private function storeChoices(ContentItem $item, array $designs, string $chosenId, string $chosenPath): array
    {
        $saved = collect((array) ($item->design_meta['choices'] ?? []))->filter(fn (mixed $choice): bool => is_array($choice))->keyBy('id');
        $choices = [];
        foreach ($designs as $design) {
            $id = (string) $design['designId'];
            $revision = max(1, (int) ($design['revision'] ?? 1));
            $path = $chosenPath;
            if ($id !== $chosenId) {
                $before = $saved->get($id);
                if ($before !== null && (int) ($before['revision'] ?? 0) === $revision && filled($before['path'] ?? null) && Storage::disk('public')->exists($before['path'])) {
                    $path = (string) $before['path'];
                } else {
                    try {
                        $image = $this->backend->download((string) $design['imageUrl']);
                    } catch (DikhoBackendException) {
                        continue;
                    }
                    $path = $this->designPath($item, $revision, $this->extension($image['type']), $id);
                    Storage::disk('public')->put($path, $image['body']);
                }
            }
            $qa = is_array($design['qa'] ?? null) ? ($design['qa']['score'] ?? null) : null;
            $choices[] = [
                'id' => $id,
                'revision' => $revision,
                'path' => $path,
                'template' => is_array($design['template'] ?? null) ? ($design['template']['title'] ?? null) : null,
                'score' => is_numeric($qa) ? $qa + 0 : null,
                'selected' => $id === $chosenId,
            ];
        }

        return $choices;
    }

    /**
     * The history with the version being replaced in front (newest first, at most HISTORY entries).
     *
     * @param  array<string, mixed>  $meta
     * @return list<array{revision: int, path: string, kind: string, at: string|null}>
     */
    private function withEarlier(array $meta, string $oldPath, string $newPath): array
    {
        $history = array_values(array_filter((array) ($meta['history'] ?? []), fn ($h): bool => is_array($h) && isset($h['revision'], $h['path'])));
        if ($oldPath !== '' && $oldPath !== $newPath && isset($meta['revision']) && Storage::disk('public')->exists($oldPath)) {
            array_unshift($history, ['revision' => (int) $meta['revision'], 'path' => $oldPath, 'kind' => (string) ($meta['version_kind'] ?? 'make'), 'at' => $meta['ready_at'] ?? null]);
        }

        return array_slice(collect($history)->unique('revision')->values()->all(), 0, self::HISTORY);
    }

    /**
     * Removes the pictures of the earlier design, options and versions, except the ones still in use.
     *
     * @param  list<string>  $keep
     */
    private function deleteUnused(ContentItem $item, array $keep): void
    {
        $meta = $item->design_meta ?? [];
        $old = array_filter([$item->design_path, ...array_column((array) ($meta['choices'] ?? []), 'path'), ...array_column((array) ($meta['history'] ?? []), 'path')]);
        foreach (array_diff(array_unique($old), $keep) as $path) {
            Storage::disk('public')->delete($path);
        }
    }

    /**
     * Public URLs of the shop's own photos, by slot. Photos of other shops, logos and unknown ids are left out.
     *
     * @param  array<string, mixed>  $photoIds
     * @return array<string, string>
     */
    private function photoUrls(ContentItem $item, array $photoIds): array
    {
        $ids = array_values(array_filter(array_map('intval', $photoIds)));
        if ($ids === []) {
            return [];
        }
        $media = $item->shop->media()->whereIn('id', $ids)->whereIn('kind', self::PHOTO_KINDS)->get()->keyBy('id');
        $urls = [];
        foreach ($photoIds as $slot => $mediaId) {
            $found = $media->get((int) $mediaId);
            if ($found !== null) {
                $urls[(string) $slot] = Storage::disk('public')->url($found->path);
            }
        }

        return $urls;
    }

    /**
     * @param  list<mixed>  $fields
     * @return array<string, string>
     */
    private function wordChanges(ContentItem $item, array $fields): array
    {
        $texts = [];
        $used = [];
        foreach (self::WORD_ROLES as $word => $roles) {
            $value = trim((string) ($item->{$word} ?? ''));
            if ($value === '') {
                continue;
            }
            foreach ($fields as $field) {
                if (! is_array($field) || ($field['type'] ?? null) !== 'text' || ! in_array($field['role'] ?? null, $roles, true) || in_array($field['slot'], $used, true)) {
                    continue;
                }
                $used[] = $field['slot'];
                if (trim((string) ($field['text'] ?? '')) !== $value || ! ($field['visible'] ?? true)) {
                    $texts[(string) $field['slot']] = $value;
                }
                break;
            }
        }

        return $texts;
    }

    /**
     * Where the browser gets a template's preview: through the API, so it never depends on the storage link.
     */
    private function previewUrl(ContentItem $item, string $templateId): string
    {
        return "/api/content/{$item->id}/design/template/".rawurlencode($templateId);
    }

    /**
     * A template's preview on the public disk; fetched again after a week. Null when it cannot be fetched.
     */
    public function lookPreview(string $templateId): ?string
    {
        $disk = Storage::disk('public');
        foreach (['png', 'jpg', 'webp'] as $extension) {
            $path = "looks/{$templateId}.{$extension}";
            if ($disk->exists($path) && $disk->lastModified($path) > now()->subDays(7)->getTimestamp()) {
                return $path;
            }
        }

        // A preview that could not be fetched is not asked for again for a while (polling must stay quick).
        if (Cache::has("look-missing:{$templateId}")) {
            return null;
        }
        try {
            $image = $this->backend->templatePreview($templateId);
        } catch (DikhoBackendException) {
            Cache::put("look-missing:{$templateId}", true, now()->addMinutes(10));

            return null;
        }
        $path = "looks/{$templateId}.{$this->extension($image['type'])}";
        $disk->put($path, $image['body']);

        return $path;
    }

    /**
     * A design that could not be made. A picture from before, if any, stays on the piece.
     */
    private function fail(ContentItem $item, string $error, bool $notify = true): ContentItem
    {
        $wasFailed = $item->design_status === 'failed';
        $item->forceFill([
            'design_status' => 'failed',
            'design_meta' => ['error' => mb_substr($error, 0, 500), 'pending' => null, 'restoring' => null] + ($item->design_meta ?? []),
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
