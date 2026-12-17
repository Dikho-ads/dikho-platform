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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Finished designs for a content item, made by dikho-backend. Nothing is charged here: the piece's
 * own credits are charged when it is approved, as before.
 */
class ContentDesignController extends Controller
{
    private const RETRY_AFTER_MINUTES = 10;

    public function __construct(private DikhoBackend $backend, private ContentDesigns $designs) {}

    public function store(Request $request, int $id): JsonResponse
    {
        $item = $this->open($request, $id);
        abort_unless(BackendMapping::isVisual($item->type), 422, __('Designs are made for posts, statuses, reels, ads, Google posts and flyers.'));
        abort_if($item->design_status === 'making' && ! $this->stale($item), 409, __('A design is already being made for this piece.'));
        $this->ensureConfigured();

        return $this->respond($this->designs->request($item));
    }

    public function edit(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['instruction' => ['required', 'string', 'min:2', 'max:500']]);
        $item = $this->open($request, $id);
        abort_unless(filled($item->design_creative_id) && in_array($item->design_status, ['ready', 'failed'], true), 422, __('Make a design first.'));
        $this->ensureConfigured();

        try {
            $item = $this->designs->edit($item, $data['instruction']);
        } catch (DikhoBackendException $e) {
            abort_if(in_array($e->status, [404, 409, 422], true), 422, __('This design cannot be changed. Make a new one.'));
            throw $e;
        }

        return $this->respond($item);
    }

    private function open(Request $request, int $id): ContentItem
    {
        $item = $this->shop($request)->contentItems()->findOrFail($id);
        abort_if(in_array($item->status, ['posted', 'skipped'], true), 422, __('“:title” is already :status.', ['title' => $item->title, 'status' => __('status.'.$item->status)]));

        return $item;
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
        return response()->json(['item' => new ContentItemResource($item->load('occasion', 'product'))], 202);
    }
}
