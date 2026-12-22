<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DailyMetric;
use App\Models\Shop;
use App\Services\SiteAddress;
use App\Services\SitePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * A shop's public website data. Open to everyone; unpublished sites answer 404 unless the request
 * carries the owner's signed preview token.
 */
class PublicSiteController extends Controller
{
    public function __construct(private SitePresenter $presenter, private SiteAddress $address) {}

    public function show(Request $request, string $slug): JsonResponse
    {
        $found = $this->address->resolve($slug) ?? abort(404);
        $shop = $found['shop'];
        if ($found['moved']) {
            // An old address: the page sends the visitor to the new one (permanent redirect).
            abort_unless($shop->isSitePublished(), 404);

            return response()->json(['code' => 'moved', 'slug' => $shop->slug, 'url' => "/business/{$shop->slug}"], 404);
        }
        $preview = $this->presenter->isValidPreview($shop, $request->query('preview'));
        abort_unless($preview || $shop->isSitePublished(), 404);

        $lang = $this->queryText($request, 'lang');
        $template = $preview ? $this->queryText($request, 'template') : null;

        if (! $preview && ! $this->isBot($request)) {
            $this->count($shop, ['views' => 1] + ($request->query('src') === 'qr' ? ['qr_scans' => 1] : []));
        }

        return response()->json($this->presenter->publicSite($shop, $lang, $template));
    }

    public function tap(Request $request, string $slug): Response
    {
        $shop = PublicEnquiryController::publishedShop($slug);
        $data = $request->validate(['kind' => ['required', Rule::in(['call', 'whatsapp', 'directions'])]]);

        if (! $this->isBot($request)) {
            $this->count($shop, [match ($data['kind']) {
                'call' => 'calls',
                'whatsapp' => 'chats',
                'directions' => 'directions',
            } => 1]);
        }

        return response()->noContent();
    }

    /**
     * Adds to today's numbers for the shop's website (channel `website` in daily_metrics).
     *
     * @param  array<string, int>  $increments
     */
    private function count(Shop $shop, array $increments): void
    {
        $today = now()->toDateString();
        $row = DailyMetric::query()->where('shop_id', $shop->id)->where('channel', 'website')->whereDate('date', $today)->first()
            ?? DailyMetric::query()->create(['shop_id' => $shop->id, 'date' => $today, 'channel' => 'website']);
        foreach ($increments as $column => $by) {
            DailyMetric::query()->whereKey($row->id)->increment($column, $by);
        }
    }

    /** Link previews and crawlers are not visitors. */
    private function isBot(Request $request): bool
    {
        return (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|telegram|preview|headless|lighthouse/i', (string) $request->userAgent());
    }

    private function queryText(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
