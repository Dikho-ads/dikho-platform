<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ContentItemResource;
use App\Http\Resources\OccasionResource;
use App\Models\Occasion;
use App\Services\Metrics;
use App\Services\StarterContent;
use App\Services\WalletService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, Metrics $metrics, StarterContent $starter): JsonResponse
    {
        $shop = $this->shop($request);
        $user = $request->user();
        $today = CarbonImmutable::today();
        $weekFrom = $today->subDays(6);
        $now = $metrics->totals($shop, $weekFrom, $today);
        $before = $metrics->totals($shop, $weekFrom->subDays(7), $weekFrom->subDay());

        $ready = $shop->contentItems()
            ->where('status', 'ready')
            ->whereBetween('scheduled_at', [$today->startOfDay(), $today->endOfDay()])
            ->orderBy('scheduled_at')
            ->limit(6)
            ->get();
        $postedToday = $shop->contentItems()->where('status', 'posted')->whereBetween('posted_at', [$today->startOfDay(), $today->endOfDay()])->count();

        $batch = $shop->contentItems()
            ->where('status', 'draft')
            ->whereBetween('scheduled_at', [$today->addDay()->startOfDay(), $today->addDays(7)->endOfDay()])
            ->orderBy('scheduled_at')
            ->get();

        $nextMonth = $today->addMonthNoOverflow()->startOfMonth();
        $plan = $shop->plans()->whereDate('month', $nextMonth)->latest('version')->withCount('items')->first();
        $lapsed = $shop->customers()->where('stage', 'lapsed')->where('whatsapp_consent', true)->count();
        $productsWithoutPhoto = max(0, 2 - $shop->products()->whereNotNull('photo_slot')->count());

        $needs = [];
        if ($plan && in_array($plan->status, ['draft', 'review'], true)) {
            $needs[] = ['kind' => 'plan', 'title' => __(':month plan', ['month' => $nextMonth->translatedFormat('F')]), 'detail' => __(':items items · :credits credits', ['items' => $plan->items_count, 'credits' => $plan->credits_budget]), 'badge' => __('by :date', ['date' => $today->endOfMonth()->translatedFormat('j M')]), 'link' => '/app/studio/plan/result?id='.$plan->id];
        } elseif (! $plan) {
            $needs[] = ['kind' => 'plan', 'title' => __('Plan :month', ['month' => $nextMonth->translatedFormat('F')]), 'detail' => __('Tell us the goal; we draft the month'), 'badge' => __('by :date', ['date' => $today->endOfMonth()->translatedFormat('j M')]), 'link' => '/app/studio/plan'];
        }
        if ($batch->isNotEmpty()) {
            $needs[] = ['kind' => 'batch', 'title' => __('This week’s batch'), 'detail' => $this->describeBatch($batch), 'badge' => null, 'link' => null, 'credits' => (int) $batch->sum('credits'), 'items' => ContentItemResource::collection($batch)];
        }
        if ($lapsed > 0) {
            $needs[] = ['kind' => 'winback', 'title' => trans_choice(':count regular stopped coming|:count regulars stopped coming', $lapsed), 'detail' => __('Personal offer to each · ≈ ₹:amount', ['amount' => number_format($lapsed * WalletService::WHATSAPP_PAISE / 100)]), 'badge' => null, 'link' => '/app/customers?stage=lapsed'];
        }
        if ($productsWithoutPhoto > 0) {
            $needs[] = ['kind' => 'photos', 'title' => trans_choice('Add :count product photo|Add :count product photos', $productsWithoutPhoto), 'detail' => __('Real photos make reels and ads possible'), 'badge' => null, 'link' => '/app/settings'];
        }

        $occasions = $starter->relevantOccasions($shop, $today, $today->addDays(75))->take(5);
        $planned = $shop->contentItems()->whereIn('occasion_id', $occasions->pluck('id'))->selectRaw('occasion_id, count(*) as n')->groupBy('occasion_id')->pluck('n', 'occasion_id');

        return response()->json([
            'greeting' => [
                'name' => $user->firstName(),
                'date' => $today->toDateString(),
                'city' => $shop->city,
                'summary' => $this->summary($ready->count(), count($needs), $plan?->status, $nextMonth),
            ],
            'kpis' => collect(['views', 'chats', 'calls', 'qr_scans'])->map(fn (string $k): array => [
                'key' => $k,
                'value' => $now[$k],
                'previous' => $before[$k],
                'change' => $metrics->change($now[$k], $before[$k]),
            ])->values(),
            'ready' => ContentItemResource::collection($ready),
            'posted_today' => $postedToday,
            'chats_per_day' => $metrics->perDay($shop, $weekFrom, $today),
            'insights' => $metrics->insights($shop, $today->subDays(27), $today),
            'needs_you' => $needs,
            'coming_up' => OccasionResource::collection($occasions->each(fn (Occasion $o) => $o->setAttribute('planned_items', (int) ($planned[$o->id] ?? 0)))->values()),
        ]);
    }

    private function describeBatch($batch): string
    {
        $counts = $batch->countBy(fn ($i) => in_array($i->type, ['reel'], true) ? 'reel' : (in_array($i->type, ['whatsapp', 'sms'], true) ? 'message' : 'post'));

        return collect([
            'reel' => ':count reel|:count reels',
            'post' => ':count post|:count posts',
            'message' => ':count WhatsApp offer|:count WhatsApp offers',
        ])
            ->filter(fn ($label, $k) => isset($counts[$k]))
            ->map(fn ($label, $k) => trans_choice($label, $counts[$k]))
            ->implode(', ');
    }

    private function summary(int $ready, int $needs, ?string $planStatus, CarbonImmutable $nextMonth): string
    {
        $month = $nextMonth->translatedFormat('F');
        $parts = [];
        $parts[] = $ready === 0 ? __('No posts are waiting today') : trans_choice('One post is ready|:count posts are ready', $ready);
        if ($needs > 0) {
            $parts[] = trans_choice('one thing needs a look|:count things need a look', $needs);
        }
        $parts[] = match ($planStatus) {
            null => __(':month is not planned yet', ['month' => $month]),
            'approved' => __('the :month plan is approved', ['month' => $month]),
            default => __('the :month plan is drafted', ['month' => $month]),
        };
        $last = array_pop($parts);

        return $parts === []
            ? __(':sentence.', ['sentence' => $last])
            : __(':first, and :last.', ['first' => implode(', ', $parts), 'last' => $last]);
    }
}
