<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ShopMember;
use App\Models\ShopRole;
use App\Models\User;
use App\Services\CreditService;
use App\Services\FreePosts;
use App\Services\Playbooks;
use App\Services\ShopSetup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Team, connected channels, the notification feed and the Content Studio overview.
 */
class AccountController extends Controller
{
    public function team(Request $request): JsonResponse
    {
        $members = $this->shop($request)->members()
            ->orderByRaw("CASE role WHEN 'owner' THEN 0 WHEN 'manager' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->get(['id', 'user_id', 'name', 'phone', 'role', 'invited_at', 'joined_at']);

        return response()->json(['data' => $members->map(fn (ShopMember $member): array => $member->only(['id', 'name', 'phone', 'role', 'invited_at', 'joined_at']) + [
            'role_label' => ShopRole::tryFrom($member->role)?->label(),
            'is_you' => $member->user_id === $request->user()->id,
        ])]);
    }

    /**
     * Invites someone by mobile number. If an account already uses that number it joins at once;
     * otherwise it joins when that number signs up or signs in.
     */
    public function invite(Request $request): JsonResponse
    {
        $shop = $this->shop($request);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'digits:10', 'regex:/^[6-9]/', Rule::unique('shop_members', 'phone')->where('shop_id', $shop->id)],
            'role' => ['required', Rule::in([ShopRole::Manager->value, ShopRole::Staff->value])],
        ], ['phone.unique' => __('This number is already in your team.')]);

        $existing = User::query()->where('phone', $data['phone'])->first();
        abort_if($existing?->id === $shop->owner_id, 422, __('This number is already in your team.'));

        $member = $shop->members()->create($data + [
            'invited_at' => now(),
            'user_id' => $existing?->id,
            'joined_at' => $existing ? now() : null,
        ]);

        return response()->json(['data' => $member], 201);
    }

    public function updateMember(Request $request, int $id): JsonResponse
    {
        $member = $this->teamMember($request, $id);
        $data = $request->validate(['role' => ['required', Rule::in([ShopRole::Manager->value, ShopRole::Staff->value])]]);
        $member->update($data);

        return response()->json(['data' => $member]);
    }

    public function removeMember(Request $request, int $id): JsonResponse
    {
        $member = $this->teamMember($request, $id);
        $shop = $this->shop($request);

        if ($member->user_id) {
            User::query()->whereKey($member->user_id)->where('current_shop_id', $shop->id)->update(['current_shop_id' => null]);
        }
        $member->delete();

        return response()->json(null, 204);
    }

    /**
     * A team member other than the owner (the owner's row cannot be changed or removed).
     */
    private function teamMember(Request $request, int $id): ShopMember
    {
        $member = $this->shop($request)->members()->findOrFail($id);
        abort_if($member->role === ShopRole::Owner->value, 422, __('The owner cannot be changed or removed.'));

        return $member;
    }

    public function connections(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->shop($request)->connections()->whereIn('provider', ShopSetup::CONNECTIONS)->orderBy('id')->get(['id', 'provider', 'status', 'account', 'connected_at'])]);
    }

    /**
     * Records the account to link. The provider's own sign-in (Meta, Google) completes it later;
     * until then the row stays pending.
     */
    public function updateConnection(Request $request, string $provider): JsonResponse
    {
        abort_unless(in_array($provider, ShopSetup::CONNECTIONS, true), 404);
        $data = $request->validate(['account' => ['nullable', 'string', 'max:120'], 'disconnect' => ['sometimes', 'boolean']]);
        $connection = $this->shop($request)->connections()->firstOrCreate(['provider' => $provider], ['status' => 'not_linked']);
        $connection->update(! empty($data['disconnect'])
            ? ['status' => 'not_linked', 'account' => null, 'connected_at' => null]
            : ['status' => 'pending', 'account' => $data['account'] ?? $connection->account]);

        return response()->json(['data' => $connection]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $feed = $this->shop($request)->feed()->latest('id')->limit(30)->get();

        return response()->json([
            'data' => $feed->map(fn ($note): array => ['title' => __($note->title), 'body' => __((string) $note->body)] + $note->toArray()),
            'unread' => $feed->whereNull('read_at')->count(),
        ]);
    }

    public function readNotifications(Request $request): JsonResponse
    {
        $this->shop($request)->feed()->whereNull('read_at')->update(['read_at' => now()]);

        return response()->json(['ok' => true]);
    }

    /**
     * How much Dikho knows about the shop (the "business brain"), this month's mix and counts.
     */
    public function studio(Request $request): JsonResponse
    {
        $shop = $this->shop($request)->load('products');
        $monthStart = now()->startOfMonth();
        $monthItems = $shop->contentItems()->whereBetween('scheduled_at', [$monthStart, $monthStart->copy()->endOfMonth()])->whereNot('status', 'skipped')->get(['type', 'status', 'stage', 'credits']);

        $brain = [
            ['key' => 'basics', 'label' => __('Shop basics'), 'done' => filled($shop->name) && filled($shop->category), 'link' => '/app/settings'],
            ['key' => 'location', 'label' => __('Location and landmark'), 'done' => filled($shop->area) && filled($shop->landmark), 'link' => '/app/settings'],
            ['key' => 'contact', 'label' => __('WhatsApp and hours'), 'done' => filled($shop->whatsapp) && filled($shop->opens_at), 'link' => '/app/settings'],
            ['key' => 'products', 'label' => __('Products and prices'), 'done' => $shop->products->count() >= 3, 'link' => '/app/settings'],
            ['key' => 'audience', 'label' => __('Who buys'), 'done' => ! empty($shop->audience), 'link' => '/app/settings'],
            ['key' => 'brand', 'label' => __('Colours and tagline'), 'done' => ! empty($shop->brand), 'link' => '/app/settings'],
            ['key' => 'customers', 'label' => __('Customer list'), 'done' => $shop->customers()->count() >= 20, 'link' => '/app/customers'],
            ['key' => 'results', 'label' => __('A month of results'), 'done' => $shop->dailyMetrics()->count() >= 30, 'link' => '/app/results'],
        ];

        return response()->json([
            'brain' => $brain,
            'brain_percent' => (int) round(count(array_filter($brain, fn (array $b): bool => $b['done'])) / count($brain) * 100),
            'month' => [
                'label' => $monthStart->translatedFormat('F Y'),
                'total' => $monthItems->count(),
                'posted' => $monthItems->where('status', 'posted')->count(),
                'by_type' => $monthItems->countBy('type')->map(fn (int $n, string $type): array => ['type' => $type, 'label' => Playbooks::formatLabel($type), 'count' => $n])->values(),
                'by_stage' => $monthItems->countBy(fn ($i) => $i->stage ?? 'awareness'),
            ],
            'counts' => [
                'auto_waiting' => $shop->contentItems()->where('source', 'auto')->whereIn('status', ['draft', 'ready'])->where('scheduled_at', '>=', now()->startOfDay())->count(),
                'drafts' => $shop->contentItems()->where('status', 'draft')->count(),
                'scheduled' => $shop->contentItems()->where('status', 'scheduled')->count(),
                'messages' => $shop->messages()->count(),
                'workflows_active' => $shop->workflows()->where('active', true)->count(),
                'workflows' => $shop->workflows()->count(),
                'campaigns_live' => $shop->campaigns()->where('status', 'live')->count(),
            ],
            // Only what can be made today (no reels or ads); Free businesses make posts and statuses.
            'formats' => collect(Playbooks::FORMATS)->only(Playbooks::MAKEABLE)->map(fn (array $f, string $k): array => ['type' => $k, 'label' => Playbooks::formatLabel($k)] + $f)->values(),
            'free_formats' => FreePosts::FORMATS,
            'message_credits' => CreditService::MESSAGE_CREDITS,
            'languages' => collect(Playbooks::LANGUAGES)->map(fn (string $label, string $k): array => ['code' => $k, 'label' => $label])->values(),
        ]);
    }
}
