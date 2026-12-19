<?php

namespace App\Models;

use App\Services\BackendMapping;
use Database\Factories\AreaPauseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A few days when businesses in an area hold cheerful posts (sent by dikho-backend as `signals.pause`).
 * Title and guidance are {en, hi, mr}.
 */
#[Fillable(['key', 'regions', 'starts_on', 'ends_on', 'sensitivity', 'title', 'guidance', 'lifted_at'])]
class AreaPause extends Model
{
    /** @use HasFactory<AreaPauseFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'regions' => 'array',
            'title' => 'array',
            'guidance' => 'array',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'lifted_at' => 'datetime',
        ];
    }

    /**
     * Pauses not lifted whose last day is today or later.
     *
     * @param  Builder<AreaPause>  $query
     */
    public function scopeActive(Builder $query, ?Carbon $day = null): void
    {
        $query->whereNull('lifted_at')->where('ends_on', '>=', ($day ?? today())->toDateString());
    }

    /**
     * Whether the business is in one of the pause's places ("india" covers everyone).
     */
    public function covers(Shop $shop): bool
    {
        $regions = array_map(fn ($r): string => mb_strtolower(trim((string) $r)), (array) $this->regions);
        $places = array_filter(['india', BackendMapping::REGION, mb_strtolower(trim((string) $shop->city))]);

        return array_intersect($regions, $places) !== [];
    }

    public function text(string $field, ?string $locale = null): string
    {
        $value = (array) ($this->{$field} ?? []);

        return (string) ($value[$locale ?? app()->getLocale()] ?? $value['en'] ?? '');
    }
}
