<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Models\Shop;
use App\Services\AccountSummary;
use App\Services\LeadService;
use App\Services\WalletService;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * The shop's one contact list: leads (people who asked) and customers (people who bought).
 */
class CustomerController extends Controller
{
    /** The words stored with consent when the owner confirms people on an imported list agreed. */
    public const IMPORT_CONSENT_TEXT = 'The owner confirmed this person agreed to get WhatsApp messages from the shop (added from a list).';

    /** The words stored when the owner records consent given in person. */
    public const IN_SHOP_CONSENT_TEXT = 'The person agreed in person to get WhatsApp messages from the shop (recorded by the owner).';

    public function __construct(private LeadService $leads) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'stage' => ['nullable', Rule::in(['new', 'regular', 'at_risk', 'lapsed'])],
            'status' => ['nullable', Rule::in(Customer::STATUSES)],
            'source' => ['nullable', Rule::in(LeadService::SOURCES)],
            'follow_up' => ['nullable', Rule::in(['today', 'overdue'])],
            'birthday' => ['nullable', Rule::in(['today', 'week', 'month'])],
            'q' => ['nullable', 'string', 'max:60'],
            'consent' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);
        $shop = $this->shop($request);
        $today = CarbonImmutable::today();

        $query = $shop->customers()
            ->with('latestEnquiry')
            ->when($data['stage'] ?? null, fn ($q, $s) => $q->where('stage', $s))
            ->when($data['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($data['source'] ?? null, fn ($q, $s) => $q->where('source', $s))
            ->when(isset($data['consent']), fn ($q) => $q->where('whatsapp_consent', (bool) $data['consent']))
            ->when($data['follow_up'] ?? null, fn ($q, $when) => $this->followUps($q, $when, $today))
            ->when($data['birthday'] ?? null, fn ($q, $when) => $q->whereIn('id', $this->birthdayIds($shop, $when, $today)))
            ->when($data['q'] ?? null, function ($q, $term) {
                $like = '%'.mb_strtolower($term).'%';
                $digits = preg_replace('/\D/', '', $term);
                $q->where(fn ($w) => $w->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(interest) LIKE ?', [$like])
                    ->when(strlen($digits) >= 3, fn ($p) => $p->orWhere('phone', 'like', '%'.$digits.'%')));
            });

        if (isset($data['follow_up'])) {
            $query->orderBy('follow_up_on')->orderBy('name');
        } elseif (isset($data['status']) || isset($data['source'])) {
            $query->orderByDesc('created_at')->orderByDesc('id');
        } elseif (isset($data['birthday'])) {
            $query->orderBy('name');
        } else {
            $query->orderByRaw("CASE stage WHEN 'at_risk' THEN 0 WHEN 'lapsed' THEN 1 WHEN 'new' THEN 2 ELSE 3 END")
                ->orderByDesc('last_visit_on')
                ->orderByDesc('id');
        }

        $page = $query->paginate($data['per_page'] ?? 25);
        collect($page->items())->each->setRelation('shop', $shop);

        return response()->json([
            'data' => CustomerResource::collection($page->items()),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(), 'per_page' => $page->perPage()],
            'summary' => $this->summary($shop, $today),
        ]);
    }

    public function show(Request $request, int $id): CustomerResource
    {
        return $this->resource($this->shop($request), $this->shop($request)->customers()->findOrFail($id));
    }

    public function store(Request $request): CustomerResource
    {
        $shop = $this->shop($request);
        $this->normalisePhoneInput($request);
        $data = $request->validate($this->rules(true) + [
            'phone' => ['required', 'digits:10', 'regex:/^[6-9]/', Rule::unique('customers')->where('shop_id', $shop->id)],
        ], ['phone.unique' => __('This number is already in your customers.')]);

        // Someone added at the counter bought something; a lead the owner notes down has not yet.
        $status = $data['status'] ?? 'won';
        $bought = $status === 'won';
        $consent = ! empty($data['whatsapp_consent']);

        $customer = $shop->customers()->create($data + [
            'status' => $status,
            'stage' => 'new',
            'visits' => $bought ? 1 : 0,
            'first_visit_on' => $bought ? now()->toDateString() : null,
            'last_visit_on' => $bought ? now()->toDateString() : null,
            'consent_at' => $consent ? now() : null,
            'consent_source' => $consent ? 'in_shop' : null,
            'consent_text' => $consent ? self::IN_SHOP_CONSENT_TEXT : null,
            'source' => $data['source'] ?? 'walk_in',
        ]);

        return $this->resource($shop, $customer);
    }

    public function update(Request $request, int $id): CustomerResource
    {
        $shop = $this->shop($request);
        $customer = $shop->customers()->findOrFail($id);
        $data = $request->validate($this->rules(false));

        if (array_key_exists('whatsapp_consent', $data)) {
            $wants = (bool) $data['whatsapp_consent'];
            unset($data['whatsapp_consent']);
            if ($wants && ! $customer->whatsapp_consent) {
                $this->leads->recordConsent($customer, 'in_shop', self::IN_SHOP_CONSENT_TEXT);
            } elseif (! $wants && $customer->whatsapp_consent) {
                $this->leads->recordOptOut($customer);
            }
        }

        if (isset($data['status']) && $data['status'] !== $customer->status) {
            if ($data['status'] === 'contacted') {
                $data['last_contacted_at'] = now();
            }
            if ($data['status'] === 'won') {
                if ($customer->stage === 'new') {
                    $data['stage'] = $data['stage'] ?? 'regular';
                }
                if ((int) $customer->visits === 0) {
                    $data['visits'] = 1;
                    $data['first_visit_on'] = $customer->first_visit_on ?? now()->toDateString();
                    $data['last_visit_on'] = now()->toDateString();
                }
            }
            if (in_array($data['status'], ['won', 'lost'], true) && ! array_key_exists('follow_up_on', $data)) {
                $data['follow_up_on'] = null;
            }
        }
        $customer->update($data);

        return $this->resource($shop, $customer->refresh());
    }

    /**
     * The owner just called or messaged this person.
     */
    public function contacted(Request $request, int $id): CustomerResource
    {
        $shop = $this->shop($request);
        $customer = $shop->customers()->findOrFail($id);
        $request->validate(['via' => ['nullable', Rule::in(['call', 'whatsapp'])]]);

        $this->leads->markContacted($customer);

        return $this->resource($shop, $customer);
    }

    /**
     * Adds a pasted list of names and numbers. Bad numbers are skipped; a number already in the list
     * only fills what is missing. Consent is recorded only when the owner confirms these people agreed.
     * With `preview` true nothing is saved: the counts say what a real import would do.
     */
    public function import(Request $request): JsonResponse
    {
        $shop = $this->shop($request);
        $data = $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:1000'],
            'rows.*.name' => ['nullable', 'string', 'max:80'],
            'rows.*.phone' => ['nullable'],
            'rows.*.birthday' => ['nullable'],
            'rows.*.tags' => ['nullable'],
            'consent' => ['required', 'boolean'],
            'status' => ['nullable', Rule::in(Customer::STATUSES)],
            'preview' => ['nullable', 'boolean'],
        ]);
        $preview = (bool) ($data['preview'] ?? false);
        $status = $data['status'] ?? 'won';
        $consent = (bool) $data['consent'];
        $counts = ['created' => 0, 'updated' => 0, 'skipped' => 0];

        $rows = collect($data['rows'])->map(fn (array $row): array => [
            'name' => trim((string) ($row['name'] ?? '')),
            'phone' => LeadService::normalisePhone(is_scalar($row['phone'] ?? null) ? (string) $row['phone'] : null),
            'birthday' => $this->parseBirthday($row['birthday'] ?? null),
            'tags' => $this->parseTags($row['tags'] ?? null),
        ]);
        $counts['skipped'] += $rows->whereNull('phone')->count();
        $rows = $rows->whereNotNull('phone');
        $counts['skipped'] += $rows->count() - $rows->unique('phone')->count();
        $rows = $rows->unique('phone')->values();

        DB::beginTransaction();
        try {
            $existing = $shop->customers()->whereIn('phone', $rows->pluck('phone'))->get()->keyBy('phone');

            foreach ($rows as $row) {
                $customer = $existing->get($row['phone']);
                if ($customer === null) {
                    $customer = $shop->customers()->create([
                        'name' => $row['name'] !== '' ? mb_substr($row['name'], 0, 80) : __('Customer :digits', ['digits' => substr($row['phone'], -4)]),
                        'phone' => $row['phone'],
                        'birthday' => $row['birthday'],
                        'tags' => $row['tags'] ?: null,
                        'status' => $status,
                        'stage' => $status === 'won' ? 'regular' : 'new',
                        'visits' => 0,
                        'source' => 'imported',
                        'whatsapp_consent' => false,
                    ]);
                    $counts['created']++;
                } else {
                    $changes = array_filter([
                        'name' => blank($customer->name) && $row['name'] !== '' ? $row['name'] : null,
                        'birthday' => $customer->birthday === null ? $row['birthday'] : null,
                        'tags' => empty($customer->tags) && $row['tags'] ? $row['tags'] : null,
                    ], fn ($value) => $value !== null);
                    $customer->fill($changes)->save();
                    $counts[$changes !== [] || ($consent && ! $customer->whatsapp_consent && $customer->opted_out_at === null) ? 'updated' : 'skipped']++;
                }

                // Someone who opted out stays out, whatever the list says.
                if ($consent && ! $customer->whatsapp_consent && $customer->opted_out_at === null) {
                    $this->leads->recordConsent($customer, 'imported', self::IMPORT_CONSENT_TEXT);
                }
            }
        } catch (Throwable $e) {
            DB::rollBack();

            throw $e;
        }
        if ($preview) {
            DB::rollBack();
        } else {
            DB::commit();
        }

        return response()->json($counts + ['preview' => $preview]);
    }

    /**
     * Sends a personal WhatsApp offer to each chosen customer who gave consent. Paid from the
     * wallet at Meta's rate; customers without consent are skipped and reported back.
     */
    public function winBack(Request $request, WalletService $wallet, AccountSummary $summary): JsonResponse
    {
        $shop = $this->shop($request);
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer'],
            'offer' => ['nullable', 'string', 'max:160'],
        ]);

        $customers = $shop->customers()->whereIn('id', $data['ids'])->get();
        $reachable = $customers->where('whatsapp_consent', true);
        abort_if($reachable->isEmpty(), 422, __('None of these customers agreed to WhatsApp messages.'));

        $message = DB::transaction(function () use ($shop, $reachable, $wallet, $data) {
            $cost = $wallet->costPaise('whatsapp', $reachable->count());
            $message = $shop->messages()->create([
                'channel' => 'whatsapp',
                'name' => 'Win-back · '.$reachable->count().' customers',
                'template' => 'win_back',
                'language' => $shop->languages[0] ?? 'en',
                'body' => 'Namaste {name}! Aapko {shop} mein miss kiya. '.($data['offer'] ?? 'Is hafte aapke liye ek khaas offer hai.').' Reply karein ya dukaan aayein.',
                'audience' => ['customer_ids' => $reachable->pluck('id')->values()],
                'status' => 'sending',
                'scheduled_at' => now(),
                'recipients' => $reachable->count(),
                'cost_paise' => $cost,
            ]);
            $wallet->charge($shop, $cost, 'whatsapp', $message->name, $message);

            return $message;
        });

        return response()->json([
            'message_id' => $message->id,
            'sent_to' => $reachable->count(),
            'skipped_no_consent' => $customers->count() - $reachable->count(),
            'cost_paise' => $message->cost_paise,
            'account' => $summary->for($request->user()),
        ]);
    }

    /**
     * People to call back: "today" is everything due today or earlier, "overdue" only the missed ones.
     *
     * @param  Builder<Customer>|HasMany<Customer, Shop>  $query
     */
    public static function followUps(Builder|HasMany $query, string $when, CarbonImmutable $today): Builder|HasMany
    {
        return $query->whereNotNull('follow_up_on')
            ->whereIn('status', LeadService::OPEN_STATUSES)
            ->when(
                $when === 'overdue',
                fn ($q) => $q->whereDate('follow_up_on', '<', $today->toDateString()),
                fn ($q) => $q->whereDate('follow_up_on', '<=', $today->toDateString()),
            );
    }

    /**
     * Ids of the shop's contacts whose birthday falls today, in the next 7 days, or this month.
     * Worked out in PHP so it reads the same on every database.
     *
     * @return Collection<int, int>
     */
    public static function birthdayIds(Shop $shop, string $when, CarbonImmutable $today): Collection
    {
        $days = collect(range(0, $when === 'week' ? 6 : 0))->map(fn (int $d): string => $today->addDays($d)->format('m-d'));

        return $shop->customers()->whereNotNull('birthday')->get(['id', 'birthday'])
            ->filter(fn (Customer $c): bool => $when === 'month'
                ? $c->birthday->month === $today->month
                : $days->contains($c->birthday->format('m-d')))
            ->pluck('id')
            ->values();
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Shop $shop, CarbonImmutable $today): array
    {
        $stages = $shop->customers()->selectRaw('stage, count(*) as n')->groupBy('stage')->pluck('n', 'stage');
        $statuses = $shop->customers()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return [
            'total' => (int) $stages->sum(),
            'new' => (int) ($stages['new'] ?? 0),
            'regular' => (int) ($stages['regular'] ?? 0),
            'at_risk' => (int) ($stages['at_risk'] ?? 0),
            'lapsed' => (int) ($stages['lapsed'] ?? 0),
            'whatsapp_consent' => $shop->customers()->where('whatsapp_consent', true)->count(),
            'birthdays_this_month' => self::birthdayIds($shop, 'month', $today)->count(),
            'statuses' => collect(Customer::STATUSES)->mapWithKeys(fn (string $s): array => [$s => (int) ($statuses[$s] ?? 0)])->all(),
            'enquiries_new' => $shop->enquiries()->where('status', 'new')->count(),
            'follow_ups_today' => self::followUps($shop->customers(), 'today', $today)->count(),
            'birthdays_today' => self::birthdayIds($shop, 'today', $today)->count(),
        ];
    }

    private function resource(Shop $shop, Customer $customer): CustomerResource
    {
        $customer->setRelation('shop', $shop);
        $customer->loadMissing('latestEnquiry');

        return new CustomerResource($customer);
    }

    private function normalisePhoneInput(Request $request): void
    {
        if (is_string($request->input('phone'))) {
            $request->merge(['phone' => LeadService::normalisePhone($request->input('phone')) ?? $request->input('phone')]);
        }
    }

    private function parseBirthday(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, trim($value));
            } catch (InvalidFormatException) {
                continue;
            }
            if ($date->format($format) === trim($value) && $date->isPast() && $date->year > 1920) {
                return $date->toDateString();
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function parseTags(mixed $value): array
    {
        $tags = is_array($value) ? $value : (is_string($value) ? explode(',', $value) : []);

        return collect($tags)
            ->filter(fn ($t) => is_string($t))
            ->map(fn (string $t): string => mb_substr(trim($t), 0, 30))
            ->filter()
            ->unique()
            ->take(10)
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(bool $creating): array
    {
        return [
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:80'],
            'area' => ['sometimes', 'nullable', 'string', 'max:80'],
            'gender' => ['sometimes', 'nullable', Rule::in(['f', 'm', 'o'])],
            'birthday' => ['sometimes', 'nullable', 'date', 'before:today'],
            'whatsapp_consent' => ['sometimes', 'boolean'],
            'stage' => ['sometimes', Rule::in(['new', 'regular', 'at_risk', 'lapsed'])],
            'status' => ['sometimes', Rule::in(Customer::STATUSES)],
            'interest' => ['sometimes', 'nullable', 'string', 'max:200'],
            'follow_up_on' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'tags' => ['sometimes', 'nullable', 'array', 'max:10'],
            'tags.*' => ['string', 'max:30'],
            'last_purchase' => ['sometimes', 'nullable', 'string', 'max:120'],
            'source' => ['sometimes', 'nullable', Rule::in(LeadService::SOURCES)],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
