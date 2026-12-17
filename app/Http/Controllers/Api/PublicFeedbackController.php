<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LeadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The feedback form on a shop's website or QR card. Every rating gets the Google review link
 * (no review gating); the owner hears about 1–3 star ratings straight away.
 */
class PublicFeedbackController extends Controller
{
    public function store(Request $request, string $slug, LeadService $leads): JsonResponse
    {
        $shop = PublicEnquiryController::publishedShop($slug);
        $googleReviewUrl = $shop->site['google_review_url'] ?? null;

        if (filled($request->input('website'))) {
            return response()->json(['ok' => true, 'google_review_url' => $googleReviewUrl], 201);
        }

        if (is_string($request->input('phone')) && $request->input('phone') !== '') {
            $request->merge(['phone' => LeadService::normalisePhone($request->input('phone')) ?? $request->input('phone')]);
        }
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'name' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'digits:10', 'regex:/^[6-9]/'],
            'source' => ['nullable', Rule::in(['website', 'qr'])],
            'website' => ['nullable', 'max:0'],
        ], [
            'phone.digits' => __('Enter a 10-digit mobile number.'),
            'phone.regex' => __('Enter a 10-digit mobile number.'),
        ]);

        $source = $data['source'] ?? 'website';
        $name = isset($data['name']) ? trim($data['name']) : null;
        $comment = isset($data['comment']) ? trim($data['comment']) : null;

        DB::transaction(function () use ($shop, $data, $source, $name, $comment, $leads): void {
            $customer = empty($data['phone']) ? null : $leads->findOrCreate($shop, $data['phone'], $name, $source);

            $shop->feedback()->create([
                'customer_id' => $customer?->id,
                'name' => $name ?: $customer?->name,
                'phone' => $data['phone'] ?? null,
                'rating' => $data['rating'],
                'comment' => $comment ?: null,
                'source' => $source,
            ]);

            if ($data['rating'] <= 3) {
                $locale = $leads->ownerLocale($shop);
                $leads->notifyOwner(
                    $shop,
                    'feedback',
                    __(':rating-star feedback from :name', ['rating' => $data['rating'], 'name' => $name ?: __('a customer', [], $locale)], $locale),
                    $comment ? Str::limit($comment, 140) : null,
                    '/app/reviews',
                );
            }
        });

        return response()->json(['ok' => true, 'google_review_url' => $googleReviewUrl], 201);
    }
}
