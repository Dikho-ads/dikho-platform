<?php

namespace App\Models;

use Database\Factories\ContentItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['shop_id', 'plan_id', 'campaign_id', 'occasion_id', 'product_id', 'type', 'angle', 'stage', 'language', 'title', 'hook', 'subline', 'caption', 'cta', 'terms', 'ratio', 'theme', 'photo_slot', 'status', 'held_by', 'held_until', 'source', 'scheduled_at', 'posted_at', 'channels', 'credits', 'trust_score', 'trust_checks', 'views', 'chats', 'calls', 'qr_scans', 'design_status', 'design_creative_id', 'design_path', 'design_meta'])]
class ContentItem extends Model
{
    /** @use HasFactory<ContentItemFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'held_until' => 'date',
            'posted_at' => 'datetime',
            'channels' => 'array',
            'trust_checks' => 'array',
            'design_meta' => 'array',
        ];
    }

    /**
     * Held while something sad or serious is happening in the business's area (see AreaPauses).
     */
    public function isHeld(): bool
    {
        return $this->held_by !== null && $this->held_until !== null && $this->held_until->gte(today());
    }

    /**
     * Posts that are not held today.
     *
     * @param  Builder<ContentItem>  $query
     */
    public function scopeNotHeld(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q->whereNull('held_by')->orWhere('held_until', '<', today()->toDateString()));
    }

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return BelongsTo<Campaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /**
     * @return BelongsTo<Occasion, $this>
     */
    public function occasion(): BelongsTo
    {
        return $this->belongsTo(Occasion::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
