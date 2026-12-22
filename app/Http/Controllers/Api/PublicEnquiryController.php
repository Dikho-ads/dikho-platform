<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Services\ConsentText;
use App\Services\LeadService;
use App\Services\SiteAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The enquiry form on a shop's public website. The visitor becomes a contact (lead) of the shop;
 * WhatsApp consent is recorded only when they ticked the box, with the exact sentence they saw.
 */
class PublicEnquiryController extends Controller
{
    public function store(Request $request, string $slug, LeadService $leads): JsonResponse
    {
        $shop = self::publishedShop($slug);

        // Bots fill every field; a filled honeypot gets the same answer but nothing is stored.
        if (filled($request->input('website'))) {
            return response()->json(['ok' => true], 201);
        }

        if (is_string($request->input('phone'))) {
            $request->merge(['phone' => LeadService::normalisePhone($request->input('phone')) ?? $request->input('phone')]);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'phone' => ['required', 'digits:10', 'regex:/^[6-9]/'],
            'message' => ['nullable', 'string', 'max:1000'],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('shop_id', $shop->id)],
            'source' => ['nullable', Rule::in(['website', 'offer', 'qr'])],
            'consent' => ['nullable', 'boolean'],
            'birthday' => ['nullable', 'date_format:Y-m-d', 'before:today', 'after:1920-01-01'],
            'page' => ['nullable', 'string', 'max:200'],
            'language' => ['nullable', Rule::in(ConsentText::LANGUAGES)],
            'website' => ['nullable', 'max:0'],
        ], [
            'phone.digits' => __('Enter a 10-digit mobile number.'),
            'phone.regex' => __('Enter a 10-digit mobile number.'),
        ]);

        $source = $data['source'] ?? 'website';
        $language = ConsentText::language($shop, $data['language'] ?? app()->getLocale());
        $product = isset($data['product_id']) ? $shop->products()->find($data['product_id']) : null;
        $message = isset($data['message']) ? trim($data['message']) : null;

        DB::transaction(function () use ($shop, $data, $source, $language, $product, $message, $request, $leads): void {
            $customer = $leads->findOrCreate($shop, $data['phone'], $data['name'], $source, [
                'birthday' => $data['birthday'] ?? null,
                'interest' => $product?->name ?? ($message ? Str::limit($message, 120) : null),
            ]);
            if (! empty($data['consent'])) {
                $leads->recordConsent($customer, $source, ConsentText::for($shop, $language));
            }

            $shop->enquiries()->create([
                'customer_id' => $customer->id,
                'product_id' => $product?->id,
                'source' => $source,
                'name' => trim($data['name']),
                'phone' => $data['phone'],
                'message' => $message ?: null,
                'status' => 'new',
                'meta' => array_filter([
                    'page' => $data['page'] ?? null,
                    'language' => $language,
                    'user_agent' => LeadService::shortUserAgent($request->userAgent()),
                ]),
            ]);

            $locale = $leads->ownerLocale($shop);
            $leads->notifyOwner(
                $shop,
                'enquiry',
                __('New enquiry from :name', ['name' => trim($data['name'])], $locale),
                $message ? Str::limit($message, 140) : ($product ? $product->name : null),
                '/app/customers?tab=enquiries',
            );
        });

        return response()->json(['ok' => true], 201);
    }

    /**
     * The shop behind a public website address (old addresses included); 404 when unknown or not published.
     */
    public static function publishedShop(string $slug): Shop
    {
        $shop = app(SiteAddress::class)->resolve($slug)['shop'] ?? null;
        abort_unless($shop instanceof Shop && $shop->isSitePublished(), 404);

        return $shop;
    }
}
