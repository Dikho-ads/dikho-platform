<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\DikhoBackendException;
use App\Http\Controllers\Controller;
use App\Http\Resources\ContentItemResource;
use App\Models\ContentItem;
use App\Services\BackendMapping;
use App\Services\ContentDesigns;
use App\Services\DikhoBackend;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;
use InvalidArgumentException;

/**
 * Finished designs for a content item, made on Creative Studio through dikho-backend. Nothing is charged here: the
 * piece's own credits are charged when it is approved, as before. AI requests (new designs, AI changes, other looks)
 * are capped per piece; the owner's own edits (texts, photos, show / hide, going back) are not.
 */
class ContentDesignController extends Controller
{
    private const RETRY_AFTER_MINUTES = 10;

    /** A slot name as Creative Studio templates use them. */
    private const SLOT = '/^[A-Za-z0-9_.\-]{1,60}$/';

    public function __construct(private DikhoBackend $backend, private ContentDesigns $designs) {}

    public function store(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'photo_ids' => ['nullable', 'array', 'max:'.BackendMapping::MAX_PHOTOS],
            'photo_ids.*' => ['integer'],
        ]);
        $item = $this->open($request, $id);
        abort_unless(BackendMapping::isVisual($item->type), 422, __('Designs are made for posts, statuses, reels, ads, Google posts and flyers.'));
        $this->ensureFree($item);
        $this->ensureAiLeft($item);
        $this->ensureConfigured();

        if (array_key_exists('photo_ids', $data)) {
            $this->rememberPhotos($item, (array) $data['photo_ids']);
        }

        return $this->respond($this->designs->request($item));
    }

    /**
     * A change described in words, made by the AI.
     */
    public function edit(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['instruction' => ['required', 'string', 'min:2', 'max:500']]);
        $item = $this->designed($request, $id);
        $this->ensureAiLeft($item);

        return $this->guarded(fn (): ContentItem => $this->designs->edit($item, $data['instruction']));
    }

    /**
     * What the owner can change on the design by hand: each text and photo, in reading order.
     */
    public function fields(Request $request, int $id): JsonResponse
    {
        $item = $this->open($request, $id);
        abort_if(blank($item->design_creative_id) || ! in_array($item->design_status, ['ready', 'failed', 'making'], true), 422, __('Make a design first.'));
        $this->ensureConfigured();

        try {
            return response()->json(['data' => $this->designs->fields($item)]);
        } catch (DikhoBackendException $e) {
            abort_if(in_array($e->status, [404, 409], true), 422, __('This design cannot be changed. Make a new one.'));
            throw $e;
        }
    }

    /**
     * The owner's own changes: texts and what is shown, by slot, and the shop's own photos by slot. No AI, no limit.
     */
    public function change(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'texts' => ['nullable', 'array', 'max:30'],
            'texts.*' => ['nullable', 'string', 'max:500'],
            'visible' => ['nullable', 'array', 'max:30'],
            'visible.*' => ['boolean'],
            'photo_ids' => ['nullable', 'array', 'max:6'],
            'photo_ids.*' => ['integer'],
        ]);
        foreach (['texts', 'visible', 'photo_ids'] as $group) {
            foreach (array_keys((array) ($data[$group] ?? [])) as $slot) {
                abort_unless(is_string($slot) && preg_match(self::SLOT, $slot) === 1, 422, __('Unknown part of the design.'));
            }
        }
        abort_if(array_filter([$data['texts'] ?? [], $data['visible'] ?? [], $data['photo_ids'] ?? []]) === [], 422, __('Nothing to change.'));
        $item = $this->designed($request, $id);

        return $this->guarded(function () use ($item, $data): ContentItem {
            try {
                return $this->scheduledFinal($this->designs->change($item, $data));
            } catch (InvalidArgumentException) {
                abort(422, __('Nothing to change.'));
            }
        });
    }

    /**
     * Puts the post's current words on the design where it has a place for them.
     */
    public function words(Request $request, int $id): JsonResponse
    {
        $item = $this->designed($request, $id);
        $changed = null;
        $response = $this->guarded(function () use ($item, &$changed): ContentItem {
            $changed = $this->designs->syncWords($item);

            return $changed ?? $item;
        });

        return $changed === null ? response()->json(['item' => new ContentItemResource($item->load('occasion', 'product', 'shop')), 'changed' => false]) : $response;
    }

    /**
     * Goes back to an earlier version of the design.
     */
    public function restore(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['revision' => ['required', 'integer', 'min:1']]);
        $item = $this->designed($request, $id);

        return $this->guarded(function () use ($item, $data): ContentItem {
            try {
                return $this->designs->restore($item, (int) $data['revision']);
            } catch (InvalidArgumentException) {
                abort(422, __('This version is no longer kept.'));
            }
        });
    }

    /**
     * Other templates the design could be made with.
     */
    public function looks(Request $request, int $id): JsonResponse
    {
        $item = $this->designed($request, $id);

        try {
            return response()->json(['data' => $this->designs->looks($item)]);
        } catch (DikhoBackendException $e) {
            abort_if(in_array($e->status, [404, 409], true), 422, __('This design cannot be changed. Make a new one.'));
            throw $e;
        }
    }

    /**
     * A new design on another template (one AI request).
     */
    public function look(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['template_id' => ['required', 'string', 'max:120', 'regex:/^[A-Za-z0-9_.\-]+$/']]);
        $item = $this->designed($request, $id);
        $this->ensureAiLeft($item);

        return $this->respond($this->designs->request($item, $data['template_id']));
    }

    /**
     * A template's preview picture, for the waiting screen and the other looks.
     */
    public function template(Request $request, int $id, string $template): Response
    {
        $this->shop($request)->contentItems()->findOrFail($id);
        $this->ensureConfigured();
        $path = $this->designs->lookPreview($template);
        abort_if($path === null, 404);

        return Storage::disk('public')->response($path, null, ['Cache-Control' => 'private, max-age=3600']);
    }

    /**
     * Where the post being made is, for the live waiting screen (polled every couple of seconds).
     */
    public function progress(Request $request, int $id): JsonResponse
    {
        $item = $this->shop($request)->contentItems()->findOrFail($id);
        $this->ensureConfigured();

        try {
            $progress = $this->designs->progress($item);
        } catch (DikhoBackendException $e) {
            if ($e->isNotFound()) {
                $progress = ['status' => 'making', 'stage' => 'reading', 'template' => null];
            } else {
                throw $e;
            }
        }

        return response()->json(['data' => $progress, 'item' => $progress['status'] !== 'making' ? new ContentItemResource($item->refresh()->load('occasion', 'product', 'shop')) : null]);
    }

    /**
     * A signed link that opens the design in Creative Studio's live editor (Advanced).
     */
    public function canvas(Request $request, int $id): JsonResponse
    {
        $item = $this->open($request, $id);
        abort_unless(filled($item->design_creative_id) && in_array($item->design_status, ['ready', 'failed'], true), 422, __('Make a design first.'));
        $this->ensureConfigured();

        try {
            return response()->json(['data' => $this->designs->canvas($item)]);
        } catch (DikhoBackendException $e) {
            abort_if(in_array($e->status, [404, 409], true), 422, __('This design cannot be changed. Make a new one.'));
            throw $e;
        }
    }

    /**
     * After saving in the live editor: the saved design becomes the post's picture.
     */
    public function sync(Request $request, int $id): JsonResponse
    {
        $item = $this->designed($request, $id);

        return $this->guarded(fn (): ContentItem => $this->scheduledFinal($this->designs->sync($item)));
    }

    /**
     * The post is final (posting, scheduling, downloading, sharing): its picture is made now if the design changed.
     * While it is made the answer says "making" and the app waits (design/progress) before going on.
     */
    public function finalize(Request $request, int $id): JsonResponse
    {
        $item = $this->shop($request)->contentItems()->findOrFail($id);
        abort_unless(filled($item->design_creative_id) && in_array($item->design_status, ['ready', 'making'], true), 422, __('Make a design first.'));
        if ($item->design_status === 'making') {
            return $this->respond($item);
        }
        $this->ensureConfigured();

        return $this->guarded(fn (): ContentItem => $this->designs->finalize($item));
    }

    /**
     * A scheduled post goes out by itself: a change to it gets its picture at once.
     */
    private function scheduledFinal(ContentItem $item): ContentItem
    {
        return $item->status === 'scheduled' && $item->design_status === 'ready' ? $this->designs->finalize($item) : $item;
    }

    /**
     * Chooses another of the options made for the piece. Nothing is charged.
     */
    public function select(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['design_id' => ['required', 'string', 'max:100']]);
        $item = $this->open($request, $id);
        abort_unless($item->design_status === 'ready', 422, __('Make a design first.'));
        $this->ensureConfigured();

        try {
            $item = $this->designs->select($item, $data['design_id']);
        } catch (InvalidArgumentException) {
            abort(422, __('This design cannot be changed. Make a new one.'));
        } catch (DikhoBackendException $e) {
            abort_if(in_array($e->status, [404, 409, 422], true), 422, __('This design cannot be changed. Make a new one.'));
            throw $e;
        }

        return response()->json(['item' => new ContentItemResource($item->load('occasion', 'product', 'shop'))]);
    }

    /**
     * Keeps the owner's own photos (their shop's photos, product and cover photos) for this piece.
     *
     * @param  list<mixed>  $ids
     */
    private function rememberPhotos(ContentItem $item, array $ids): void
    {
        $own = $item->shop->media()->whereIn('id', array_map('intval', $ids))->whereIn('kind', ContentDesigns::PHOTO_KINDS)->pluck('id')->all();
        $meta = $item->design_meta ?? [];
        $meta['photo_ids'] = array_values(array_map('intval', $own));
        $item->forceFill(['design_meta' => $meta])->save();
    }

    private function open(Request $request, int $id): ContentItem
    {
        $item = $this->shop($request)->contentItems()->findOrFail($id);
        abort_if(in_array($item->status, ['posted', 'skipped'], true), 422, __('“:title” is already :status.', ['title' => $item->title, 'status' => __('status.'.$item->status)]));

        return $item;
    }

    /**
     * An open piece with a finished design that is not being changed right now.
     */
    private function designed(Request $request, int $id): ContentItem
    {
        $item = $this->open($request, $id);
        abort_unless(filled($item->design_creative_id) && in_array($item->design_status, ['ready', 'failed', 'making'], true), 422, __('Make a design first.'));
        $this->ensureFree($item);
        $this->ensureConfigured();

        return $item;
    }

    private function ensureFree(ContentItem $item): void
    {
        abort_if($item->design_status === 'making' && ! $this->stale($item), 409, __('A design is already being made for this piece.'));
    }

    private function ensureAiLeft(ContentItem $item): void
    {
        if ($this->designs->aiRequestsLeft($item) < 1) {
            abort(response()->json([
                'message' => __('This post has used all its AI designs. Change the design yourself, or make a new post.'),
                'code' => 'design_limit',
            ], 422));
        }
    }

    /**
     * Runs a change on the backend; a design the backend can no longer change becomes a clear message.
     *
     * @param  Closure(): ContentItem  $change
     */
    private function guarded(Closure $change): JsonResponse
    {
        try {
            return $this->respond($change());
        } catch (DikhoBackendException $e) {
            abort_if(in_array($e->status, [404, 409, 422], true), 422, __('This design cannot be changed. Make a new one.'));
            throw $e;
        }
    }

    private function stale(ContentItem $item): bool
    {
        $requested = $item->design_meta['requested_at'] ?? null;

        return ! $requested || CarbonImmutable::parse($requested)->lt(now()->subMinutes(self::RETRY_AFTER_MINUTES));
    }

    private function ensureConfigured(): void
    {
        if (! $this->backend->isConfigured()) {
            throw DikhoBackendException::notConfigured();
        }
    }

    private function respond(ContentItem $item): JsonResponse
    {
        return response()->json(['item' => new ContentItemResource($item->load('occasion', 'product', 'shop'))], 202);
    }
}
