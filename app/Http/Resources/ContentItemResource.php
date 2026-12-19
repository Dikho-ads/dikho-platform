<?php

namespace App\Http\Resources;

use App\Models\ContentItem;
use App\Services\AreaPauses;
use App\Services\ContentDesigns;
use App\Services\BackendMapping;
use App\Services\CopyWriter;
use App\Services\DikhoBackend;
use App\Services\Playbooks;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/**
 * @mixin ContentItem
 */
class ContentItemResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'type_label' => Playbooks::formatLabel($this->type),
            'angle' => $this->angle,
            'stage' => $this->stage,
            'language' => $this->language,
            'language_label' => Playbooks::LANGUAGES[$this->language] ?? $this->language,
            'title' => $this->title,
            'hook' => $this->hook,
            'subline' => $this->subline,
            'caption' => $this->caption,
            'cta' => $this->cta,
            'terms' => $this->terms,
            'ratio' => $this->ratio,
            'theme' => $this->theme,
            'photo_slot' => $this->photo_slot,
            'status' => $this->status,
            'hold' => app(AreaPauses::class)->present($this->resource),
            'source' => $this->source,
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'posted_at' => $this->posted_at?->toIso8601String(),
            'channels' => $this->channels ?? [],
            'credits' => $this->credits,
            'trust_score' => $this->trust_score,
            'trust_checks' => CopyWriter::presentChecks($this->trust_checks ?? []),
            'why' => isset(Playbooks::ANGLE_WHY[$this->angle]) ? __(Playbooks::ANGLE_WHY[$this->angle]) : null,
            'metrics' => [
                'views' => $this->views,
                'chats' => $this->chats,
                'calls' => $this->calls,
                'qr_scans' => $this->qr_scans,
            ],
            'plan_id' => $this->plan_id,
            'campaign_id' => $this->campaign_id,
            'occasion' => $this->whenLoaded('occasion', fn () => $this->occasion ? ['id' => $this->occasion->id, 'slug' => $this->occasion->slug, 'name' => $this->occasion->name] : null),
            'product' => $this->whenLoaded('product', fn () => $this->product ? ['id' => $this->product->id, 'name' => $this->product->name] : null),
            'design' => [
                'available' => BackendMapping::isVisual($this->type) && app(DikhoBackend::class)->isConfigured(),
                'status' => $this->design_status,
                'url' => $this->design_path ? parse_url(Storage::disk('public')->url($this->design_path), PHP_URL_PATH) : null,
                'meta' => array_diff_key($this->design_meta ?? [], array_flip(['requested_at', 'choices', 'history', 'creative_id', 'design_id', 'ai_requests']))
                    + ['choices' => $this->designChoices(), 'history' => $this->designHistory(), 'ai_left' => $this->resource->relationLoaded('shop') && ($this->design_creative_id || $this->design_status) ? app(ContentDesigns::class)->aiRequestsLeft($this->resource) : null],
            ],
        ];
    }

    /**
     * Earlier versions of the current design, newest first, to go back to.
     *
     * @return list<array{revision: int, url: string, kind: string, at: string|null}>
     */
    private function designHistory(): array
    {
        return array_values(array_map(fn (array $h): array => [
            'revision' => (int) $h['revision'],
            'url' => (string) parse_url(Storage::disk('public')->url($h['path']), PHP_URL_PATH),
            'kind' => (string) ($h['kind'] ?? 'make'),
            'at' => $h['at'] ?? null,
        ], array_filter((array) ($this->design_meta['history'] ?? []), fn ($h): bool => is_array($h) && isset($h['revision'], $h['path']))));
    }

    /**
     * The design options with their pictures, for choosing between them (empty when only one design was made).
     *
     * @return list<array{id: string, url: string, template: string|null, score: int|float|null, selected: bool}>
     */
    private function designChoices(): array
    {
        return array_values(array_map(fn (array $c): array => [
            'id' => $c['id'],
            'url' => (string) parse_url(Storage::disk('public')->url($c['path']), PHP_URL_PATH),
            'template' => $c['template'] ?? null,
            'score' => $c['score'] ?? null,
            'selected' => (bool) ($c['selected'] ?? false),
        ], array_filter((array) ($this->design_meta['choices'] ?? []), fn ($c): bool => is_array($c) && isset($c['id'], $c['path']))));
    }
}
