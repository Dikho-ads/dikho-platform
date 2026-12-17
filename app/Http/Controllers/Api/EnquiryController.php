<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EnquiryResource;
use App\Models\Enquiry;
use App\Services\LeadService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The owner's enquiry inbox: everyone who asked something through the website, an offer page or a QR.
 */
class EnquiryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(Enquiry::STATUSES)],
            'source' => ['nullable', Rule::in(Enquiry::SOURCES)],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);
        $shop = $this->shop($request);
        $today = CarbonImmutable::today();

        $page = $shop->enquiries()
            ->with(['product:id,name', 'customer:id,name,status'])
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($data['source'] ?? null, fn ($q, $s) => $q->where('source', $s))
            ->orderByRaw("CASE status WHEN 'new' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($data['per_page'] ?? 25);
        collect($page->items())->each->setRelation('shop', $shop);

        return response()->json([
            'data' => EnquiryResource::collection($page->items()),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(), 'per_page' => $page->perPage()],
            'summary' => [
                'new' => $shop->enquiries()->where('status', 'new')->count(),
                'today' => $shop->enquiries()->where('created_at', '>=', $today->startOfDay())->count(),
                'week' => $shop->enquiries()->where('created_at', '>=', $today->subDays(6)->startOfDay())->count(),
            ],
        ]);
    }

    /**
     * Replied or closed stamps the time; replying also marks a new lead as contacted.
     */
    public function update(Request $request, int $id, LeadService $leads): EnquiryResource
    {
        $shop = $this->shop($request);
        $enquiry = $shop->enquiries()->findOrFail($id);
        $data = $request->validate(['status' => ['required', Rule::in(Enquiry::STATUSES)]]);

        DB::transaction(function () use ($enquiry, $data, $leads): void {
            $enquiry->status = $data['status'];
            $enquiry->handled_at = $data['status'] === 'new' ? null : ($enquiry->handled_at ?? now());
            $enquiry->save();

            if ($data['status'] === 'replied' && $enquiry->customer !== null) {
                $leads->markContacted($enquiry->customer);
            }
        });

        $enquiry->setRelation('shop', $shop);
        $enquiry->load(['product:id,name', 'customer:id,name,status']);

        return new EnquiryResource($enquiry);
    }
}
