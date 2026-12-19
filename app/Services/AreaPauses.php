<?php

namespace App\Services;

use App\Models\AreaPause;
use App\Models\ContentItem;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Holds the cheerful posts of businesses in an area while something sad or serious is happening there.
 * A held post stays in its place; it is simply not suggested for sharing until the pause ends or is lifted,
 * and the owner can still share it if they decide to.
 */
class AreaPauses
{
    /** Posts in these states are waiting to go out. */
    private const WAITING = ['draft', 'ready', 'approved', 'scheduled'];

    /**
     * @param  array<string, mixed>  $data  the `signals.pause` webhook data
     */
    public function apply(array $data): ?AreaPause
    {
        if (blank($data['key'] ?? null) || blank($data['endsOn'] ?? null) || ! is_array($data['regions'] ?? null)) {
            return null;
        }

        $pause = AreaPause::query()->updateOrCreate(['key' => (string) $data['key']], [
            'regions' => array_values(array_map(fn ($r): string => mb_strtolower(trim((string) $r)), $data['regions'])),
            'starts_on' => Carbon::parse((string) ($data['startsOn'] ?? today()))->toDateString(),
            'ends_on' => Carbon::parse((string) $data['endsOn'])->toDateString(),
            'sensitivity' => $data['sensitivity'] ?? null,
            'title' => is_array($data['title'] ?? null) ? $data['title'] : ['en' => (string) $data['key']],
            'guidance' => is_array($data['guidance'] ?? null) ? $data['guidance'] : null,
            'lifted_at' => null,
        ]);

        Shop::query()->whereNotNull('setup_completed_at')->chunkById(200, function ($shops) use ($pause): void {
            foreach ($shops as $shop) {
                if (! $pause->covers($shop)) {
                    continue;
                }
                $held = $this->waiting($shop, $pause)->update(['held_by' => $pause->key, 'held_until' => $pause->ends_on->toDateString()]);
                if ($held > 0) {
                    $shop->feed()->create([
                        'kind' => 'pause',
                        'title' => __('We held :count posts for a few days', ['count' => $held], 'en'),
                        'body' => mb_substr($pause->text('title', 'en').' — '.$pause->text('guidance', 'en'), 0, 250),
                        'link' => '/app/posts',
                        'created_at' => now(),
                    ]);
                }
            }
        });

        return $pause;
    }

    public function lift(string $key): int
    {
        AreaPause::query()->where('key', $key)->update(['lifted_at' => now()]);

        return ContentItem::query()->where('held_by', $key)->update(['held_by' => null, 'held_until' => null]);
    }

    /**
     * Holds a post that was just scheduled or approved when its day falls inside an active pause for its business.
     */
    public function holdIfPaused(ContentItem $item): void
    {
        if ($item->scheduled_at === null || ! in_array($item->status, self::WAITING, true)) {
            return;
        }

        $day = $item->scheduled_at->copy()->startOfDay();
        $pause = AreaPause::query()->active()->where('starts_on', '<=', $day->toDateString())->where('ends_on', '>=', $day->toDateString())
            ->get()->first(fn (AreaPause $p): bool => $p->covers($item->shop));

        if ($pause !== null) {
            $item->forceFill(['held_by' => $pause->key, 'held_until' => $pause->ends_on->toDateString()])->save();
        }
    }

    /**
     * What the owner sees on a held post, in their language; null when it is not held (or the hold ended).
     *
     * @return array{title: string, guidance: string, until: string}|null
     */
    public function present(ContentItem $item): ?array
    {
        if (! $item->isHeld()) {
            return null;
        }

        $pause = AreaPause::query()->where('key', $item->held_by)->first();

        return [
            'title' => $pause?->text('title') ?? '',
            'guidance' => $pause?->text('guidance') ?? '',
            'until' => $item->held_until->toDateString(),
        ];
    }

    /**
     * @return HasMany<ContentItem, Shop>
     */
    private function waiting(Shop $shop, AreaPause $pause): HasMany
    {
        return $shop->contentItems()
            ->whereIn('status', self::WAITING)
            ->whereNull('held_by')
            ->where('scheduled_at', '>=', now())
            ->where('scheduled_at', '<=', $pause->ends_on->copy()->endOfDay());
    }
}
