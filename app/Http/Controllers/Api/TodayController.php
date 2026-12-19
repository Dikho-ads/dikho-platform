<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Occasion;
use App\Models\Shop;
use App\Services\Metrics;
use App\Services\StarterContent;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The simple Home: what needs the owner today, in order, plus a short look at the week.
 */
class TodayController extends Controller
{
    public function __invoke(Request $request, Metrics $metrics, StarterContent $starter): JsonResponse
    {
        $shop = $this->shop($request);
        $today = CarbonImmutable::today();
        $weekFrom = $today->subDays(6);
        $totals = $metrics->totals($shop, $weekFrom, $today);
        $occasions = $starter->relevantOccasions($shop, $today, $today->addDays(120));

        $todo = array_values(array_filter([
            $this->enquiries($shop),
            $this->followUps($shop, $today),
            $this->posts($shop, $today),
            $this->birthdays($shop, $today),
            $this->festival($shop, $occasions, $today),
            $this->lowFeedback($shop),
            $this->site($shop),
            $this->plan($shop, $today),
        ]));

        $next = $occasions->first(fn (Occasion $o): bool => $o->starts_on->gte($today));

        return response()->json([
            'greeting_name' => $request->user()->firstName(),
            'date' => $today->toDateString(),
            'todo' => $todo,
            'week' => [
                'enquiries' => $shop->enquiries()->where('created_at', '>=', $weekFrom->startOfDay())->count(),
                'calls' => $totals['calls'],
                'chats' => $totals['chats'],
                'views' => $totals['views'],
                'new_contacts' => $shop->customers()->where('created_at', '>=', $weekFrom->startOfDay())->count(),
            ],
            'site' => [
                'url' => "/business/{$shop->slug}",
                'published' => $shop->isSitePublished(),
                'views_7d' => (int) $shop->dailyMetrics()->where('channel', 'website')->whereDate('date', '>=', $weekFrom->toDateString())->whereDate('date', '<=', $today->toDateString())->sum('views'),
            ],
            'next_occasion' => $next ? [
                'name' => $this->occasionName($next),
                'date' => $next->starts_on->toDateString(),
                'days' => (int) $today->diffInDays($next->starts_on->startOfDay()),
            ] : null,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function enquiries(Shop $shop): ?array
    {
        $new = $shop->enquiries()->where('status', 'new')->latest()->get(['id', 'name', 'message', 'created_at']);
        if ($new->isEmpty()) {
            return null;
        }
        $latest = $new->first();

        return $this->todo('enquiries_new', $new->count(),
            trans_choice(':count new enquiry to answer|:count new enquiries to answer', $new->count()),
            $latest->message
                ? __(':name asked: “:message”', ['name' => $latest->name, 'message' => str($latest->message)->limit(70)])
                : $this->names($new->pluck('name')),
            __('Answer now'), '/app/customers?tab=enquiries', 'urgent');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function followUps(Shop $shop, CarbonImmutable $today): ?array
    {
        $due = CustomerController::followUps($shop->customers(), 'today', $today)->orderBy('follow_up_on')->get(['id', 'name', 'follow_up_on']);
        if ($due->isEmpty()) {
            return null;
        }
        $overdue = $due->filter(fn (Customer $c): bool => $c->follow_up_on->lt($today))->count();

        return $this->todo('follow_ups', $due->count(),
            trans_choice(':count person to call back today|:count people to call back today', $due->count()),
            $overdue > 0
                ? trans_choice(':names · :count was due earlier|:names · :count were due earlier', $overdue, ['names' => $this->names($due->pluck('name'))])
                : $this->names($due->pluck('name')),
            __('See who to call'), '/app/customers?filter=follow_up', $overdue > 0 ? 'urgent' : 'normal');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function posts(Shop $shop, CarbonImmutable $today): ?array
    {
        $day = [$today->startOfDay(), $today->endOfDay()];
        $ready = $shop->contentItems()->where('status', 'ready')->notHeld()->whereBetween('scheduled_at', $day)->orderBy('scheduled_at')->get(['id', 'title', 'hook']);
        $posted = $shop->contentItems()->where('status', 'posted')->whereBetween('posted_at', $day)->count();

        if ($ready->isEmpty()) {
            return $posted > 0
                ? $this->todo('posts_ready', 0, trans_choice('You shared :count post today|You shared :count posts today', $posted), __('Nice work. Tomorrow’s posts will be ready in the morning.'), __('See posts'), '/app/posts', 'done')
                : null;
        }

        return $this->todo('posts_ready', $ready->count(),
            trans_choice(':count post ready to share today|:count posts ready to share today', $ready->count()),
            (string) str($ready->first()->hook ?: $ready->first()->title)->limit(80),
            __('Share now'), '/app/posts', 'normal');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function birthdays(Shop $shop, CarbonImmutable $today): ?array
    {
        $ids = CustomerController::birthdayIds($shop, 'today', $today);
        if ($ids->isEmpty()) {
            return null;
        }

        return $this->todo('birthdays', $ids->count(),
            trans_choice(':count customer has a birthday today|:count customers have a birthday today', $ids->count()),
            $this->names($shop->customers()->whereIn('id', $ids)->orderBy('name')->pluck('name')),
            __('Send wishes'), '/app/customers?filter=birthday', 'normal');
    }

    /**
     * An occasion within 10 days that has no approved post yet.
     *
     * @param  Collection<int, Occasion>  $occasions
     * @return array<string, mixed>|null
     */
    private function festival(Shop $shop, Collection $occasions, CarbonImmutable $today): ?array
    {
        $soon = $occasions->filter(fn (Occasion $o): bool => $o->starts_on->gte($today) && $o->starts_on->lte($today->addDays(10)));
        if ($soon->isEmpty()) {
            return null;
        }
        $covered = $shop->contentItems()->whereIn('occasion_id', $soon->pluck('id'))->whereIn('status', ['approved', 'scheduled', 'posted'])->pluck('occasion_id')->unique();
        $occasion = $soon->first(fn (Occasion $o): bool => ! $covered->contains($o->id));
        if ($occasion === null) {
            return null;
        }
        $days = (int) $today->diffInDays($occasion->starts_on->startOfDay());
        $name = $this->occasionName($occasion);

        return $this->todo('festival', 1,
            match ($days) {
                0 => __(':name is today', ['name' => $name]),
                1 => __(':name is tomorrow', ['name' => $name]),
                default => __(':name in :days days', ['name' => $name, 'days' => $days]),
            },
            __('No post is approved for it yet. A festival post brings people in.'),
            __('Plan a post'), '/app/occasions', $days <= 3 ? 'urgent' : 'normal');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lowFeedback(Shop $shop): ?array
    {
        $open = $shop->feedback()->where('rating', '<=', 3)->whereNull('resolved_at')->latest()->get(['id', 'name', 'rating', 'comment']);
        if ($open->isEmpty()) {
            return null;
        }
        $latest = $open->first();

        return $this->todo('feedback_low', $open->count(),
            trans_choice(':count unhappy customer is waiting for a reply|:count unhappy customers are waiting for a reply', $open->count()),
            $latest->comment
                ? __(':rating★ — “:comment”', ['rating' => $latest->rating, 'comment' => str($latest->comment)->limit(70)])
                : __(':rating★ without a comment', ['rating' => $latest->rating]),
            __('Read and reply'), '/app/reviews', 'urgent');
    }

    /**
     * The website is missing photos, products or the "about" text.
     *
     * @return array<string, mixed>|null
     */
    private function site(Shop $shop): ?array
    {
        $missing = array_keys(array_filter([
            'photos' => ! $shop->media()->whereIn('kind', ['cover', 'photo'])->exists(),
            'products' => ! $shop->products()->exists(),
            'about' => blank($shop->site['about'] ?? null),
        ]));
        if ($missing === []) {
            return null;
        }
        $labels = ['photos' => __('shop photos'), 'products' => __('products'), 'about' => __('a few lines about the shop')];

        return $this->todo('site_incomplete', count($missing),
            __('Finish your website'),
            __('Add :things so people trust it.', ['things' => $this->joinList(array_map(fn (string $k): string => $labels[$k], $missing))]),
            __('Complete website'), '/app/website', 'normal');
    }

    /**
     * After the 20th, next month should have an approved plan.
     *
     * @return array<string, mixed>|null
     */
    private function plan(Shop $shop, CarbonImmutable $today): ?array
    {
        if ($today->day < 20) {
            return null;
        }
        $nextMonth = $today->addMonthNoOverflow()->startOfMonth();
        $plan = $shop->plans()->whereDate('month', $nextMonth->toDateString())->latest('version')->first();
        if ($plan?->status === 'approved') {
            return null;
        }
        $month = $nextMonth->translatedFormat('F');

        return $plan
            ? $this->todo('plan_month', 1, __('Approve the :month plan', ['month' => $month]), __('It is drafted and waiting for your yes.'), __('Review plan'), '/app/studio/plan/result?id='.$plan->id, 'normal')
            : $this->todo('plan_month', 1, __('Plan :month', ['month' => $month]), __('Tell us the goal; we draft the month'), __('Plan the month'), '/app/studio/plan', 'normal');
    }

    /**
     * @return array{key: string, kind: string, title: string, detail: string, count: int, action: array{label: string, to: string}, tone: string}
     */
    private function todo(string $kind, int $count, string $title, string $detail, string $label, string $to, string $tone): array
    {
        return ['key' => $kind, 'kind' => $kind, 'title' => $title, 'detail' => $detail, 'count' => $count, 'action' => ['label' => $label, 'to' => $to], 'tone' => $tone];
    }

    /**
     * "Priya, Amol and 3 more".
     *
     * @param  Collection<int, string|null>  $names
     */
    private function names(Collection $names): string
    {
        $names = $names->filter()->map(fn (string $n): string => explode(' ', trim($n))[0])->values();
        $shown = $names->take(2)->all();
        $more = $names->count() - count($shown);

        return $more > 0
            ? trans_choice(':names and :count more|:names and :count more', $more, ['names' => implode(', ', $shown)])
            : $this->joinList($shown);
    }

    /**
     * @param  list<string>  $items
     */
    private function joinList(array $items): string
    {
        if (count($items) <= 1) {
            return $items[0] ?? '';
        }
        $last = array_pop($items);

        return __(':first and :last', ['first' => implode(', ', $items), 'last' => $last]);
    }

    private function occasionName(Occasion $occasion): string
    {
        return match (app()->getLocale()) {
            'hi' => $occasion->name_hi ?: $occasion->name,
            'mr' => $occasion->name_mr ?: $occasion->name,
            default => $occasion->name,
        };
    }
}
