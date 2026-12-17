<?php

namespace App\Services;

use App\Models\Occasion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Copies dikho-backend's approved events into `occasions`. Events are matched by slug; local
 * occasions the backend does not send are kept (content may point at them), and weights the
 * backend leaves empty keep their current value.
 */
class OccasionSync
{
    public const KINDS = ['festival', 'local', 'season', 'national', 'moment'];

    public function __construct(private DikhoBackend $backend) {}

    public function sync(?CarbonImmutable $from = null, ?CarbonImmutable $to = null): int
    {
        $today = CarbonImmutable::today();

        return $this->upsert($this->backend->events($from ?? $today->subDays(7), $to ?? $today->addDays(150)));
    }

    /**
     * @param  list<array<string, mixed>>  $events
     */
    public function upsert(array $events): int
    {
        $count = 0;

        DB::transaction(function () use ($events, &$count): void {
            foreach ($events as $event) {
                if ($this->upsertOne($event)) {
                    $count++;
                }
            }
        });

        return $count;
    }

    /**
     * @param  array<string, mixed>  $event
     */
    public function upsertOne(array $event): ?Occasion
    {
        $slug = str((string) ($event['slug'] ?? ''))->slug()->limit(120, '')->toString();
        try {
            $starts = CarbonImmutable::parse((string) ($event['startsOn'] ?? ''));
            $ends = filled($event['endsOn'] ?? null) ? CarbonImmutable::parse((string) $event['endsOn']) : $starts;
        } catch (Throwable) {
            return null;
        }
        if ($slug === '' || blank($event['startsOn'] ?? null) || blank($event['name'] ?? null)) {
            return null;
        }

        $values = [
            'name' => mb_substr((string) $event['name'], 0, 255),
            'name_hi' => filled($event['nameHi'] ?? null) ? mb_substr((string) $event['nameHi'], 0, 255) : null,
            'name_mr' => filled($event['nameMr'] ?? null) ? mb_substr((string) $event['nameMr'], 0, 255) : null,
            'kind' => in_array($event['kind'] ?? null, self::KINDS, true) ? $event['kind'] : 'moment',
            'region' => mb_substr((string) ($event['region'] ?? '') ?: 'india', 0, 30),
            'starts_on' => $starts->toDateString(),
            'ends_on' => ($ends->lt($starts) ? $starts : $ends)->toDateString(),
            'rule' => filled($event['rule'] ?? null) ? mb_substr((string) $event['rule'], 0, 255) : null,
        ];

        $weights = BackendMapping::categoryWeights(is_array($event['weights'] ?? null) ? $event['weights'] : []);
        if ($weights) {
            $values['weights'] = $weights;
        }

        $occasion = Occasion::query()->firstOrNew(['slug' => $slug]);
        $occasion->fill($values);
        $occasion->weights ??= [];
        $occasion->photo_slot = filled($event['photoSlot'] ?? null) ? (string) $event['photoSlot'] : ($occasion->photo_slot ?? "occasion-{$slug}");
        $occasion->save();

        return $occasion;
    }
}
