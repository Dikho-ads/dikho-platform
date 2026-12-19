<?php

namespace App\Services;

use App\Exceptions\PlanLimitException;
use App\Jobs\GenerateSiteCopy;
use App\Models\Package;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates a shop for a new account and finishes setup: subscription, first credit grant,
 * channel rows, default workflows and the first two weeks of content.
 */
class ShopSetup
{
    /** Accounts a business can link. Ads are not part of Dikho for now. */
    public const CONNECTIONS = ['whatsapp', 'instagram', 'facebook', 'google', 'upi'];

    public function __construct(private CreditService $credits, private StarterContent $starter, private StarterSite $site, private BusinessTypes $types) {}

    public function createFor(User $user, string $name, ?string $whatsapp = null): Shop
    {
        $shop = Shop::query()->create([
            'owner_id' => $user->id,
            'name' => $name,
            'slug' => $this->uniqueSlug($name),
            'category' => 'kirana',
            'whatsapp' => $whatsapp,
            'languages' => ['en'],
            'package_id' => 'shuruaat',
            'setup_step' => 1,
        ]);

        $shop->members()->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'phone' => $user->phone,
            'role' => 'owner',
            'joined_at' => now(),
        ]);

        return $shop;
    }

    public function complete(Shop $shop): Shop
    {
        if ($shop->isSetupComplete()) {
            return $shop;
        }

        if ($shop->isOnFreePlan() && $this->ownsAnotherFreeBusiness($shop)) {
            throw PlanLimitException::freeBusinessTaken();
        }

        DB::transaction(function () use ($shop): void {
            $package = Package::query()->findOrFail($shop->package_id);

            $shop->subscription()->create([
                'package_id' => $package->id,
                'status' => 'active',
                'period_start' => now()->startOfDay(),
                'period_end' => now()->addMonth()->startOfDay(),
            ]);
            // The Free plan has no monthly credits: its 7 free posts belong to the owner's account.
            if ($package->credits > 0) {
                $this->credits->grant($shop, $package->credits, 'plan_grant', "{$package->name} plan · monthly credits");
            }

            foreach (self::CONNECTIONS as $provider) {
                $shop->connections()->firstOrCreate(['provider' => $provider], [
                    'status' => $provider === 'whatsapp' && $shop->whatsapp ? 'pending' : 'not_linked',
                    'account' => $provider === 'whatsapp' ? $shop->whatsapp : null,
                ]);
            }

            foreach (self::defaultWorkflows() as $workflow) {
                $shop->workflows()->create($workflow + ['active' => false]);
            }

            $this->starter->generate($shop);

            $shop->feed()->create([
                'kind' => 'welcome',
                'title' => __('Your first posts are ready'),
                'body' => __('Three posts for today and a draft for the next two weeks. Share one now from Home.'),
                'link' => '/app',
                'created_at' => now(),
            ]);

            $shop->update(['setup_completed_at' => now(), 'setup_step' => 10]);
        });

        $shop = $shop->refresh();
        $this->prepareWebsite($shop);

        return $shop;
    }

    /**
     * Gives the shop a business type when setup did not pick one, then fills its website with starter text
     * (and asks the AI for better text in the background).
     */
    /**
     * Whether the owner already has a finished business on the Free plan (only one is allowed).
     */
    public function ownsAnotherFreeBusiness(Shop $shop): bool
    {
        return Shop::query()
            ->where('owner_id', $shop->owner_id)
            ->whereKeyNot($shop->id)
            ->where('package_id', Package::FREE)
            ->whereNotNull('setup_completed_at')
            ->exists();
    }

    private function prepareWebsite(Shop $shop): void
    {
        if (! $shop->business_type) {
            $type = config("business.legacy.{$shop->category}") ?? ($this->types->match($shop->name)[0]['type'] ?? BusinessTypes::DEFAULT_TYPE);
            // The shop observer fills the website when the type changes on a finished shop.
            $shop->update($this->types->columnsFor($type));

            return;
        }

        $this->site->fill($shop);
        GenerateSiteCopy::dispatchFor($shop);
    }

    /**
     * @return list<array{name: string, trigger: string, description: string, steps: list<array{after: string, action: string, text: string}>}>
     */
    public static function defaultWorkflows(): array
    {
        return [
            ['name' => __('Welcome new customer'), 'trigger' => 'new_customer', 'description' => __('Thank-you message the same day, then your best offer after 3 days.'), 'steps' => [
                ['after' => '0d', 'action' => 'whatsapp', 'text' => 'Thank you for visiting {shop}! Save this number for offers.'],
                ['after' => '3d', 'action' => 'whatsapp', 'text' => 'A small welcome gift for you: show this message for 5% off.'],
            ]],
            ['name' => __('Birthday wish'), 'trigger' => 'birthday', 'description' => __('A wish on the morning of the birthday with a small gift.'), 'steps' => [
                ['after' => '0d', 'action' => 'whatsapp', 'text' => 'Happy birthday {name}! A gift from {shop} is waiting for you this week.'],
            ]],
            ['name' => __('Win back lapsed regulars'), 'trigger' => 'lapsed', 'description' => __('When a regular has not come for 45 days, send a personal offer.'), 'steps' => [
                ['after' => '45d', 'action' => 'whatsapp', 'text' => 'We missed you, {name}! Here is something just for you.'],
                ['after' => '52d', 'action' => 'sms', 'text' => 'Your offer at {shop} ends Sunday.'],
            ]],
            ['name' => __('Ask for a Google review'), 'trigger' => 'after_purchase', 'description' => __('Two days after a purchase, ask happy customers for a review.'), 'steps' => [
                ['after' => '2d', 'action' => 'whatsapp', 'text' => 'Hope you are happy with your purchase! A Google review helps us a lot: {review_link}'],
            ]],
            ['name' => __('Missed call reply'), 'trigger' => 'missed_call', 'description' => __('If you miss a call, reply on WhatsApp within a minute.'), 'steps' => [
                ['after' => '1m', 'action' => 'whatsapp', 'text' => 'Sorry we missed your call! How can we help? Reply here.'],
            ]],
        ];
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'shop';
        $slug = $base;
        $n = 2;
        while (Shop::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
