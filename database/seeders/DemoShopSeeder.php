<?php

namespace Database\Seeders;

use App\Http\Controllers\Api\CustomerController;
use App\Models\Customer;
use App\Models\Shop;
use App\Models\User;
use App\Services\ConsentText;
use App\Services\CopyWriter;
use App\Services\CreditService;
use App\Services\PlanBuilder;
use App\Services\Playbooks;
use App\Services\ShopSetup;
use App\Services\StarterContent;
use App\Services\WalletService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Two working demo shops with 90 days of history, a published website, real-looking contacts,
 * enquiries and feedback. Every number on Home, Results and Customers is derived from these rows,
 * so the screens agree with each other. Dates are relative to the day the seeder runs; run
 * `php artisan dikho:reseed-demo` to refresh them. Sign in with the owner email below and the code
 * shown on the sign-in page (local only).
 */
class DemoShopSeeder extends Seeder
{
    public const OWNER_EMAILS = ['ramesh@saimobile.test', 'sunita@kalesweets.test'];

    /**
     * Shop ids to reuse, by owner email. dikho:reseed-demo sets these so signed-in sessions,
     * website links and the dikho-backend mapping keep working after a reseed.
     *
     * @var array<string, int>
     */
    public array $keepShopIds = [];

    private const CHANNEL_SHARE = [
        // channel => [views share, chats share, calls share, qr share]
        'whatsapp_status' => [0.34, 0.30, 0.20, 0.0],
        'instagram' => [0.26, 0.14, 0.05, 0.0],
        'facebook' => [0.10, 0.04, 0.05, 0.0],
        'meta_ad' => [0.20, 0.30, 0.20, 0.0],
        'google' => [0.08, 0.08, 0.35, 0.0],
        'broadcast' => [0.02, 0.14, 0.05, 0.0],
        'walk_in' => [0.0, 0.0, 0.10, 1.0],
    ];

    /** @var array<string, true> */
    private array $usedPhones = [];

    /** @var array<string, true> */
    private array $usedNames = [];

    public function __construct(
        private CreditService $credits,
        private WalletService $wallet,
        private ShopSetup $setup,
        private StarterContent $starter,
        private CopyWriter $writer,
        private PlanBuilder $plans,
    ) {}

    public function run(): void
    {
        mt_srand(2014);
        $this->seedShop(DemoShopData::saiMobile());

        mt_srand(1998);
        $this->seedShop(DemoShopData::kaleSweets());
    }

    /**
     * @param  array<string, mixed>  $c
     */
    private function seedShop(array $c): void
    {
        $user = User::query()->where('email', $c['owner']['email'])->first();
        if ($user !== null && Shop::query()->where('owner_id', $user->id)->exists()) {
            $this->command?->warn("{$c['owner']['email']} already has a shop; skipped. Use dikho:reseed-demo to refresh it.");

            return;
        }

        $this->usedPhones = [];
        $this->usedNames = [];

        DB::transaction(function () use ($c, $user): void {
            $today = CarbonImmutable::today();
            $periodStart = $today->startOfMonth();

            $user ??= new User;
            $user->forceFill($c['owner'] + ['locale' => 'en', 'email_verified_at' => now()])->save();
            $shop = $this->createShop($user, $c);
            $this->usedPhones[$c['owner']['phone']] = true;

            foreach ($c['products'] as $i => $product) {
                $shop->products()->create($product + ['photo_slot' => "{$shop->category}-product-".($i + 1), 'is_hero' => $i === 0, 'sort' => $i]);
            }
            foreach ($c['staff'] as [$name, $phone, $role]) {
                $this->usedPhones[$phone] = true;
                $shop->members()->create(['name' => $name, 'phone' => $phone, 'role' => $role, 'invited_at' => $today->subDays(40), 'joined_at' => $today->subDays(39), 'permissions' => $role === 'manager' ? ['approve', 'post', 'customers'] : ['post']]);
            }

            // History first (posted content, metrics), then setup completion makes the subscription,
            // credit grant, workflows and the next 14 days.
            $this->history($shop, $c, $today);

            $this->travel($periodStart->subMonth()->setTime(9, 0), function () use ($shop): void {
                $this->setup->complete($shop);
            });
            // complete() made 14 days from last month; replace them with the real upcoming two weeks.
            $shop->contentItems()->where('source', 'auto')->whereIn('status', ['draft', 'ready'])->delete();
            $shop->subscription()->update(['period_start' => $periodStart, 'period_end' => $periodStart->addMonth()]);
            $shop->creditTransactions()->delete();
            $package = $shop->package;
            $this->travel($periodStart->setTime(0, 5), fn () => $this->credits->grant($shop, $package->credits, 'plan_grant', "{$package->name} plan · monthly credits"));
            $this->spendHistory($shop, $c['credits_used'], $periodStart, $today);
            $this->walletHistory($shop, $c['wallet'], $today);

            // The website goes live after setup, so its content is set here (over any starter text).
            $shop->forceFill(['site' => $c['site'], 'site_published_at' => $today->subDays($c['site_live_days'])->setTime(11, 20)])->save();
            $this->websiteMetrics($shop, $c, $today);

            $this->contacts($shop, $c, $today);
            $this->feedback($shop, $c, $today);

            $this->starter->generate($shop, 14, $today);
            $shop->workflows()->get()->each(function ($workflow, int $i) use ($c, $today): void {
                $active = in_array($i, $c['workflows_active'], true);
                $sent = $active ? mt_rand(12, 48) : 0;
                $workflow->update(['active' => $active, 'sent_count' => $sent, 'reply_count' => (int) round($sent * mt_rand(18, 34) / 100), 'last_run_at' => $active ? $today->subHours(mt_rand(2, 40)) : null]);
            });
            foreach ($c['connected'] as $provider => $account) {
                $shop->connections()->where('provider', $provider)->update(['status' => 'connected', 'account' => $account, 'connected_at' => $today->subDays(60)]);
            }

            $this->campaignsAndMessages($shop, $c, $today);
            $this->plans->build($shop, ['month' => $today->addMonthNoOverflow()->format('Y-m'), 'goal' => 'leads', 'goal_label' => 'WhatsApp enquiries', 'credits' => min(90, $shop->creditBalance()), 'wallet_paise' => 300000]);

            $this->feed($shop, $c, $today);
        });
    }

    /**
     * @param  array<string, mixed>  $c
     */
    private function createShop(User $user, array $c): Shop
    {
        $shop = new Shop;
        if (isset($this->keepShopIds[$c['owner']['email']])) {
            $shop->id = $this->keepShopIds[$c['owner']['email']];
        }
        $shop->forceFill($c['shop'] + [
            'owner_id' => $user->id,
            'main_category' => config("business.types.{$c['shop']['business_type']}.group"),
            'setup_step' => 10,
        ])->save();

        $shop->members()->create(['user_id' => $user->id, 'name' => $user->name, 'phone' => $user->phone, 'role' => 'owner', 'joined_at' => now()->subDays(60)]);

        return $shop;
    }

    /**
     * 90 days of per-channel metrics and about one posted piece a day for 60 days.
     *
     * @param  array<string, mixed>  $c
     */
    private function history(Shop $shop, array $c, CarbonImmutable $today): void
    {
        $weekly = $c['chats_per_week'];
        $weekdayFactor = [1 => 0.8, 2 => 0.6, 3 => 0.8, 4 => 0.9, 5 => 1.0, 6 => 1.9, 7 => 1.1]; // Sat peaks
        $rows = [];

        for ($back = 89; $back >= 0; $back--) {
            $date = $today->subDays($back);
            // Growth: 90 days ago the shop got about 55% of today's chats.
            $trend = 0.55 + 0.45 * (89 - $back) / 89;
            $offDay = $shop->weekly_off !== null && strtolower($date->format('D')) === $shop->weekly_off ? 0.35 : 1;
            $chats = max(1, (int) round($weekly / 7.1 * $weekdayFactor[$date->dayOfWeekIso] * $trend * $offDay * mt_rand(85, 115) / 100));
            $views = (int) round($chats * mt_rand(55, 68));
            $calls = (int) round($chats * mt_rand(26, 36) / 100);
            $qr = (int) round($chats * mt_rand(18, 30) / 100);

            $channels = array_keys(self::CHANNEL_SHARE);
            $split = fn (int $total, int $column): array => $this->split($total, array_column(self::CHANNEL_SHARE, $column));
            [$v, $ch, $ca, $q] = [$split($views, 0), $split($chats, 1), $split($calls, 2), $split($qr, 3)];

            foreach ($channels as $n => $channel) {
                $rows[] = [
                    'shop_id' => $shop->id,
                    'date' => $date->toDateString(),
                    'channel' => $channel,
                    'views' => $v[$n],
                    'chats' => $ch[$n],
                    'calls' => $ca[$n],
                    'qr_scans' => $q[$n],
                    'offer_codes' => $channel === 'walk_in' ? (int) round($qr * 0.4) : 0,
                    'ad_spend_paise' => $channel === 'meta_ad' ? $ch[$n] * mt_rand(2800, 3600) : 0,
                ];
            }
        }
        foreach (array_chunk($rows, 200) as $chunk) {
            DB::table('daily_metrics')->insert($chunk);
        }

        $types = ['status', 'post', 'status', 'reel', 'post', 'carousel', 'status'];
        $angles = ['offer', 'trust', 'local', 'offer', 'newness', 'tip', 'offer'];
        $languages = $shop->languages;
        $metrics = $shop->dailyMetrics()->get()->groupBy(fn ($m) => $m->date->toDateString());

        for ($back = 60; $back >= 1; $back--) {
            $date = $today->subDays($back);
            $k = $back % 7;
            $copy = $this->writer->write($shop, $angles[$k], $languages[$back % count($languages)], [], $back % 2);
            $day = $metrics->get($date->toDateString(), collect());
            // A posted piece carries the organic share of its day's chats (ads are counted apart).
            $share = in_array($types[$k], ['reel', 'post'], true) ? 0.5 : 0.3;
            $type = $types[$k];

            $shop->contentItems()->create([
                'type' => $type,
                'angle' => $copy['angle'],
                'stage' => $copy['angle'] === 'offer' ? 'buying' : ($copy['angle'] === 'trust' ? 'trust' : 'awareness'),
                'language' => $copy['language'],
                'title' => ucfirst($copy['angle']).' · '.Playbooks::FORMATS[$type]['label'],
                'hook' => $copy['hook'],
                'subline' => $copy['subline'],
                'caption' => $copy['caption'],
                'cta' => $copy['cta'],
                'terms' => $copy['terms'],
                'ratio' => Playbooks::FORMATS[$type]['ratio'],
                'theme' => 'brand',
                'photo_slot' => "{$shop->category}-".($copy['angle'] === 'trust' ? 'owner' : 'product'),
                'status' => 'posted',
                'source' => $back % 3 === 0 ? 'manual' : 'auto',
                'scheduled_at' => $date->setTime($type === 'status' ? 9 : 19, $type === 'reel' ? 30 : 0),
                'posted_at' => $date->setTime($type === 'status' ? 9 : 19, $type === 'reel' ? 31 : 2),
                'channels' => $type === 'status' ? ['whatsapp_status'] : ['whatsapp_status', 'instagram', 'facebook'],
                'credits' => 0,
                'trust_score' => $copy['trust_score'],
                'trust_checks' => $copy['trust_checks'],
                'views' => (int) round($day->whereNotIn('channel', ['meta_ad', 'walk_in'])->sum('views') * $share),
                'chats' => (int) round($day->whereNotIn('channel', ['meta_ad', 'walk_in'])->sum('chats') * $share * ($copy['angle'] === 'offer' ? 1.6 : 1)),
                'calls' => (int) round($day->sum('calls') * $share),
                'qr_scans' => (int) round($day->sum('qr_scans') * $share),
            ]);
        }
    }

    /**
     * Website visits and taps since the site went live (channel "website").
     *
     * @param  array<string, mixed>  $c
     */
    private function websiteMetrics(Shop $shop, array $c, CarbonImmutable $today): void
    {
        [$low, $high] = $c['site_views_per_day'];
        $rows = [];
        for ($back = $c['site_live_days']; $back >= 0; $back--) {
            $date = $today->subDays($back);
            // A new site is found slowly: the first weeks get about half the visits.
            $ramp = min(1, 0.45 + 0.55 * ($c['site_live_days'] - $back) / 21);
            $weekend = $date->isWeekend() ? 1.3 : 1;
            $views = (int) round(mt_rand($low, $high) * $ramp * $weekend);
            $rows[] = [
                'shop_id' => $shop->id,
                'date' => $date->toDateString(),
                'channel' => 'website',
                'views' => $views,
                'chats' => (int) round($views * mt_rand(3, 8) / 100),
                'calls' => (int) round($views * mt_rand(2, 6) / 100),
                'qr_scans' => (int) round($views * mt_rand(4, 12) / 100),
                'offer_codes' => 0,
                'ad_spend_paise' => 0,
            ];
        }
        DB::table('daily_metrics')->insert($rows);
    }

    /**
     * Leads from the website and the counter, and the shop's regular customers, with their enquiries.
     *
     * @param  array<string, mixed>  $c
     */
    private function contacts(Shop $shop, array $c, CarbonImmutable $today): void
    {
        $products = $shop->products()->pluck('id', 'name');
        $language = ConsentText::language($shop);
        $areas = $c['areas'];
        $made = [];

        // 1. People who asked through the website, an offer page or the QR card.
        foreach ($c['enquiries'] as $i => $e) {
            [$days, $time, $source, $name, $message, $product, $outcome, $interest] = $e;
            $followUp = $e[8] ?? null;
            $at = $today->subDays($days)->setTimeFromTimeString($time);
            $bought = $outcome === 'won';
            $contactedAt = $outcome === 'new' ? null : $at->addMinutes(mt_rand(12, 300));
            $consent = $source !== 'call' && ($i % 3 !== 1);
            $lastVisit = $bought ? CarbonImmutable::parse(min($today->toDateString(), $at->addDays(mt_rand(0, 2))->toDateString())) : null;

            $customer = $shop->customers()->forceCreate([
                'name' => $this->claimName($name),
                'phone' => $this->phone(),
                'area' => $areas[mt_rand(0, count($areas) - 1)],
                'gender' => $this->genderOf($name, $c),
                'status' => $outcome,
                'stage' => 'new',
                'interest' => $interest,
                'source' => $source === 'offer' ? 'website' : $source,
                'visits' => $bought ? 1 : 0,
                'spend_paise' => $bought ? $this->spendFor($c, 1) : 0,
                'first_visit_on' => $lastVisit?->toDateString(),
                'last_visit_on' => $lastVisit?->toDateString(),
                'last_purchase' => $bought ? $interest : null,
                'last_contacted_at' => $contactedAt,
                'follow_up_on' => $followUp === null ? null : $today->addDays($followUp)->toDateString(),
                'whatsapp_consent' => $consent,
                'consent_at' => $consent ? $at : null,
                'consent_source' => $consent ? $source : null,
                'consent_text' => $consent ? ConsentText::for($shop, $language) : null,
                'created_at' => $at,
                'updated_at' => $contactedAt ?? $at,
            ]);
            $made[] = $customer;

            $shop->enquiries()->forceCreate([
                'customer_id' => $customer->id,
                'product_id' => $product ? ($products[$product] ?? null) : null,
                'source' => $source,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'message' => $message,
                'status' => match ($outcome) {
                    'new' => 'new',
                    'won', 'lost' => 'closed',
                    default => 'replied',
                },
                'handled_at' => $contactedAt,
                'meta' => $source === 'call' ? null : ['page' => $source === 'offer' ? 'offer' : 'home', 'language' => $language, 'user_agent' => $i % 4 === 0 ? 'iPhone · Safari' : 'Android · Chrome'],
                'created_at' => $at,
                'updated_at' => $contactedAt ?? $at,
            ]);
        }

        // 2. Leads that came by WhatsApp, phone or at the counter (no website form).
        foreach ($c['leads'] as [$days, $source, $name, $status, $interest, $followUp]) {
            $at = $today->subDays($days)->setTime(mt_rand(10, 19), mt_rand(0, 59));
            $made[] = $shop->customers()->forceCreate([
                'name' => $this->claimName($name),
                'phone' => $this->phone(),
                'area' => $areas[mt_rand(0, count($areas) - 1)],
                'gender' => $this->genderOf($name, $c),
                'status' => $status,
                'stage' => 'new',
                'interest' => $interest,
                'source' => $source,
                'visits' => 0,
                'last_contacted_at' => $status === 'new' ? null : $at->addHours(mt_rand(1, 20)),
                'follow_up_on' => $followUp === null ? null : $today->addDays($followUp)->toDateString(),
                'whatsapp_consent' => false,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }

        // 3. Regular customers, most of them from before the website.
        $stages = [];
        foreach ($c['regulars'] as $stage => $count) {
            $stages = array_merge($stages, array_fill(0, $count, $stage));
        }
        shuffle($stages);
        foreach ($stages as $i => $stage) {
            $female = mt_rand(0, 1) === 1;
            $daysSince = match ($stage) {
                'new' => mt_rand(0, 25),
                'regular' => mt_rand(1, 30),
                'at_risk' => mt_rand(31, 44),
                'lapsed' => mt_rand(46, 150),
            };
            $visits = $stage === 'new' ? 1 : mt_rand(3, 16);
            $last = $today->subDays($daysSince);
            $first = $last->subDays($stage === 'new' ? 0 : mt_rand(60, 1100));
            // Lapsed regulars all agreed to WhatsApp, so a win-back offer can reach them.
            $consent = $stage === 'lapsed' || mt_rand(1, 100) <= 64;
            $consentAt = $consent ? $first->addDays(mt_rand(0, max(0, (int) $first->diffInDays($last)))) : null;
            $source = $c['regular_sources'][mt_rand(0, count($c['regular_sources']) - 1)];

            $made[] = $shop->customers()->forceCreate([
                'name' => $this->newName($c, $female),
                'phone' => $this->phone(),
                'area' => $areas[mt_rand(0, count($areas) - 1)],
                'gender' => $female ? 'f' : 'm',
                'birthday' => mt_rand(1, 100) <= 38 ? $today->subYears(mt_rand(19, 64))->subDays(mt_rand(8, 350))->toDateString() : null,
                'status' => 'won',
                'stage' => $stage,
                'visits' => $visits,
                'spend_paise' => $this->spendFor($c, $visits),
                'first_visit_on' => $first->toDateString(),
                'last_visit_on' => $last->toDateString(),
                'last_purchase' => $c['purchases'][mt_rand(0, count($c['purchases']) - 1)],
                'source' => $source,
                'whatsapp_consent' => $consent,
                'consent_at' => $consentAt,
                'consent_source' => $consent ? ($source === 'website' || $source === 'qr' ? $source : 'in_shop') : null,
                'consent_text' => $consent ? ($source === 'website' || $source === 'qr' ? ConsentText::for($shop, $language) : CustomerController::IN_SHOP_CONSENT_TEXT) : null,
                'tags' => $i < count($c['tags']) ? [$c['tags'][$i]] : null,
                'notes' => $c['notes'][$i] ?? null,
                'created_at' => CarbonImmutable::parse(max($first->toDateString(), $today->subDays(75)->toDateString()))->setTime(12, 0)->addMinutes($i),
                'updated_at' => $last->setTime(18, 0),
            ]);
        }

        $regulars = collect($made)->filter(fn (Customer $customer): bool => $customer->status === 'won' && $customer->visits > 1)->values();

        // A few birthdays today and this week, so the wishes reminder has someone to greet.
        foreach ($c['birthdays_in'] as $n => $inDays) {
            $customer = $regulars[($n * 7 + 3) % $regulars->count()];
            $customer->update(['birthday' => $today->addDays($inDays)->subYears(mt_rand(21, 58))->toDateString()]);
        }

        // One regular asked to stop offers; that is respected.
        $optedOut = $regulars->first(fn (Customer $customer): bool => $customer->whatsapp_consent && $customer->stage === 'regular');
        $optedOut?->update(['whatsapp_consent' => false, 'opted_out_at' => $today->subDays(9)->setTime(16, 40), 'notes' => 'Asked to stop WhatsApp offers.']);
    }

    /**
     * Honest mixed ratings from the feedback QR and the website, linked to the customer when known.
     *
     * @param  array<string, mixed>  $c
     */
    private function feedback(Shop $shop, array $c, CarbonImmutable $today): void
    {
        foreach ($c['feedback'] as [$days, $rating, $name, $comment, $source, $showOnSite, $reply]) {
            $customer = $name ? $shop->customers()->where('name', $name)->first() : null;
            if ($name !== null && $customer === null) {
                $customer = $shop->customers()->forceCreate([
                    'name' => $this->claimName($name),
                    'phone' => $this->phone(),
                    'area' => $c['areas'][mt_rand(0, count($c['areas']) - 1)],
                    'gender' => $this->genderOf($name, $c),
                    'status' => 'won',
                    'stage' => 'regular',
                    'visits' => mt_rand(2, 6),
                    'spend_paise' => $this->spendFor($c, 3),
                    'first_visit_on' => $today->subDays($days + mt_rand(40, 300))->toDateString(),
                    'last_visit_on' => $today->subDays($days)->toDateString(),
                    'last_purchase' => $c['purchases'][mt_rand(0, count($c['purchases']) - 1)],
                    'source' => 'walk_in',
                    'whatsapp_consent' => false,
                    'created_at' => $today->subDays(max($days, 40)),
                ]);
            }
            $at = $today->subDays($days)->setTime(mt_rand(11, 20), mt_rand(0, 59));

            $shop->feedback()->forceCreate([
                'customer_id' => $customer?->id,
                'name' => $name,
                'phone' => $customer?->phone,
                'rating' => $rating,
                'comment' => $comment,
                'source' => $source,
                'show_on_site' => $showOnSite,
                'reply' => $reply,
                'resolved_at' => $reply !== null ? $at->addHours(mt_rand(3, 30)) : null,
                'created_at' => $at,
                'updated_at' => $at,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $c
     */
    private function feed(Shop $shop, array $c, CarbonImmutable $today): void
    {
        $shop->feed()->delete();
        $lapsed = $shop->customers()->where('stage', 'lapsed')->where('whatsapp_consent', true)->count();
        $weekChats = (int) $shop->dailyMetrics()->whereBetween('date', [$today->subDays(13)->toDateString(), $today->subDays(7)->toDateString()])->sum('chats');
        $feed = [
            ['plan', $today->addMonthNoOverflow()->format('F').' plan is drafted', 'Review it before '.$today->endOfMonth()->format('j M').'.', '/app/studio/plan', 30, false],
            ['customers', $lapsed.' regulars stopped coming', 'Send each a personal offer.', '/app/customers?stage=lapsed', 52, true],
            ['results', 'Last week: '.$weekChats.' chats', 'Saturday was the busiest day.', '/app/results', 70, true],
        ];
        foreach ($shop->enquiries()->latest()->take(6)->get() as $enquiry) {
            $hours = max(1, (int) $enquiry->created_at->diffInHours(now()));
            $feed[] = ['enquiry', 'New enquiry from '.$enquiry->name, $enquiry->message ? mb_strimwidth($enquiry->message, 0, 140, '…') : null, '/app/customers?tab=enquiries', $hours, $enquiry->status !== 'new'];
        }
        foreach ($shop->feedback()->where('rating', '<=', 3)->where('created_at', '>=', $today->subDays(14))->get() as $item) {
            $hours = max(1, (int) $item->created_at->diffInHours(now()));
            $feed[] = ['feedback', $item->rating.'-star feedback from '.($item->name ?? 'a customer'), $item->comment, '/app/reviews', $hours, $item->resolved_at !== null];
        }
        foreach ($feed as [$kind, $title, $body, $link, $hoursAgo, $read]) {
            $shop->feed()->create(['kind' => $kind, 'title' => $title, 'body' => $body, 'link' => $link, 'created_at' => now()->subHours($hoursAgo), 'read_at' => $read ? now()->subHours(max(0, $hoursAgo - 2)) : null]);
        }
    }

    private function spendHistory(Shop $shop, int $used, CarbonImmutable $from, CarbonImmutable $today): void
    {
        $items = [[15, '15 s reel · Shaadi offer'], [6, 'AI-scene ad · Exchange'], [5, 'Carousel · 5 checks'], [2, 'Post · Customer story'], [3, 'WhatsApp offer · Weekend'], [15, '15 s reel · Inside the shop'], [6, 'AI-scene ad · Gift'], [2, 'Post · New arrival']];
        $days = max(1, (int) $from->diffInDays($today));
        $i = 0;
        while ($used > 0) {
            [$cost, $label] = $items[$i % count($items)];
            $cost = min($cost, $used);
            $at = $from->addDays((int) floor($days * ($i + 1) / (count($items) + 2)))->setTime(11 + $i % 8, 15);
            $this->travel($at, fn () => $this->credits->spend($shop, $cost, $label));
            $used -= $cost;
            $i++;
        }
    }

    /**
     * @param  list<array{0: int, 1: string}>  $entries
     */
    private function walletHistory(Shop $shop, array $entries, CarbonImmutable $today): void
    {
        foreach ($entries as $i => [$amount, $what]) {
            $at = $today->subDays(28 - $i * 6)->setTime(12, 0);
            $this->travel($at, fn () => $amount > 0
                ? $this->wallet->topUp($shop, $amount, 'UPI'.str_pad((string) mt_rand(100000, 999999), 6, '0', STR_PAD_LEFT).str_pad((string) mt_rand(0, 999999), 6, '0', STR_PAD_LEFT), $what)
                : $this->wallet->charge($shop, -$amount, $what, $what === 'meta_ad' ? 'Meta ad · click-to-WhatsApp, 3 km' : 'WhatsApp broadcast'));
        }
    }

    /**
     * @param  array<string, mixed>  $c
     */
    private function campaignsAndMessages(Shop $shop, array $c, CarbonImmutable $today): void
    {
        foreach ($c['campaigns'] as $spec) {
            $occasionId = $spec['occasion'] ? DB::table('occasions')->where('slug', $spec['occasion'])->value('id') : null;
            $campaign = $shop->campaigns()->create([
                'occasion_id' => $occasionId, 'name' => $spec['name'], 'goal' => $spec['goal'], 'offer' => $spec['offer'], 'status' => $spec['status'],
                'starts_on' => $today->addDays($spec['start']), 'ends_on' => $today->addDays($spec['end']),
                'budget_paise' => $spec['budget'], 'spent_paise' => $spec['spent'],
                'reach' => $spec['reach'], 'enquiries' => $spec['enquiries'], 'visits' => $spec['visits'], 'sales' => $spec['sales'],
            ]);
            if ($spec['status'] === 'live') {
                $shop->contentItems()->where('status', 'posted')->where('angle', 'offer')->where('posted_at', '>=', $campaign->starts_on)->update(['campaign_id' => $campaign->id]);
                $shop->contentItems()->where('status', 'draft')->where('angle', 'offer')->where('scheduled_at', '<=', $campaign->ends_on->endOfDay())->update(['campaign_id' => $campaign->id]);
            }
        }

        $live = $shop->campaigns()->where('status', 'live')->first();
        $consent = $shop->customers()->where('whatsapp_consent', true)->count();
        $regulars = $shop->customers()->where('whatsapp_consent', true)->where('stage', 'regular')->count();
        $book = Playbooks::category($shop->category);
        $messages = [
            ['whatsapp', 'Weekend offer · all customers', $book['offer']['en'].'. '.$book['cta']['en'].'.', 'sent', -5, $consent, ['stage' => 'all']],
            ['whatsapp', 'Thank-you to regulars', 'Thank you for trusting '.$shop->name.'! A small gift is waiting for you this week.', 'sent', -2, $regulars, ['stage' => 'regular']],
            ['sms', 'Last day reminder', $book['offer']['en'].' — last day Sunday. '.$shop->name.', '.$shop->area.'.', 'scheduled', 2, $shop->customers()->count(), ['stage' => 'all']],
            ['whatsapp', 'New stock announcement', $book['newness']['en'].'. Aaj hi dekhne aayein!', 'draft', null, $consent, ['stage' => 'all']],
        ];
        foreach ($messages as [$channel, $name, $body, $status, $day, $recipients, $audience]) {
            $sent = $status === 'sent';
            $shop->messages()->create([
                'campaign_id' => $live?->id, 'channel' => $channel, 'name' => $name, 'template' => 'marketing', 'language' => 'en', 'body' => $body,
                'buttons' => $channel === 'whatsapp' ? ['Call shop', 'Get directions'] : null, 'audience' => $audience, 'status' => $status,
                'scheduled_at' => $day !== null ? $today->addDays($day)->setTime(18, 0) : null, 'sent_at' => $sent ? $today->addDays($day)->setTime(18, 1) : null,
                'recipients' => $recipients, 'delivered' => $sent ? (int) round($recipients * 0.96) : 0, 'read' => $sent ? (int) round($recipients * 0.78) : 0,
                'replies' => $sent ? (int) round($recipients * 0.09) : 0, 'cost_paise' => $this->wallet->costPaise($channel, $recipients),
            ]);
        }
    }

    /**
     * A random-looking but repeatable Indian mobile number (starts 9, 8, 7 or 6), unique in the shop.
     */
    private function phone(): string
    {
        $firstDigits = ['9', '9', '9', '9', '8', '8', '8', '7', '7', '6'];
        do {
            $phone = $firstDigits[mt_rand(0, 9)].mt_rand(0, 9).str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT);
        } while (isset($this->usedPhones[$phone]) || preg_match('/(\d)\1{4}/', $phone));
        $this->usedPhones[$phone] = true;

        return $phone;
    }

    private function claimName(string $name): string
    {
        $this->usedNames[$name] = true;

        return $name;
    }

    /**
     * @param  array<string, mixed>  $c
     */
    private function newName(array $c, bool $female): string
    {
        do {
            $first = $female ? $c['names']['f'][mt_rand(0, count($c['names']['f']) - 1)] : $c['names']['m'][mt_rand(0, count($c['names']['m']) - 1)];
            $name = $first.' '.$c['names']['last'][mt_rand(0, count($c['names']['last']) - 1)];
        } while (isset($this->usedNames[$name]));

        return $this->claimName($name);
    }

    /**
     * @param  array<string, mixed>  $c
     */
    private function genderOf(string $name, array $c): string
    {
        return in_array(explode(' ', $name)[0], $c['names']['f'], true) ? 'f' : 'm';
    }

    /**
     * @param  array<string, mixed>  $c
     */
    private function spendFor(array $c, int $visits): int
    {
        [$low, $high] = $c['spend_per_visit'];
        $total = 0;
        for ($v = 0; $v < $visits; $v++) {
            $total += mt_rand($low, $high) * 100;
        }

        return (int) (round($total / 1000) * 1000);
    }

    /**
     * Splits a whole number by shares so the parts add back to the total (largest remainder).
     *
     * @param  list<float>  $shares
     * @return list<int>
     */
    private function split(int $total, array $shares): array
    {
        $raw = array_map(fn (float $s): float => $total * $s, $shares);
        $parts = array_map(fn (float $r): int => (int) floor($r), $raw);
        $rest = $total - array_sum($parts);
        $order = array_keys($raw);
        usort($order, fn (int $a, int $b): int => ($raw[$b] - floor($raw[$b])) <=> ($raw[$a] - floor($raw[$a])));
        foreach (array_slice($order, 0, max(0, $rest)) as $i) {
            $parts[$i]++;
        }

        return $parts;
    }

    /**
     * Runs a ledger write as if it happened at the given moment.
     */
    private function travel(CarbonImmutable $at, callable $callback): mixed
    {
        CarbonImmutable::setTestNow($at);
        Carbon::setTestNow($at);
        try {
            return $callback();
        } finally {
            CarbonImmutable::setTestNow();
            Carbon::setTestNow();
        }
    }
}
