<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeedbackResource;
use App\Services\ConsentText;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Ratings and comments customers left on the website or through the feedback QR.
 */
class FeedbackController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'unresolved' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);
        $shop = $this->shop($request);

        $page = $shop->feedback()
            ->with('customer:id,name')
            ->when($data['rating'] ?? null, fn ($q, $r) => $q->where('rating', $r))
            ->when(! empty($data['unresolved']), fn ($q) => $q->where('rating', '<=', 3)->whereNull('resolved_at'))
            ->latest()
            ->orderByDesc('id')
            ->paginate($data['per_page'] ?? 30);

        return response()->json([
            'data' => FeedbackResource::collection($page->items()),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(), 'per_page' => $page->perPage()],
            'summary' => [
                'count' => $shop->feedback()->count(),
                'average' => round((float) $shop->feedback()->avg('rating'), 1),
                'last_30d' => $shop->feedback()->where('created_at', '>=', now()->subDays(30))->count(),
                'unresolved' => $shop->feedback()->where('rating', '<=', 3)->whereNull('resolved_at')->count(),
            ],
        ]);
    }

    public function update(Request $request, int $id): FeedbackResource
    {
        $feedback = $this->shop($request)->feedback()->findOrFail($id);
        $data = $request->validate([
            'show_on_site' => ['sometimes', 'boolean'],
            'reply' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'resolved' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('show_on_site', $data)) {
            $feedback->show_on_site = (bool) $data['show_on_site'];
        }
        if (array_key_exists('reply', $data)) {
            $feedback->reply = filled($data['reply']) ? trim($data['reply']) : null;
        }
        if (array_key_exists('resolved', $data)) {
            $feedback->resolved_at = $data['resolved'] ? ($feedback->resolved_at ?? now()) : null;
        }
        $feedback->save();

        return new FeedbackResource($feedback->load('customer:id,name'));
    }

    /**
     * Where to send customers for feedback, the shop's Google review page, and a printable QR.
     */
    public function links(Request $request): JsonResponse
    {
        $shop = $this->shop($request);
        $path = "/business/{$shop->slug}/feedback";
        $absolute = rtrim(trim(explode(',', (string) config('app.frontend_url'))[0]), '/').$path;

        return response()->json([
            'feedback_url' => $path,
            'google_review_url' => $shop->site['google_review_url'] ?? null,
            'qr_url' => '/qr?data='.rawurlencode($absolute),
            'share_text' => __('Hello! Please tell us how we did at :shop: :url', ['shop' => $shop->name, 'url' => $absolute], ConsentText::language($shop)),
            'whatsapp_share_link' => 'https://wa.me/?text='.rawurlencode(__('Hello! Please tell us how we did at :shop: :url', ['shop' => $shop->name, 'url' => $absolute], ConsentText::language($shop))),
        ]);
    }
}
